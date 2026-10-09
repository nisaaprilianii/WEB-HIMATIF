<?php

namespace App\Models;

use App\Enums\StatusAspirasi;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Aspirasi mahasiswa. Identitas (nama, NIM, kelas) disalin dari akun saat dikirim,
 * dan hanya boleh dilihat pemegang izin `lihat-identitas-aspirasi` (admin).
 */
#[Fillable(['nama', 'nim', 'kelas', 'jenis', 'judul', 'isi'])]
class Aspirasi extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StatusAspirasi::class,
            'ditanggapi_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Departemen, $this> */
    public function departemen(): BelongsTo
    {
        return $this->belongsTo(Departemen::class);
    }

    /** @return BelongsTo<User, $this> */
    public function penanggap(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditanggapi_oleh');
    }

    /**
     * Label jenis dari config. Jenis yang sudah dihapus dari config tetap tampil apa adanya.
     */
    public function jenisLabel(): string
    {
        return config("himatif.jenis_aspirasi.{$this->jenis}", $this->jenis);
    }

    /**
     * Simpan tanggapan + status. Penanggap & waktunya hanya berubah bila isi tanggapan berubah.
     */
    public function tanggapi(StatusAspirasi $status, ?string $tanggapan, ?int $departemenId, User $oleh): void
    {
        $this->status = $status;
        $this->departemen_id = $departemenId;
        $this->tanggapan = filled($tanggapan) ? trim($tanggapan) : null;

        if ($this->isDirty('tanggapan')) {
            $this->ditanggapi_oleh = $this->tanggapan ? $oleh->id : null;
            $this->ditanggapi_at = $this->tanggapan ? now() : null;
        }

        $this->save();
    }

    /**
     * Filter halaman admin. Pencarian nama/NIM hanya dipakai bila $cariIdentitas = true,
     * supaya pengurus tanpa izin identitas tidak bisa "menebak" pengirim lewat pencarian.
     *
     * @param  array<string, mixed>  $filter
     */
    public function scopeFilter(Builder $query, array $filter, bool $cariIdentitas = false): void
    {
        $query
            ->when($filter['q'] ?? null, function (Builder $q, string $cari) use ($cariIdentitas) {
                $q->where(function (Builder $q) use ($cari, $cariIdentitas) {
                    $q->where('judul', 'like', "%{$cari}%")->orWhere('isi', 'like', "%{$cari}%");

                    if ($cariIdentitas) {
                        $q->orWhere('nama', 'like', "%{$cari}%")->orWhere('nim', 'like', "%{$cari}%");
                    }
                });
            })
            ->when($filter['jenis'] ?? null, fn(Builder $q, string $jenis) => $q->where('jenis', $jenis))
            ->when(StatusAspirasi::tryFrom((string) ($filter['status'] ?? '')), fn(Builder $q, StatusAspirasi $s) => $q->where('status', $s))
            ->when($filter['departemen'] ?? null, fn(Builder $q, $id) => $q->where('departemen_id', $id))
            ->latest()->latest('id');
    }
}
