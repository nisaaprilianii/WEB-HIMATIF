<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['path', 'keterangan'])]
class BeritaAcaraDokumentasi extends Model
{
    protected $table = 'berita_acara_dokumentasis';

    /** @return BelongsTo<BeritaAcara, $this> */
    public function beritaAcara(): BelongsTo
    {
        return $this->belongsTo(BeritaAcara::class);
    }
}