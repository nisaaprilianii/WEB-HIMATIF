<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusAspirasi;
use App\Enums\StatusIzin;
use App\Enums\StatusSertifikat;
use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Aspirasi;
use App\Models\Berita;
use App\Models\Mahasiswa;
use App\Models\Materi;
use App\Models\Pengurus;
use App\Models\Periode;
use App\Models\Rapat;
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

        // Rapat: hanya yang boleh dilihat user ini, periode aktif, belum lewat, tidak dibatalkan.
        $rapatMendatang = collect();
        $periode = Periode::aktif();

        if ($periode && $request->user()->can('lihat-rapat')) {
            $rapatAkanDatang = fn() => Rapat::query()
                ->dapatDilihatOleh($request->user())
                ->where('periode_id', $periode->id)
                ->akanDatang();

            $rapatMendatang = $rapatAkanDatang()->with('departemen:id,kode')->limit(5)->get();
            $rapatHariIni = $rapatAkanDatang()->whereDate('tanggal', today())->count();

            if ($rapatHariIni > 0) {
                $perhatian[] = [
                    'icon' => 'clock',
                    'title' => "{$rapatHariIni} rapat hari ini",
                    'text' => 'Cek jam dan tempatnya agar tidak terlewat.',
                    'href' => route('admin.rapat.index', ['waktu' => 'mendatang']),
                ];
            }

            $menungguBa = Rapat::query()->menungguBeritaAcaraDari($request->user())->count();

            if ($menungguBa > 0) {
                $perhatian[] = [
                    'icon' => 'document',
                    'title' => "{$menungguBa} rapat belum punya berita acara",
                    'text' => 'Tulis dan kirim berita acara agar seluruh pengurus bisa membacanya.',
                    'href' => route('admin.berita-acara.index'),
                ];
            }

            // Pengingat absensi: rapat yang absennya sedang dibuka dan belum dicatat untuk user ini.
            $pengurus = $request->user()->pengurusAktif();

            if ($pengurus) {
                foreach ($rapatMendatang as $rapat) {
                    if (
                        ! $rapat->absensiTerbuka()
                        || ! $rapat->pesertaPengurus()->whereKey($pengurus->id)->exists()
                        || $rapat->absensis()->where('pengurus_id', $pengurus->id)->tuntas()->exists()
                    ) {
                        continue;
                    }

                    $perhatian[] = [
                        'icon' => 'clipboard',
                        'title' => "Absensi dibuka: {$rapat->judul}",
                        'text' => 'Scan QR di layar sekretaris dengan kamera HP untuk mencatat kehadiran Anda.',
                        'href' => route('admin.absen.index'),
                    ];
                }
            }

            if ($request->user()->can('verifikasi-izin')) {
                $menungguIzin = Absensi::query()
                    ->where('izin_status', StatusIzin::Menunggu->value)
                    ->whereHas('rapat', fn($r) => $r->where('periode_id', $periode->id))
                    ->whereHas('pengurus.mahasiswa', fn($m) => $m->where('user_id', '!=', $request->user()->id)) // yang bukan pengajuannya sendiri
                    ->count();

                if ($menungguIzin > 0) {
                    $perhatian[] = [
                        'icon' => 'document',
                        'title' => "{$menungguIzin} pengajuan izin menunggu verifikasi",
                        'text' => 'Periksa alasan dan bukti, lalu setujui atau tolak.',
                        'href' => route('admin.izin.index'),
                    ];
                }
            }
        }

        return view('pages.admin.dashboard', [
            'stats' => $stats,
            'perhatian' => $perhatian,
            'rapatMendatang' => $rapatMendatang,
        ]);
    }
}
