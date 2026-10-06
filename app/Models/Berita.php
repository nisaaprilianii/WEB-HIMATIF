<?php

namespace App\Models;

use App\Enums\StatusBerita;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable(['judul', 'kategori', 'ringkasan', 'konten', 'status', 'diterbitkan_at'])]
class Berita extends Model
{
    use HasFactory;

    /** Warna badge per kategori (sesuai desain). Kategori baru tanpa warna → 'neutral'. */
    public const WARNA_KATEGORI = [
        'Kegiatan' => 'soft',
        'Pengumuman' => 'info',
        'Akademik' => 'success',
        'HIMATIF' => 'warning',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StatusBerita::class,
            'diterbitkan_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Slug dibuat sekali saat berita pertama disimpan. Judul diedit → URL tetap (link yang
        // sudah dibagikan tidak rusak).
        static::creating(function (Berita $berita) {
            $berita->slug ??= static::slugUnik($berita->judul);
        });
    }

    public static function slugUnik(string $judul): string
    {
        $dasar = Str::slug($judul) ?: 'berita';
        $slug = $dasar;

        for ($i = 2; static::where('slug', $slug)->exists(); $i++) {
            $slug = "{$dasar}-{$i}";
        }

        return $slug;
    }

    /** @return BelongsTo<User, $this> */
    public function penulis(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penulis_id');
    }

    /**
     * Yang boleh dilihat publik: berstatus Published DAN tanggal publish sudah lewat.
     *
     * @param  Builder<self>  $query
     */
    public function scopeTayang(Builder $query): void
    {
        $query->where('status', StatusBerita::Terbit)->where('diterbitkan_at', '<=', now());
    }

    public function isTayang(): bool
    {
        return $this->status === StatusBerita::Terbit && $this->diterbitkan_at->isPast();
    }

    /**
     * Published tapi tanggalnya belum tiba.
     */
    public function isTerjadwal(): bool
    {
        return $this->status === StatusBerita::Terbit && $this->diterbitkan_at->isFuture();
    }

    public function warnaKategori(): string
    {
        return self::WARNA_KATEGORI[$this->kategori] ?? 'neutral';
    }

    public function thumbnailUrl(): string
    {
        // asset() mengikuti alamat yang sedang dibuka (127.0.0.1:8000, domain asli, dll.),
        // jadi gambar tetap tampil walau APP_URL di .env tidak sama persis.
        return asset('storage/' . $this->thumbnail);
    }

    /**
     * Format yang dipakai <x-card.berita> (sama dengan data contoh lama).
     *
     * @return array{title: string, category: string, date: string, image: string, excerpt: string, url: string}
     */
    public function kartu(): array
    {
        return [
            'title' => $this->judul,
            'category' => $this->kategori,
            'date' => $this->diterbitkan_at->translatedFormat('d F Y'),
            'image' => $this->thumbnailUrl(),
            'excerpt' => $this->ringkasan,
            'url' => route('berita.show', $this),
        ];
    }

    /**
     * Filter admin: ?q= (judul/ringkasan/kategori), ?kategori=, ?status= (draft|terbit|terjadwal), ?urut=
     *
     * @param  Builder<self>  $query
     * @param  array<string, mixed>  $filter
     */
    public function scopeFilter(Builder $query, array $filter): void
    {
        $query
            ->when($filter['q'] ?? null, fn(Builder $q, string $cari) => $q->where(
                fn(Builder $q) => $q->where('judul', 'like', "%{$cari}%")
                    ->orWhere('ringkasan', 'like', "%{$cari}%")
                    ->orWhere('kategori', 'like', "%{$cari}%")
            ))
            ->when($filter['kategori'] ?? null, fn(Builder $q, $kategori) => $q->where('kategori', $kategori))
            ->when($filter['status'] ?? null, fn(Builder $q, $status) => match ($status) {
                'draft' => $q->where('status', StatusBerita::Draft),
                'terbit' => $q->tayang(),
                'terjadwal' => $q->where('status', StatusBerita::Terbit)->where('diterbitkan_at', '>', now()),
                default => $q,
            })
            ->tap(fn(Builder $q) => match ($filter['urut'] ?? 'terbaru') {
                'terlama' => $q->orderBy('diterbitkan_at'),
                'judul' => $q->orderBy('judul'),
                default => $q->orderByDesc('diterbitkan_at'),
            });
    }
}
