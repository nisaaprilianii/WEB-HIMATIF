<?php

namespace Database\Seeders;

use App\Enums\StatusAspirasi;
use App\Models\Aspirasi;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Aspirasi contoh agar halaman admin tidak kosong saat dicoba.
 * Jalankan: php artisan db:seed --class=AspirasiSeeder
 */
class AspirasiSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', config('himatif.admin.email'))->first();

        $data = [
            ['Akademik', 'Jadwal praktikum bentrok dengan kuliah umum', "Jadwal praktikum Pemrograman Web kelas RP 24A bentrok dengan kuliah umum setiap Kamis.\nMohon dibantu sampaikan ke prodi.", StatusAspirasi::Baru, null, '-2 hours'],
            ['Fasilitas Kampus', 'Wi-Fi lab lantai 3 sering putus', 'Koneksi Wi-Fi di lab lantai 3 sering putus saat praktikum sehingga pengumpulan tugas online terganggu.', StatusAspirasi::Baru, null, '-1 day'],
            ['Kegiatan Kemahasiswaan', 'Usulan workshop Git untuk angkatan baru', 'Banyak mahasiswa baru yang belum paham Git. Bagaimana kalau HIMATIF mengadakan workshop singkat?', StatusAspirasi::Diproses, 'Terima kasih! Usulan ini sedang dibahas Departemen Pendidikan untuk dijadwalkan bulan depan.', '-4 days'],
            ['Tata Kelola Organisasi', 'Laporan keuangan kegiatan dibuka ke anggota', 'Mohon laporan penggunaan dana kegiatan dibagikan ke anggota agar lebih transparan.', StatusAspirasi::Selesai, 'Laporan keuangan HIMTEC 2026 sudah dibagikan di grup angkatan dan papan pengumuman sekretariat.', '-9 days'],
            ['Lainnya', 'Jual merchandise HIMATIF', 'Apakah HIMATIF akan menjual kaos atau hoodie angkatan?', StatusAspirasi::Ditolak, 'Untuk periode ini belum ada rencana produksi merchandise karena anggaran difokuskan ke program kerja. Usulan akan dicatat untuk periode berikutnya.', '-14 days'],
        ];

        foreach ($data as $i => [$jenis, $judul, $isi, $status, $tanggapan, $kapan]) {
            if (Aspirasi::where('judul', $judul)->exists()) {
                continue; // aman dijalankan berulang
            }

            $aspirasi = new Aspirasi([
                'nama' => 'Mahasiswa Contoh ' . ($i + 1),
                'nim' => '24030000' . ($i + 1),
                'kelas' => 'TIF RP 24A',
                'jenis' => $jenis,
                'judul' => $judul,
                'isi' => $isi,
            ]);
            $aspirasi->status = $status;
            $aspirasi->tanggapan = $tanggapan;
            $aspirasi->ditanggapi_oleh = $tanggapan ? $admin?->id : null;
            $aspirasi->ditanggapi_at = $tanggapan ? now()->modify($kapan)->addDay() : null;
            $aspirasi->created_at = now()->modify($kapan);
            $aspirasi->save();
        }
    }
}
