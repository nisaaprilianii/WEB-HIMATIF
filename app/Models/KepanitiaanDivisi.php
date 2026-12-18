<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nama', 'urutan', 'jobdesk'])]
class KepanitiaanDivisi extends Model
{
    protected $table = 'kepanitiaan_divisis';

    /** @return BelongsTo<Kepanitiaan, $this> */
    public function kepanitiaan(): BelongsTo
    {
        return $this->belongsTo(Kepanitiaan::class);
    }

    /** @return HasMany<KepanitiaanAnggota, $this> */
    public function anggotas(): HasMany
    {
        return $this->hasMany(KepanitiaanAnggota::class)->orderBy('urutan')->orderBy('id');
    }
}