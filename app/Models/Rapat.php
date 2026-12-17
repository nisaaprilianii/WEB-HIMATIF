<?php

namespace App\Models;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use App\Enums\Jabatan;
use App\Enums\JenisRapat;
use App\Enums\StatusRapat;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Enums\StatusBeritaAcara;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Enums\StatusKehadiran;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use App\Enums\StatusIzin;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'jenis',
    'departemen_id',
    'judul',
    'nama_kegiatan',
    'deskripsi',
    'tanggal',
    'jam_mulai',
    'jam_selesai',
    'lokasi',
    'tautan_online',
    'status',
])]
class Rapat extends Model
{
    use HasFactory;

    protected $table = 'rapats';

    /** @var list<string> */
    protected $hidden = ['kode_rahasia'];

    protected static function booted(): void
    {
        // Rahasia per rapat untuk menandatangani token QR absensi.
        static::creating(function (self $rapat) {
            $rapat->kode_rahasia ??= Str::random(40);
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis' => JenisRapat::class,
            'status' => StatusRapat::class,
            'tanggal' => 'date',
        ];
    }

    /** @return BelongsTo<Periode, $this> */
    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class);
    }

    /** @return BelongsTo<Departemen, $this> */
    public function departemen(): BelongsTo
    {
        return $this->belongsTo(Departemen::class);
    }

    /** @return BelongsTo<User, $this> */
    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    /** @return BelongsTo<Departemen, $this> */
    public function penyelenggara(): BelongsTo
    {
        return $this->belongsTo(Departemen::class, 'penyelenggara_id');
    }

    /** @return HasOne<BeritaAcara, $this> */
    public function beritaAcara(): HasOne
    {
        return $this->hasOne(BeritaAcara::class);
    }

    /**
     * Departemen penyelenggara; kosong berarti diselenggarakan Sekretaris Umum.
     */
    public function penyelenggaraLabel(): string
    {
        return $this->penyelenggara ? 'Departemen ' . $this->penyelenggara->kode : 'Sekretaris Umum';
    }

    /**
     * Departemen penyelenggara untuk rapat yang akan disimpan.
     * Rapat Departemen: departemennya. Rapat Seluruh BPH: departemen si pembuat bila ia Sekdep, selain itu null (Sekum/admin).
     */
    public static function penyelenggaraUntuk(User $pembuat, JenisRapat $jenis, ?int $departemenId): ?int
    {
        if ($jenis->butuhDepartemen()) {
            return $departemenId;
        }

        $pengurus = $pembuat->pengurusAktif();

        return $pengurus?->jabatan === Jabatan::SekretarisDepartemen ? $pengurus->departemen_id : null;
    }

    /**
     * Berita acara baru bisa dibuat mulai hari rapat, dan tidak untuk rapat yang dibatalkan.
     */
    public function bisaDibuatBeritaAcara(): bool
    {
        return $this->status !== StatusRapat::Dibatalkan && $this->tanggal->lte(today());
    }

    /**
     * Penulis berita acara: Sekdep penyelenggara; Sekum & admin sebagai cadangan.
     * Rapat periode lama hanya bisa disentuh admin.
     */
    public function bisaMenulisBeritaAcara(User $user): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $pengurus = $user->pengurusAktif();

        if (! $pengurus || $pengurus->periode_id !== $this->periode_id) {
            return false;
        }

        return $pengurus->jabatan === Jabatan::SekretarisUmum
            || ($pengurus->jabatan === Jabatan::SekretarisDepartemen
                && $this->penyelenggara_id !== null
                && $pengurus->departemen_id === $this->penyelenggara_id);
    }

    /**
     * Rapat yang boleh ditulis berita acaranya oleh user (cermin bisaMenulisBeritaAcara).
     *
     * @param  Builder<self>  $query
     */
    public function scopeDapatDitulisOleh(Builder $query, User $user): void
    {
        if ($user->isAdmin()) {
            $query->whereRaw('1 = 1'); // sengaja bukan no-op agar tetap sah di dalam grup orWhere

            return;
        }

        $pengurus = $user->pengurusAktif();

        if (! $pengurus) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->where('periode_id', $pengurus->periode_id);

        if ($pengurus->jabatan === Jabatan::SekretarisUmum) {
            return;
        }

        if ($pengurus->jabatan === Jabatan::SekretarisDepartemen && $pengurus->departemen_id) {
            $query->where('penyelenggara_id', $pengurus->departemen_id);

            return;
        }

        $query->whereRaw('1 = 0');
    }

    /**
     * Rapat yang menjadi TANGGUNGAN user (penulis utama) dan belum punya berita acara terkirim.
     * Sekum: rapat tanpa penyelenggara departemen. Sekdep: rapat departemennya. Admin tidak dihitung.
     *
     * @param  Builder<self>  $query
     */
    public function scopeMenungguBeritaAcaraDari(Builder $query, User $user): void
    {
        $pengurus = $user->pengurusAktif();

        $query->where('status', '!=', StatusRapat::Dibatalkan->value)
            ->whereDate('tanggal', '<=', today())
            ->whereDoesntHave('beritaAcara', fn(Builder $b) => $b->where('status', StatusBeritaAcara::Terkirim->value));

        if (! $pengurus) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->where('periode_id', $pengurus->periode_id);

        match (true) {
            $pengurus->jabatan === Jabatan::SekretarisUmum => $query->whereNull('penyelenggara_id'),
            $pengurus->jabatan === Jabatan::SekretarisDepartemen && $pengurus->departemen_id !== null
            => $query->where('penyelenggara_id', $pengurus->departemen_id),
            default => $query->whereRaw('1 = 0'),
        };
    }

    public function waktuLabel(): string
    {
        return substr((string) $this->jam_mulai, 0, 5) . ' - ' . substr((string) $this->jam_selesai, 0, 5) . ' WIB';
    }

    public function sasaranLabel(): string
    {
        return match ($this->jenis) {
            JenisRapat::Bph => 'Seluruh pengurus BPH aktif',
            JenisRapat::Departemen => 'Departemen ' . ($this->departemen?->kode ?? '-'),
        };
    }

    /**
     * Tempat untuk dokumen resmi: lokasi, atau nama layanan bila hanya ada tautan online.
     */
    public function tempatLabel(): string
    {
        if (filled($this->lokasi)) {
            return $this->lokasi;
        }

        if (filled($this->tautan_online)) {
            $host = strtolower((string) parse_url($this->tautan_online, PHP_URL_HOST));

            return match (true) {
                str_contains($host, 'meet.google') => 'Google Meet',
                str_contains($host, 'zoom') => 'Zoom Meeting',
                str_contains($host, 'teams') => 'Microsoft Teams',
                default => 'Online',
            };
        }

        return '-';
    }

    /**
     * "Rapat ke-N" untuk kegiatan yang sama dalam satu periode (tidak menghitung rapat dibatalkan).
     * null bila rapat ini tidak punya nama kegiatan.
     */
    public function nomorUrut(): ?int
    {
        if (blank($this->nama_kegiatan)) {
            return null;
        }

        $jam = strlen((string) $this->jam_mulai) === 5 ? $this->jam_mulai . ':00' : (string) $this->jam_mulai;
        $tanggal = $this->tanggal->toDateString();

        $sebelumnya = static::query()
            ->where('periode_id', $this->periode_id)
            ->whereRaw('LOWER(nama_kegiatan) = ?', [mb_strtolower($this->nama_kegiatan)])
            ->where('status', '!=', StatusRapat::Dibatalkan->value)
            ->whereKeyNot($this->getKey())
            ->where(fn(Builder $q) => $q
                ->whereDate('tanggal', '<', $tanggal)
                ->orWhere(fn(Builder $w) => $w->whereDate('tanggal', $tanggal)->where('jam_mulai', '<', $jam)))
            ->count();

        return $sebelumnya + 1;
    }

    /**
     * Ringkasan satu baris untuk pesan pemberitahuan.
     */
    public function ringkasan(): string
    {
        $nama = $this->jenis->label() . ($this->departemen ? ' ' . $this->departemen->kode : '');

        return "\"{$this->judul}\" ({$nama}, {$this->waktuLabel()})";
    }

    /**
     * Rapat yang bentrok dengan jadwal yang akan dibuat.
     *
     * - Rapat Seluruh BPH ganda di hari yang sama: selalu bentrok (jam tidak berpengaruh).
     * - Dua Rapat Departemen dari departemen berbeda: tidak bentrok (peserta berbeda).
     * - Selain itu pesertanya beririsan, jadi jamnya tidak boleh tumpang tindih dan harus
     *   berjarak minimal `himatif.rapat.jeda_menit`. Berhenti tepat di batas jeda dianggap aman.
     * - Rapat Dibatalkan diabaikan.
     *
     * @return Collection<int, self>
     */
    public static function cariBentrok(
        JenisRapat $jenis,
        ?int $departemenId,
        string $tanggal,
        string $mulai,
        string $selesai,
        ?int $abaikanId = null,
    ): Collection {
        $jeda = (int) config('himatif.rapat.jeda_menit', 30);
        $menit = fn(string $jam): int => ((int) substr($jam, 0, 2)) * 60 + (int) substr($jam, 3, 2);
        $baruMulai = $menit($mulai);
        $baruSelesai = $menit($selesai);

        return static::query()
            ->with('departemen:id,kode')
            ->whereDate('tanggal', Carbon::parse($tanggal)->toDateString())
            ->where('status', '!=', StatusRapat::Dibatalkan->value)
            ->when($abaikanId, fn(Builder $q) => $q->whereKeyNot($abaikanId))
            ->orderBy('jam_mulai')
            ->get()
            ->filter(function (self $ada) use ($jenis, $departemenId, $jeda, $menit, $baruMulai, $baruSelesai) {
                if ($jenis === JenisRapat::Bph && $ada->jenis === JenisRapat::Bph) {
                    return true;
                }

                if (
                    $jenis === JenisRapat::Departemen
                    && $ada->jenis === JenisRapat::Departemen
                    && (int) $ada->departemen_id !== (int) $departemenId
                ) {
                    return false;
                }

                return $baruMulai < $menit((string) $ada->jam_selesai) + $jeda
                    && $baruSelesai + $jeda > $menit((string) $ada->jam_mulai);
            })
            ->values();
    }

    /**
     * Pesan pemberitahuan untuk hasil cariBentrok().
     *
     * @param  Collection<int, self>  $bentrok
     * @return array{field: string, pesan: string}|null  field = input yang perlu diperbaiki
     */
    public static function pesanBentrok(Collection $bentrok, JenisRapat $jenis, string $tanggal): ?array
    {
        if ($bentrok->isEmpty()) {
            return null;
        }

        $hari = Carbon::parse($tanggal)->locale('id')->translatedFormat('l, d F Y');
        $jeda = (int) config('himatif.rapat.jeda_menit', 30);

        $bphLain = $jenis === JenisRapat::Bph
            ? $bentrok->first(fn(self $r) => $r->jenis === JenisRapat::Bph)
            : null;

        if ($bphLain) {
            return [
                'field' => 'tanggal',
                'pesan' => "Sudah ada Rapat Seluruh BPH pada {$hari}: {$bphLain->ringkasan()}. "
                    . 'Rapat Seluruh BPH hanya boleh satu kali dalam sehari, silakan pilih tanggal lain.',
            ];
        }

        return [
            'field' => 'jam_mulai',
            'pesan' => "Pada {$hari} sudah ada " . $bentrok->map->ringkasan()->implode('; ')
                . ". Tentukan jam yang berbeda dan beri jarak minimal {$jeda} menit antar rapat.",
        ];
    }

    /**
     * Pengurus yang WAJIB hadir di rapat ini (dipakai juga oleh absensi nanti).
     *
     * @return Builder<Pengurus>
     */
    public function pesertaPengurus(): Builder
    {
        return Pengurus::query()
            ->where('periode_id', $this->periode_id)
            ->where('is_aktif', true)
            ->when($this->jenis === JenisRapat::Departemen, fn(Builder $q) => $q->where('departemen_id', $this->departemen_id));
    }

    /**
     * Boleh mengelola rapat apa pun (admin & Sekretaris Umum).
     */
    public static function kelolaSemua(User $user): bool
    {
        return $user->isAdmin() || $user->pengurusAktif()?->jabatan === Jabatan::SekretarisUmum;
    }

    /**
     * Jenis rapat yang boleh dibuat user ini. Siapa pun yang punya izin `kelola-rapat`
     * (Sekum, Sekdep, admin) boleh membuat keduanya; Sekdep hanya dikunci departemennya
     * lewat departemenTerkunci().
     *
     * @return list<JenisRapat>
     */
    public static function jenisUntuk(User $user): array
    {
        return JenisRapat::cases();
    }

    /**
     * Departemen yang dikunci untuk user (null = bebas memilih).
     */
    public static function departemenTerkunci(User $user): ?int
    {
        return self::kelolaSemua($user) ? null : $user->pengurusAktif()?->departemen_id;
    }

    /**
     * Rapat yang boleh dilihat user. Admin & pengurus inti melihat semua.
     * Pengurus lain: Rapat Seluruh BPH + Rapat Departemen miliknya.
     *
     * @param  Builder<self>  $query
     */
    public function scopeDapatDilihatOleh(Builder $query, User $user): void
    {
        $pengurus = $user->pengurusAktif();

        if ($user->isAdmin() || $pengurus?->jabatan->isInti()) {
            return;
        }

        if (! $pengurus) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->where('periode_id', $pengurus->periode_id)->where(function (Builder $w) use ($pengurus) {
            $w->where('jenis', JenisRapat::Bph->value)
                ->when($pengurus->departemen_id, fn(Builder $q, $dept) => $q->orWhere(
                    fn(Builder $x) => $x->where('jenis', JenisRapat::Departemen->value)->where('departemen_id', $dept)
                ));
        });
    }

    /**
     * Rapat yang belum selesai dan tidak dibatalkan (untuk dashboard).
     *
     * @param  Builder<self>  $query
     */
    public function scopeAkanDatang(Builder $query): void
    {
        $query->whereIn('status', StatusRapat::belumSelesai())
            ->whereDate('tanggal', '>=', today())
            ->orderBy('tanggal')
            ->orderBy('jam_mulai');
    }

    /** @return HasMany<Absensi, $this> */
    public function absensis(): HasMany
    {
        return $this->hasMany(Absensi::class);
    }

    public function mulaiAt(): Carbon
    {
        return Carbon::parse($this->tanggal->toDateString() . ' ' . substr((string) $this->jam_mulai, 0, 5));
    }

    public function selesaiAt(): Carbon
    {
        return Carbon::parse($this->tanggal->toDateString() . ' ' . substr((string) $this->jam_selesai, 0, 5));
    }

    /**
     * Status menurut jadwal (tidak melihat "Dibatalkan"):
     * Dijadwalkan sampai H-2, Segera mulai H-1, Berlangsung sesuai jam, Selesai setelah jam selesai.
     */
    public function hitungStatus(?Carbon $sekarang = null): StatusRapat
    {
        $sekarang ??= now();

        if ($sekarang->gte($this->selesaiAt())) {
            return StatusRapat::Selesai;
        }

        if ($sekarang->gte($this->mulaiAt())) {
            return StatusRapat::Berlangsung;
        }

        $segeraMulai = Carbon::parse($this->tanggal->toDateString())
            ->subDays((int) config('himatif.rapat.segera_hari', 1));

        return $sekarang->gte($segeraMulai) ? StatusRapat::Segera : StatusRapat::Dijadwalkan;
    }

    /**
     * Terapkan status otomatis dan simpan bila berubah. Rapat dibatalkan dibiarkan,
     * kecuali $aktifkanKembali (dipakai saat pembatalan dicabut).
     */
    public function perbaruiStatus(?Carbon $sekarang = null, bool $aktifkanKembali = false): bool
    {
        if ($this->status === StatusRapat::Dibatalkan && ! $aktifkanKembali) {
            return false;
        }

        $baru = $this->hitungStatus($sekarang);

        if ($baru === $this->status) {
            return false;
        }

        $this->status = $baru;
        $this->save();

        if ($baru === StatusRapat::Selesai) {
            $this->finalisasiAbsensi();
        }

        return true;
    }

    /**
     * Perbarui status semua rapat yang masih hidup. Mengembalikan jumlah rapat yang berubah.
     */
    public static function sinkronkanStatus(?Carbon $sekarang = null): int
    {
        $sekarang ??= now();
        $batas = $sekarang->copy()->addDays(max(1, (int) config('himatif.rapat.segera_hari', 1)))->toDateString();
        $berubah = 0;

        static::query()
            ->whereIn('status', StatusRapat::belumSelesai())
            ->whereDate('tanggal', '<=', $batas) // rapat yang masih jauh pasti "Dijadwalkan"
            ->each(function (self $rapat) use ($sekarang, &$berubah) {
                if ($rapat->perbaruiStatus($sekarang)) {
                    $berubah++;
                }
            });

        return $berubah;
    }

    /**
     * Sinkronisasi yang dibatasi maksimal sekali per menit (dipanggil middleware).
     */
    public static function sinkronkanStatusBerkala(): void
    {
        Cache::remember('rapat:sinkron-status', 60, function () {
            static::sinkronkanStatus();

            return true;
        });
    }

    /**
     * Rapat selesai: pengurus peserta yang tidak punya catatan otomatis menjadi Alpa.
     */
    public function finalisasiAbsensi(): void
    {
        $sudah = $this->absensis()->pluck('pengurus_id');
        $sekarang = now();

        $baris = $this->pesertaPengurus()
            ->whereNotIn('id', $sudah)
            ->pluck('id')
            ->map(fn($id) => [
                'rapat_id' => $this->id,
                'pengurus_id' => $id,
                'status' => StatusKehadiran::Alpa->value,
                'metode' => 'sistem',
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ])
            ->all();

        if ($baris !== []) {
            Absensi::query()->insertOrIgnore($baris);
        }
    }

    public function bukaAbsensiAt(): Carbon
    {
        return $this->mulaiAt()->subMinutes((int) config('himatif.absensi.buka_sebelum_menit', 15));
    }

    /**
     * Absen dibuka N menit sebelum rapat mulai sampai jam selesai. Rapat dibatalkan tidak bisa.
     */
    public function absensiTerbuka(?Carbon $sekarang = null): bool
    {
        $sekarang ??= now();

        return $this->status !== StatusRapat::Dibatalkan
            && $sekarang->gte($this->bukaAbsensiAt())
            && $sekarang->lt($this->selesaiAt());
    }

    /**
     * Hadir atau Terlambat, bila pengurus absen pada waktu tersebut.
     */
    public function statusKehadiranSekarang(?Carbon $sekarang = null): StatusKehadiran
    {
        $sekarang ??= now();
        $batas = $this->mulaiAt()->addMinutes((int) config('himatif.absensi.toleransi_terlambat_menit', 15));

        return $sekarang->gt($batas) ? StatusKehadiran::Terlambat : StatusKehadiran::Hadir;
    }

    /**
     * Catat kehadiran lewat QR. Mengembalikan null bila pengurus sudah tercatat lewat QR/manual.
     * Pengajuan izin (atau alpa otomatis) dikalahkan oleh kehadiran nyata.
     */
    public function catatHadir(Pengurus $pengurus, ?Carbon $sekarang = null): ?Absensi
    {
        $sekarang ??= now();

        $ada = $this->absensis()->where('pengurus_id', $pengurus->id)->first();

        if ($ada && ! in_array($ada->metode, ['izin', 'sistem'], true)) {
            return null;
        }

        if ($ada?->bukti) {
            Storage::disk('local')->delete($ada->bukti);
        }

        $absensi = $ada ?? new Absensi();

        try {
            $absensi->forceFill([
                'rapat_id' => $this->id,
                'pengurus_id' => $pengurus->id,
                'status' => $this->statusKehadiranSekarang($sekarang),
                'waktu_absen' => $sekarang,
                'metode' => 'qr',
            ] + Absensi::kolomIzinKosong())->save();
        } catch (UniqueConstraintViolationException) {
            return null;
        }

        return $absensi;
    }

    /**
     * Filter daftar: ?q= (judul), ?jenis=, ?status=, ?waktu=mendatang|lalu
     *
     * @param  Builder<self>  $query
     * @param  array<string, mixed>  $filter
     */
    public function scopeFilter(Builder $query, array $filter): void
    {
        $query
            ->when($filter['q'] ?? null, fn(Builder $q, string $cari) => $q->where('judul', 'like', "%{$cari}%"))
            ->when($filter['jenis'] ?? null, fn(Builder $q, string $jenis) => $q->where('jenis', $jenis))
            ->when($filter['status'] ?? null, fn(Builder $q, string $status) => $q->where('status', $status))
            ->when(($filter['waktu'] ?? null) === 'mendatang', fn(Builder $q) => $q->whereDate('tanggal', '>=', today()))
            ->when(($filter['waktu'] ?? null) === 'lalu', fn(Builder $q) => $q->whereDate('tanggal', '<', today()));
    }

        /**
     * Batas akhir pengajuan izin: N jam setelah rapat selesai.
     */
    public function batasPengajuanIzin(): Carbon
    {
        return $this->selesaiAt()->addHours((int) config('himatif.izin.susulan_jam', 24));
    }

    /**
     * Alasan pengurus tidak boleh mengajukan/mengubah izin; null bila boleh.
     */
    public function pesanTidakBisaAjukanIzin(Pengurus $pengurus, ?Absensi $absensi = null, ?Carbon $sekarang = null): ?string
    {
        $sekarang ??= now();

        if ($this->status === StatusRapat::Dibatalkan) {
            return 'Rapat ini dibatalkan.';
        }

        if (! $this->pesertaPengurus()->whereKey($pengurus->id)->exists()) {
            return 'Anda bukan peserta rapat ini.';
        }

        if ($sekarang->gte($this->batasPengajuanIzin())) {
            return 'Batas pengajuan izin untuk rapat ini sudah lewat (' .
                $this->batasPengajuanIzin()->locale('id')->translatedFormat('d F Y, H:i') . ' WIB).';
        }

        if (! $absensi) {
            return null;
        }

        if ($absensi->status->dihitungHadir()) {
            return 'Kehadiran Anda sudah tercatat, jadi tidak perlu mengajukan izin.';
        }

        if (! in_array($absensi->metode, ['izin', 'sistem'], true)) {
            return "Kehadiran Anda sudah dicatat sekretaris sebagai {$absensi->status->label()}. Hubungi sekretaris bila perlu perubahan.";
        }

        if ($absensi->izin_status === StatusIzin::Disetujui) {
            return 'Izin Anda untuk rapat ini sudah disetujui.';
        }

        return null;
    }

    /**
     * Ajukan (atau ajukan ulang) izin/sakit. Satu pengurus satu catatan per rapat, jadi menimpa catatan lama.
     */
    public function ajukanIzin(Pengurus $pengurus, StatusKehadiran $jenis, string $alasan, string $buktiPath): Absensi
    {
        $absensi = $this->absensis()->where('pengurus_id', $pengurus->id)->first() ?? new Absensi();

        if ($absensi->bukti && $absensi->bukti !== $buktiPath) {
            Storage::disk('local')->delete($absensi->bukti);
        }

        $absensi->forceFill([
            'rapat_id' => $this->id,
            'pengurus_id' => $pengurus->id,
            'status' => $jenis,
            'metode' => 'izin',
            'waktu_absen' => null,
            'dicatat_oleh' => null,
            'keterangan' => $alasan,
            'izin_status' => StatusIzin::Menunggu,
            'bukti' => $buktiPath,
            'diajukan_at' => now(),
            'diverifikasi_oleh' => null,
            'diverifikasi_at' => null,
            'catatan_verifikasi' => null,
        ])->save();

        return $absensi;
    }

    /**
     * Batalkan pengajuan yang masih menunggu. Bila rapat sudah selesai, kembali menjadi Alpa otomatis.
     */
    public function batalkanIzin(Absensi $absensi): void
    {
        if ($absensi->bukti) {
            Storage::disk('local')->delete($absensi->bukti);
        }

        if ($this->status === StatusRapat::Selesai) {
            $absensi->forceFill([
                'status' => StatusKehadiran::Alpa,
                'metode' => 'sistem',
            ] + Absensi::kolomIzinKosong())->save();

            return;
        }

        $absensi->delete();
    }
}
