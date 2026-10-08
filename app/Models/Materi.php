<?php

namespace App\Models;

use App\Enums\StatusBerita;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;

/**
 * Status memakai enum yang sama dengan berita (draft/terbit, label Draft/Published).
 */
#[Fillable(['mata_kuliah_id', 'judul', 'deskripsi', 'tahun_ajaran', 'dosen', 'status'])]
class Materi extends Model
{
    use HasFactory;

    public const TIPE = ['pdf', 'ppt', 'pptx'];

    public const MAKS_KB = 20480; // 20 MB

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StatusBerita::class,
            'diterbitkan_at' => 'datetime',
            'jumlah_unduh' => 'integer',
            'file_ukuran' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Tanggal terbit diisi otomatis saat PERTAMA kali Published (tidak berubah bila di-draft-kan lalu terbit lagi).
        static::saving(function (Materi $materi) {
            if ($materi->status === StatusBerita::Terbit && ! $materi->diterbitkan_at) {
                $materi->diterbitkan_at = now();
            }
        });
    }

    /** @return BelongsTo<MataKuliah, $this> */
    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class);
    }

    /** @return BelongsTo<User, $this> */
    public function penulis(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penulis_id');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeTerbit(Builder $query): void
    {
        $query->where('status', StatusBerita::Terbit);
    }

    public function isTerbit(): bool
    {
        return $this->status === StatusBerita::Terbit;
    }

    /**
     * Simpan file baru ke disk private (file lama dihapus). Belum memanggil save().
     */
    public function gantiFile(UploadedFile $file): void
    {
        $this->hapusFile();

        $this->file_path = $file->store('materi', 'local');
        $this->file_nama = $file->getClientOriginalName();
        $this->file_tipe = strtolower($file->getClientOriginalExtension());
        $this->file_ukuran = $file->getSize();
    }

    public function hapusFile(): void
    {
        if ($this->file_path) {
            Storage::disk('local')->delete($this->file_path);
        }
    }

    public function ukuranTampil(): string
    {
        return Number::fileSize($this->file_ukuran, precision: 1);
    }

    /**
     * Nama file saat diunduh: "Struktur Data - Pertemuan 3.pdf", bukan nama hash di storage.
     */
    public function namaUnduhan(): string
    {
        $judul = trim(preg_replace('/[\\\\\/:*?"<>|]+/', '', $this->judul));

        return "{$this->mataKuliah->nama} - {$judul}.{$this->file_tipe}";
    }

    /**
     * Format yang dipakai <x-card.materi>.
     *
     * @return array<string, mixed>
     */
    public function kartu(): array
    {
        return [
            'title' => $this->judul,
            'type' => $this->file_tipe === 'pdf' ? 'pdf' : 'ppt',
            'semester' => $this->mataKuliah->semester,
            'prodi' => $this->mataKuliah->nama,
            'dosen' => $this->dosen ?: '–',
            'description' => $this->deskripsi,
            'date' => ($this->diterbitkan_at ?? $this->created_at)->translatedFormat('d M Y'),
            'size' => $this->ukuranTampil(),
            'url' => route('materi.show', $this),
            'unduh' => route('materi.unduh', $this),
        ];
    }

    /**
     * Filter admin & publik: ?q=, ?mata_kuliah=, ?semester=, ?tahun=
     *
     * @param  Builder<self>  $query
     * @param  array<string, mixed>  $filter
     */
    public function scopeFilter(Builder $query, array $filter): void
    {
        $query
            ->when($filter['q'] ?? null, fn (Builder $q, string $cari) => $q->where(
                fn (Builder $q) => $q->where('judul', 'like', "%{$cari}%")
                    ->orWhere('deskripsi', 'like', "%{$cari}%")
                    ->orWhere('dosen', 'like', "%{$cari}%")
                    ->orWhereRelation('mataKuliah', 'nama', 'like', "%{$cari}%")
            ))
            ->when($filter['mata_kuliah'] ?? null, fn (Builder $q, $id) => $q->where('mata_kuliah_id', $id))
            ->when($filter['semester'] ?? null, fn (Builder $q, $s) => $q->whereRelation('mataKuliah', 'semester', $s))
            ->when($filter['tahun'] ?? null, fn (Builder $q, $t) => $q->where('tahun_ajaran', $t));
    }

    /**
     * Pilihan tahun ajaran: tahun ajaran berjalan + 4 sebelumnya (mis. 2026/2027 … 2022/2023).
     *
     * @return list<string>
     */
    public static function pilihanTahunAjaran(): array
    {
        // Tahun ajaran baru dimulai Agustus.
        $awal = now()->month >= 8 ? now()->year : now()->year - 1;

        return array_map(fn (int $t) => $t.'/'.($t + 1), range($awal, $awal - 4));
    }
}