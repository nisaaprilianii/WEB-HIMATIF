<?php

namespace App\Models;

use App\Enums\Jabatan;
use App\Enums\JenisRapat;
use App\Enums\StatusRapat;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'jenis', 'departemen_id', 'divisi_id', 'judul', 'deskripsi',
    'tanggal', 'jam_mulai', 'jam_selesai', 'lokasi', 'tautan_online', 'status',
])]
class Rapat extends Model
{
    use HasFactory;

    protected $table = 'rapats';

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

    /** @return BelongsTo<Divisi, $this> */
    public function divisi(): BelongsTo
    {
        return $this->belongsTo(Divisi::class);
    }

    /** @return BelongsTo<User, $this> */
    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function waktuLabel(): string
    {
        return substr((string) $this->jam_mulai, 0, 5) . ' - ' . substr((string) $this->jam_selesai, 0, 5) . ' WIB';
    }

    public function sasaranLabel(): string
    {
        return match ($this->jenis) {
            JenisRapat::Inti => 'Pengurus inti (Ketua, Wakil, Sekretaris, Bendahara)',
            JenisRapat::Pleno => 'Seluruh pengurus aktif',
            JenisRapat::Departemen => 'Departemen ' . ($this->departemen?->kode ?? '-'),
            JenisRapat::Divisi => ($this->divisi?->nama ?? 'Divisi') . ' (' . ($this->departemen?->kode ?? '-') . ')',
        };
    }

    /**
     * Pengurus yang WAJIB hadir di rapat ini (dipakai juga oleh absensi nanti).
     *
     * @return Builder<Pengurus>
     */
    public function pesertaPengurus(): Builder
    {
        $inti = collect(Jabatan::cases())
            ->filter(fn(Jabatan $j) => $j->isInti())
            ->map(fn(Jabatan $j) => $j->value)
            ->all();

        return Pengurus::query()
            ->where('periode_id', $this->periode_id)
            ->where('is_aktif', true)
            ->when($this->jenis === JenisRapat::Inti, fn(Builder $q) => $q->whereIn('jabatan', $inti))
            ->when($this->jenis === JenisRapat::Departemen, fn(Builder $q) => $q->where('departemen_id', $this->departemen_id))
            ->when($this->jenis === JenisRapat::Divisi, fn(Builder $q) => $q->where('divisi_id', $this->divisi_id));
    }

    /**
     * Boleh mengelola rapat jenis apa pun (admin, Ketua, Wakil Ketua, Sekretaris Umum).
     */
    public static function kelolaSemua(User $user): bool
    {
        return $user->isAdmin() || in_array(
            $user->pengurusAktif()?->jabatan,
            [Jabatan::Ketua, Jabatan::WakilKetua, Jabatan::SekretarisUmum],
            true,
        );
    }

    /**
     * Jenis rapat yang boleh dibuat user ini. Kadep/Sekdep hanya rapat departemen & divisi.
     *
     * @return list<JenisRapat>
     */
    public static function jenisUntuk(User $user): array
    {
        return self::kelolaSemua($user)
            ? JenisRapat::cases()
            : [JenisRapat::Departemen, JenisRapat::Divisi];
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

        $kepalaDepartemen = in_array($pengurus->jabatan, [Jabatan::KepalaDepartemen, Jabatan::SekretarisDepartemen], true);

        $query->where('periode_id', $pengurus->periode_id)->where(function (Builder $w) use ($pengurus, $kepalaDepartemen) {
            $w->where('jenis', JenisRapat::Pleno->value)
                ->when($pengurus->departemen_id, fn(Builder $q, $dept) => $q->orWhere(
                    fn(Builder $x) => $x->where('jenis', JenisRapat::Departemen->value)->where('departemen_id', $dept)
                ))
                ->when($kepalaDepartemen, fn(Builder $q) => $q->orWhere(
                    fn(Builder $x) => $x->where('jenis', JenisRapat::Divisi->value)->where('departemen_id', $pengurus->departemen_id)
                ))
                ->when(! $kepalaDepartemen && $pengurus->divisi_id, fn(Builder $q) => $q->orWhere(
                    fn(Builder $x) => $x->where('jenis', JenisRapat::Divisi->value)->where('divisi_id', $pengurus->divisi_id)
                ));
        });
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
}