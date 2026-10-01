<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        // Angka diisi bertahap per fitur (lihat docs/DATABASE.md → F11).
        // null = modulnya belum dibuat, ditampilkan sebagai "–".
        $stats = [
            ['label' => 'Mahasiswa Aktif', 'value' => null, 'icon' => 'users', 'tone' => 'red'],
            ['label' => 'BPH Aktif', 'value' => null, 'icon' => 'user', 'tone' => 'blue'],
            ['label' => 'Berita', 'value' => null, 'icon' => 'newspaper', 'tone' => 'green'],
            ['label' => 'Materi', 'value' => null, 'icon' => 'document', 'tone' => 'purple'],
            ['label' => 'Kegiatan', 'value' => null, 'icon' => 'calendar', 'tone' => 'yellow'],
        ];

        return view('pages.admin.dashboard', ['stats' => $stats]);
    }
}
