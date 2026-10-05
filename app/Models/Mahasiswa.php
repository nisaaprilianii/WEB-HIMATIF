<?php

namespace App\Models;

use App\Enums\StatusSertifikat;
use App\Enums\UserStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

#[Fillable(['nim', 'nama', 'angkatan', 'kelas', 'email', 'whatsapp'])]
class Mahasiswa extends Model
{
    use HasFactory;

    /** Pilihan filter "Keterangan" di halaman admin. */
    public const FILTER_KETERANGAN = [
        'anggota' => 'Anggota Aktif',
        'tif' => 'Mahasiswa TIF',
        'menunggu' => 'Sertifikat Menunggu Verifikasi',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'angkatan' => 'integer',
            'sertifikat_status' => StatusSertifikat::class,
            'sertifikat_diverifikasi_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Admin yang terakhir menyetujui/menolak sertifikat.
     *
     * @return BelongsTo<User, $this>
     */
    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sertifikat_diverifikasi_oleh');
    }

    public function isAnggotaAktif(): bool
    {
        return $this->sertifikat_status === StatusSertifikat::Disetujui;
    }

    /**
     * Kolom "Keterangan": hanya dua kemungkinan.
     *
     * @return array{label: string, badge: string}
     */
    public function keterangan(): array
    {
        return $this->isAnggotaAktif()
            ? ['label' => 'Anggota Aktif', 'badge' => 'success']
            : ['label' => 'Mahasiswa TIF', 'badge' => 'info'];
    }

    /**
     * Status akun login untuk badge "Status Akun".
     *
     * @return array{label: string, badge: string}
     */
    public function statusAkun(): array
    {
        return match ($this->user?->status) {
            null => ['label' => 'Belum Terdaftar', 'badge' => 'info'],
            UserStatus::Menunggu => ['label' => 'Menunggu Verifikasi', 'badge' => 'soft'],
            UserStatus::Aktif => ['label' => 'Terdaftar', 'badge' => 'success'],
            UserStatus::Nonaktif => ['label' => 'Akun Nonaktif', 'badge' => 'neutral'],
        };
    }

    /**
     * @return HasMany<Pengurus, $this>
     */
    public function pengurus(): HasMany
    {
        return $this->hasMany(Pengurus::class);
    }

    public function punyaSertifikat(): bool
    {
        return filled($this->sertifikat_pekmat);
    }

    /**
     * Simpan file sertifikat baru (file lama dihapus). Belum memanggil save().
     *
     * - Diunggah ADMIN ($verifikator diisi) → langsung disetujui.
     * - Diunggah MAHASISWA sendiri          → menunggu verifikasi admin.
     */
    public function gantiSertifikat(UploadedFile $file, ?User $verifikator = null): void
    {
        $this->hapusFileSertifikat();

        // Disk "local" = storage/app/private → tidak bisa dibuka lewat URL langsung.
        $this->sertifikat_pekmat = $file->store('sertifikat-pekmat', 'local');
        $this->sertifikat_catatan = null;

        if ($verifikator) {
            $this->tandaiSertifikat(StatusSertifikat::Disetujui, $verifikator);
        } else {
            $this->sertifikat_status = StatusSertifikat::Menunggu;
            $this->sertifikat_diverifikasi_oleh = null;
            $this->sertifikat_diverifikasi_at = null;
        }
    }

    /**
     * Keputusan admin atas sertifikat. Belum memanggil save().
     */
    public function tandaiSertifikat(StatusSertifikat $status, User $verifikator, ?string $catatan = null): void
    {
        $this->sertifikat_status = $status;
        $this->sertifikat_catatan = $catatan;
        $this->sertifikat_diverifikasi_oleh = $verifikator->id;
        $this->sertifikat_diverifikasi_at = now();
    }

    public function hapusFileSertifikat(): void
    {
        if ($this->sertifikat_pekmat) {
            Storage::disk('local')->delete($this->sertifikat_pekmat);
        }
    }

    /**
     * Filter daftar admin: ?q= (nama/NIM/email), ?angkatan=, ?kelas=, ?keterangan= (lihat FILTER_KETERANGAN)
     *
     * @param  Builder<self>  $query
     * @param  array<string, mixed>  $filter
     */
    public function scopeFilter(Builder $query, array $filter): void
    {
        $query
            ->when($filter['q'] ?? null, fn(Builder $q, string $cari) => $q->where(
                fn(Builder $q) => $q->where('nim', 'like', "%{$cari}%")
                    ->orWhere('nama', 'like', "%{$cari}%")
                    ->orWhere('email', 'like', "%{$cari}%")
            ))
            ->when($filter['angkatan'] ?? null, fn(Builder $q, $angkatan) => $q->where('angkatan', $angkatan))
            ->when($filter['kelas'] ?? null, fn(Builder $q, $kelas) => $q->where('kelas', $kelas))
            ->when($filter['keterangan'] ?? null, fn(Builder $q, $keterangan) => match ($keterangan) {
                'anggota' => $q->where('sertifikat_status', StatusSertifikat::Disetujui),
                // NULL harus disebut eksplisit: `!=` di SQL tidak pernah cocok dengan NULL.
                'tif' => $q->where(fn(Builder $q) => $q->whereNull('sertifikat_status')
                    ->orWhere('sertifikat_status', '!=', StatusSertifikat::Disetujui)),
                'menunggu' => $q->where('sertifikat_status', StatusSertifikat::Menunggu),
                default => $q,
            });
    }
}
