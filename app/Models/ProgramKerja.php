<?php

namespace App\Models;

use App\Enums\Jabatan;
use App\Enums\StatusProgramKerja;
use App\Enums\VisibilitasProgramKerja;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'departemen_id',
    'ketua_pelaksana_id',
    'nama',
    'kategori',
    'deskripsi',
    'lokasi',
    'target_peserta',
    'tanggal_mulai',
    'tanggal_selesai',
    'tautan_dokumentasi',
    'tautan_pendaftaran',
])]
class ProgramKerja extends Model
{
    protected $table = 'program_kerjas';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'dibatalkan' => 'boolean',
            'visibilitas' => VisibilitasProgramKerja::class,
            'diterbitkan_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Slug dibuat sekali; nama diedit → URL tetap.
        static::creating(function (self $pk) {
            $dasar = Str::slug($pk->nama) ?: 'program-kerja';
            $slug = $dasar;
            for ($i = 2; static::where('slug', $slug)->exists(); $i++) {
                $slug = "{$dasar}-{$i}";
            }
            $pk->slug ??= $slug;
        });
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

    /** @return BelongsTo<Pengurus, $this> */
    public function ketuaPelaksana(): BelongsTo
    {
        return $this->belongsTo(Pengurus::class, 'ketua_pelaksana_id');
    }

    /** @return BelongsTo<User, $this> */
    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    /** @return HasOne<Kepanitiaan, $this> */
    public function kepanitiaan(): HasOne
    {
        return $this->hasOne(Kepanitiaan::class);
    }

    // ---------------------------------------------------------------- status & tampilan

    public function status(): StatusProgramKerja
    {
        return match (true) {
            $this->dibatalkan => StatusProgramKerja::Batal,
            today()->lt($this->tanggal_mulai) => StatusProgramKerja::Rencana,
            today()->gt($this->tanggal_selesai) => StatusProgramKerja::Selesai,
            default => StatusProgramKerja::Berjalan,
        };
    }

    public function tanggalLabel(): string
    {
        $a = $this->tanggal_mulai->copy()->locale('id');
        $b = $this->tanggal_selesai->copy()->locale('id');

        return match (true) {
            $a->isSameDay($b) => $a->translatedFormat('d F Y'),
            $a->format('Y-m') === $b->format('Y-m') => $a->format('d') . ' - ' . $b->translatedFormat('d F Y'),
            default => $a->translatedFormat('d F Y') . ' - ' . $b->translatedFormat('d F Y'),
        };
    }

    public function thumbnailUrl(): string
    {
        return $this->thumbnail ? asset('storage/' . $this->thumbnail) : asset('images/brand/logo.png');
    }

    public function isTerbit(): bool
    {
        return $this->visibilitas === VisibilitasProgramKerja::Terbit;
    }

    /**
     * Format <x-card.kegiatan> (beranda).
     *
     * @return array{title: string, date: string, location: string, image: string, url: string}
     */
    public function kartuKegiatan(): array
    {
        return [
            'title' => $this->nama,
            'date' => $this->tanggalLabel(),
            'location' => $this->lokasi ?: 'Akan diumumkan',
            'image' => $this->thumbnailUrl(),
            'url' => route('program-kerja.show', $this),
        ];
    }

    /**
     * Format <x-card.berita> (halaman Sejarah).
     *
     * @return array<string, string>
     */
    public function kartuProker(): array
    {
        return [
            'title' => $this->nama,
            'category' => $this->departemen?->kode ?? 'HIMATIF',
            'type' => 'Program Kerja',
            'date' => $this->tanggalLabel(),
            'image' => $this->thumbnailUrl(),
            'excerpt' => Str::limit((string) $this->deskripsi, 160),
            'url' => route('program-kerja.show', $this),
        ];
    }

    // ---------------------------------------------------------------- hak akses

    /**
     * Admin, Sekum, Ketua, Wakil: semua program kerja.
     */
    public static function kelolaSemua(User $user): bool
    {
        return $user->isAdmin() || in_array(
            $user->pengurusAktif()?->jabatan,
            [Jabatan::SekretarisUmum, Jabatan::Ketua, Jabatan::WakilKetua],
            true,
        );
    }

    /**
     * Departemen yang dikunci untuk Kadep & Sekdep (null = bebas).
     */
    public static function departemenTerkunci(User $user): ?int
    {
        $pengurus = $user->pengurusAktif();

        return in_array($pengurus?->jabatan, [Jabatan::KepalaDepartemen, Jabatan::SekretarisDepartemen], true)
            ? $pengurus->departemen_id
            : null;
    }

    // ---------------------------------------------------------------- scope

    /**
     * Seluruh BPH aktif (dan admin) melihat semua program kerja.
     *
     * @param  Builder<self>  $query
     */
    public function scopeDapatDilihatOleh(Builder $query, User $user): void
    {
        if (! $user->isAdmin() && ! $user->pengurusAktif()) {
            $query->whereRaw('1 = 0');
        }
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeTerbit(Builder $query): void
    {
        $query->where('visibilitas', VisibilitasProgramKerja::Terbit->value);
    }

    /**
     * Belum selesai & tidak dibatalkan, urut tanggal mulai (untuk "Kegiatan Mendatang").
     *
     * @param  Builder<self>  $query
     */
    public function scopeMendatang(Builder $query): void
    {
        $query->where('dibatalkan', false)
            ->whereDate('tanggal_selesai', '>=', today())
            ->orderBy('tanggal_mulai');
    }

    /**
     * Filter admin: q, visibilitas, departemen, status, periode.
     *
     * @param  Builder<self>  $query
     * @param  array<string, mixed>  $filter
     */
    public function scopeFilter(Builder $query, array $filter): void
    {
        $hariIni = today()->toDateString();

        $query
            ->when($filter['q'] ?? null, fn(Builder $q, string $cari) => $q->where('nama', 'like', "%{$cari}%"))
            ->when($filter['visibilitas'] ?? null, fn(Builder $q, $v) => $q->where('visibilitas', $v))
            ->when($filter['departemen'] ?? null, fn(Builder $q, $d) => $q->where('departemen_id', $d))
            ->when($filter['periode'] ?? null, fn(Builder $q, $p) => $q->where('periode_id', $p))
            ->when($filter['status'] ?? null, fn(Builder $q, $s) => match ($s) {
                'batal' => $q->where('dibatalkan', true),
                'rencana' => $q->where('dibatalkan', false)->whereDate('tanggal_mulai', '>', $hariIni),
                'berjalan' => $q->where('dibatalkan', false)->whereDate('tanggal_mulai', '<=', $hariIni)->whereDate('tanggal_selesai', '>=', $hariIni),
                'selesai' => $q->where('dibatalkan', false)->whereDate('tanggal_selesai', '<', $hariIni),
                default => $q,
            });
    }
}
