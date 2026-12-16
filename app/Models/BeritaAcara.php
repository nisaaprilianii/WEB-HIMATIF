<?php

namespace App\Models;

use App\Enums\StatusBeritaAcara;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Notulen rapat. Draft hanya terlihat penulisnya; setelah dikirim terbaca seluruh pengurus aktif.
 * Status/penulis/pengirim sengaja tidak fillable (diatur controller).
 */
#[Fillable(['pembahasan', 'keputusan', 'tindak_lanjut'])]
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

    public function isTerkirim(): bool
    {
        return $this->status === StatusBeritaAcara::Terkirim;
    }
}