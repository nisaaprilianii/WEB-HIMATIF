<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nama', 'semester'])]
class MataKuliah extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['semester' => 'integer'];
    }

    /** @return HasMany<Materi, $this> */
    public function materis(): HasMany
    {
        return $this->hasMany(Materi::class);
    }
}
