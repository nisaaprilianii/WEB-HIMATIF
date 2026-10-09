<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusAspirasi;
use App\Enums\StatusSertifikat;
use App\Http\Controllers\Controller;
use App\Models\Aspirasi;
use App\Models\Berita;
use App\Models\Mahasiswa;
use App\Models\Materi;
use App\Models\Pengurus;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        // Angka diisi bertahap per fitur (lihat docs/DATABASE.md → F11).
        // null = modulnya belum dibuat, ditampilkan sebagai "–".
        $stats = [
            ['label' => 'Anggota Aktif', 'value' => Mahasiswa::where('sertifikat_status', StatusSertifikat::Disetujui)->count(), 'icon' => 'users', 'tone' => 'red'],
            ['label' => 'BPH Aktif', 'value' => Pengurus::aktifSekarang()->count(), 'icon' => 'user', 'tone' => 'blue'],
            ['label' => 'Berita', 'value' => Berita::tayang()->count(), 'icon' => 'newspaper', 'tone' => 'green'],
            ['label' => 'Materi', 'value' => Materi::terbit()->count(), 'icon' => 'document', 'tone' => 'purple'],
            ['label' => 'Kegiatan', 'value' => null, 'icon' => 'calendar', 'tone' => 'yellow'],
        ];

        // Daftar "Perlu Perhatian". Modul lain (aspirasi, materi draft, absensi) menambah item di sini.
        $perhatian = [];

        if ($request->user()->can('kelola-mahasiswa')) {
            $menunggu = Mahasiswa::where('sertifikat_status', StatusSertifikat::Menunggu)->count();

            if ($menunggu > 0) {
                $perhatian[] = [
                    'icon' => 'document',
                    'title' => "{$menunggu} sertifikat PEKMAT menunggu verifikasi",
                    'text' => 'Setujui agar keterangan mahasiswa menjadi Anggota Aktif.',
                    'href' => route('admin.mahasiswa.index', ['keterangan' => 'menunggu']),
                ];
            }
        }

        if ($request->user()->can('kelola-aspirasi')) {
            $baru = Aspirasi::where('status', StatusAspirasi::Baru)->count();

            if ($baru > 0) {
                $perhatian[] = [
                    'icon' => 'chat',
                    'title' => "{$baru} aspirasi baru belum ditanggapi",
                    'text' => 'Ubah status atau beri tanggapan agar pengirim tahu aspirasinya diproses.',
                    'href' => route('admin.aspirasi.index', ['status' => 'baru']),
                ];
            }
        }

        return view('pages.admin.dashboard', ['stats' => $stats, 'perhatian' => $perhatian]);
    }
}
