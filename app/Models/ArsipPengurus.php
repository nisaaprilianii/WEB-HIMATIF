<?php

namespace App\Models;

use App\Enums\Jabatan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Pengurus periode lama yang diketik manual di form Sejarah (bukan dari Data BPH).
 */
#[Fillable(['jabatan', 'departemen_id', 'divisi_id', 'nama', 'urutan'])]
class ArsipPengurus extends Model
{
    protected $table = 'arsip_pengurus';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['jabatan' => Jabatan::class];
    }

    public function fotoUrl(): ?string
    {
        return $this->foto ? asset('storage/' . $this->foto) : null;
    }
}
