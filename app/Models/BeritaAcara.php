<?php

namespace App\Models;

use App\Enums\StatusBeritaAcara;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Berita acara rapat. Data rapat (judul, tempat, waktu) dan peserta TIDAK disimpan di sini:
 * diambil otomatis dari rapat & absensi. Yang diinput manual hanya hasil kegiatan dan dokumentasi.
 * Status/penulis/pengirim/peserta sengaja tidak fillable (diatur controller).
 */
#[Fillable(['hasil_kegiatan'])]
class BeritaAcara extends Model
{
    protected $table = 'berita_acaras';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StatusBeritaAcara::class,
            'disubmit_at' => 'datetime',
            'peserta' => 'array',
        ];
    }

    /** @return BelongsTo<Rapat, $this> */
    public function rapat(): BelongsTo
    {
        return $this->belongsTo(Rapat::class);
    }

    /** @return BelongsTo<User, $this> */
    public function penulis(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditulis_oleh');
    }

    /** @return BelongsTo<User, $this> */
    public function pengirim(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disubmit_oleh');
    }

    /** @return HasMany<BeritaAcaraDokumentasi, $this> */
    public function dokumentasis(): HasMany
    {
        return $this->hasMany(BeritaAcaraDokumentasi::class)->orderBy('id');
    }

    public function isTerkirim(): bool
    {
        return $this->status === StatusBeritaAcara::Terkirim;
    }
}