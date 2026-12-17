<?php

namespace App\Models;

use App\Enums\StatusIzin;
use App\Enums\StatusKehadiran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan kehadiran satu pengurus pada satu rapat.
 * Semua kolom diisi lewat forceFill di Rapat/controller (tidak ada mass-assignment dari form).
 */
class Absensi extends Model
{
    protected $table = 'absensis';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StatusKehadiran::class,
            'izin_status' => StatusIzin::class,
            'waktu_absen' => 'datetime',
            'diajukan_at' => 'datetime',
            'diverifikasi_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Rapat, $this> */
    public function rapat(): BelongsTo
    {
        return $this->belongsTo(Rapat::class);
    }

    /** @return BelongsTo<Pengurus, $this> */
    public function pengurus(): BelongsTo
    {
        return $this->belongsTo(Pengurus::class);
    }

    /** @return BelongsTo<User, $this> */
    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }

    /** @return BelongsTo<User, $this> */
    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    /**
     * Catatan yang sudah "beres" untuk pengingat: kehadiran nyata (QR/manual) atau izin yang masih berlaku/diproses.
     *
     * @param  Builder<self>  $query
     */
    public function scopeTuntas(Builder $query): void
    {
        $query->where(fn(Builder $q) => $q
            ->whereIn('metode', ['qr', 'manual'])
            ->orWhereIn('izin_status', [StatusIzin::Menunggu->value, StatusIzin::Disetujui->value]));
    }

    /**
     * Kolom-kolom izin yang dikosongkan saat pengajuan batal/ditimpa kehadiran.
     *
     * @return array<string, null>
     */
    public static function kolomIzinKosong(): array
    {
        return [
            'keterangan' => null,
            'izin_status' => null,
            'bukti' => null,
            'diajukan_at' => null,
            'diverifikasi_oleh' => null,
            'diverifikasi_at' => null,
            'catatan_verifikasi' => null,
        ];
    }

    public function setujuiIzin(User $verifikator): void
    {
        $this->forceFill([
            'izin_status' => StatusIzin::Disetujui,
            'diverifikasi_oleh' => $verifikator->id,
            'diverifikasi_at' => now(),
            'catatan_verifikasi' => null,
        ])->save();
    }

    /**
     * Penolakan menjadikan status Alpa; pengajuan tetap tersimpan sebagai riwayat.
     */
    public function tolakIzin(User $verifikator, string $catatan): void
    {
        $this->forceFill([
            'status' => StatusKehadiran::Alpa,
            'izin_status' => StatusIzin::Ditolak,
            'diverifikasi_oleh' => $verifikator->id,
            'diverifikasi_at' => now(),
            'catatan_verifikasi' => $catatan,
        ])->save();
    }

    public function metodeLabel(): string
    {
        return match ($this->metode) {
            'qr' => 'QR',
            'manual' => 'Manual',
            'izin' => 'Pengajuan',
            default => 'Sistem',
        };
    }
}