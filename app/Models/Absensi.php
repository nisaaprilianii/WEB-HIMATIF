<?php

namespace App\Models;

use App\Enums\StatusKehadiran;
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
            'waktu_absen' => 'datetime',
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

    public function metodeLabel(): string
    {
        return match ($this->metode) {
            'qr' => 'QR',
            'manual' => 'Manual',
            default => 'Sistem',
        };
    }
}