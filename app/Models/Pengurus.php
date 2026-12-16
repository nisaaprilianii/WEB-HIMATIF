<?php

namespace App\Models;

use App\Enums\Jabatan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['periode_id', 'jabatan', 'departemen_id', 'divisi_id', 'is_aktif'])]
class Pengurus extends Model
{
    use HasFactory;

    // Tanpa ini Laravel menebak nama tabel "penguruses".
    protected $table = 'pengurus';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jabatan' => Jabatan::class,
            'is_aktif' => 'boolean',
        ];
    }

    /** @return BelongsTo<Periode, $this> */
    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class);
    }

    /** @return BelongsTo<Mahasiswa, $this> */
    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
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

    /** @return HasMany<Absensi, $this> */
    public function absensis(): HasMany
    {
        return $this->hasMany(Absensi::class);
    }

    public function fotoUrl(): ?string
    {
        if (! $this->foto) {
            return null;
        }

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('public');

        return $disk->url($this->foto);
    }

    /**
     * Pengurus aktif di periode yang sedang aktif.
     *
     * @param  Builder<self>  $query
     */
    public function scopeAktifSekarang(Builder $query): void
    {
        $query->where('is_aktif', true)->whereRelation('periode', 'is_aktif', true);
    }

    /**
     * Urutan tampil: periode terbaru, lalu Ketua → Staff, lalu nama.
     *
     * @param  Builder<self>  $query
     */
    public function scopeUrut(Builder $query): void
    {
        $query
            ->orderByDesc(Periode::select('tanggal_mulai')->whereColumn('periodes.id', 'pengurus.periode_id'))
            ->orderByRaw(Jabatan::sqlUrutan('pengurus.jabatan'))
            ->orderBy(Mahasiswa::select('nama')->whereColumn('mahasiswas.id', 'pengurus.mahasiswa_id'));
    }

    /**
     * Filter daftar admin: ?q= (nama/NIM), ?periode=, ?departemen=, ?jabatan=
     *
     * @param  Builder<self>  $query
     * @param  array<string, mixed>  $filter
     */
    public function scopeFilter(Builder $query, array $filter): void
    {
        $query
            ->when($filter['q'] ?? null, fn(Builder $q, string $cari) => $q->whereHas(
                'mahasiswa',
                fn(Builder $q) => $q->where('nim', 'like', "%{$cari}%")->orWhere('nama', 'like', "%{$cari}%")
            ))
            ->when($filter['periode'] ?? null, fn(Builder $q, $id) => $q->where('periode_id', $id))
            ->when($filter['departemen'] ?? null, fn(Builder $q, $id) => $q->where('departemen_id', $id))
            ->when($filter['jabatan'] ?? null, fn(Builder $q, $jabatan) => $q->where('jabatan', $jabatan));
    }
}
