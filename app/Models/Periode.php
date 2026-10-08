<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

#[Fillable(['nama', 'judul', 'tanggal_mulai', 'tanggal_selesai', 'sejarah', 'visi', 'misi', 'banner'])]
class Periode extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'is_aktif' => 'boolean',
            'misi' => 'array',
        ];
    }

    /**
     * Periode yang sedang berjalan (paling banyak satu).
     */
    public static function aktif(): ?self
    {
        return static::where('is_aktif', true)->first();
    }

    /**
     * Jadikan periode ini satu-satunya yang aktif.
     */
    public function jadikanAktif(): void
    {
        DB::transaction(function () {
            static::whereKeyNot($this->getKey())->where('is_aktif', true)->update(['is_aktif' => false]);
            $this->forceFill(['is_aktif' => true])->save();
        });
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeTerbaru(Builder $query): void
    {
        $query->orderByDesc('tanggal_mulai');
    }

    public function bannerUrl(): ?string
    {
        if (! $this->banner) {
            return null;
        }

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('public');

        return $disk->url($this->banner);
    }

    /**
     * @return HasMany<Pengurus, $this>
     */
    public function pengurus(): HasMany
    {
        return $this->hasMany(Pengurus::class);
    }

    /**
     * Susunan pengurus manual untuk periode lama (lihat ArsipPengurus).
     *
     * @return HasMany<ArsipPengurus, $this>
     */
    public function arsipPengurus(): HasMany
    {
        return $this->hasMany(ArsipPengurus::class)->orderBy('urutan');
    }
}
