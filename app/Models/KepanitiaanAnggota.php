<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['pengurus_id', 'nama', 'peran', 'urutan'])]
class KepanitiaanAnggota extends Model
{
    protected $table = 'kepanitiaan_anggotas';

    public const PERAN = [
        'koordinator' => 'Koordinator Divisi',
        'anggota' => 'Anggota',
    ];

    public function isKoordinator(): bool
    {
        return $this->peran === 'koordinator';
    }
}