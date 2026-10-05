<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;

#[Fillable(['kode', 'nama', 'deskripsi', 'logo', 'urutan'])]
class Departemen extends Model
{
    use HasFactory;

    /**
     * @return HasMany<Divisi, $this>
     */
    public function divisis(): HasMany
    {
        return $this->hasMany(Divisi::class)->orderBy('urutan')->orderBy('nama');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeUrut(Builder $query): void
    {
        $query->orderBy('urutan')->orderBy('kode');
    }

    public function logoUrl(): string
    {
        if (! $this->logo) {
            return asset('images/brand/logo.png');
        }

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('public');

        return $disk->url($this->logo);
    }

    /**
     * @return HasMany<Pengurus, $this>
     */
    public function pengurus(): HasMany
    {
        return $this->hasMany(Pengurus::class);
    }
}
