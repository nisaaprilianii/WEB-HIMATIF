<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi Situs HIMATIF
|--------------------------------------------------------------------------
|
| Semua teks/identitas yang dipakai berulang di banyak halaman (navbar,
| footer, meta) dikumpulkan di sini supaya cukup diubah di satu tempat.
|
*/

return [

    'name' => 'HIMATIF',
    'full_name' => 'Himpunan Mahasiswa Teknik Informatika',
    'campus' => 'Universitas Teknologi Bandung',
    'tagline' => 'Kreatif, Inovatif, Mandiri',
    'description' => 'Wadah bagi mahasiswa Teknik Informatika untuk belajar, berkolaborasi, berkarya, dan berkembang bersama menuju dampak yang lebih luas.',
    'address' => 'Kb. Lega, Kec. Bojongloa Kidul, Kota Bandung, Jawa Barat 40235',

    /*
    | Data contoh (dummy) untuk pratinjau slicing. Aktifkan lewat .env
    | (HIMATIF_DEMO=true) atau tambahkan ?demo=1 pada URL.
    */
    'demo' => (bool) env('HIMATIF_DEMO', false),

    /*
    | Akun admin pertama, dibuat oleh `php artisan db:seed --class=AdminSeeder`.
    */
    'admin' => [
        'name' => env('ADMIN_NAME', 'Admin HIMATIF'),
        'email' => env('ADMIN_EMAIL', 'admin@himatif.test'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    /*
    | Jabatan inti untuk placeholder "Top Man" sampai Data BPH (F4) dibuat.
    | Periode & departemen sekarang dikelola di database (F1).
    */
    'jabatan_inti' => ['Ketua Himpunan', 'Wakil Ketua Himpunan', 'Sekretaris Umum', 'Bendahara Umum'],

    'kategori_berita' => ['Kegiatan', 'Pengumuman', 'Akademik', 'HIMATIF'],

    'kategori_proker' => ['Akademik', 'Minat & Bakat', 'Sosial', 'Keorganisasian', 'Lainnya'],

    'jenis_aspirasi' => [
        'Akademik' => 'Akademik & Perkuliahan',
        'Fasilitas Kampus' => 'Sarana & Fasilitas Kampus',
        'Kegiatan Kemahasiswaan' => 'Kegiatan & Program Kerja HIMATIF',
        'Tata Kelola Organisasi' => 'Tata Kelola & Organisasi',
        'Lainnya' => 'Lainnya',
    ],

    /*
    | Menu sidebar dashboard admin (sesuai desain). `route` null = modul belum
    | dibuat; menu tetap tampil tapi nonaktif dengan label "Segera".
    | `can` (opsional) = nama Gate; menu disembunyikan bila user tidak berhak.
    */
    'admin_nav' => [
        ['label' => 'Dashboard', 'icon' => 'home', 'route' => 'admin.dashboard'],
        ['group' => 'Data', 'items' => [
            ['label' => 'Data Mahasiswa', 'icon' => 'user-group', 'route' => 'admin.mahasiswa.index', 'can' => 'kelola-mahasiswa'],
            ['label' => 'Data BPH', 'icon' => 'users', 'route' => 'admin.bph.index', 'can' => 'kelola-bph'],
            ['label' => 'Departemen', 'icon' => 'squares', 'route' => 'admin.departemen.index', 'can' => 'kelola-organisasi'],
            ['label' => 'Pengguna', 'icon' => 'user', 'route' => 'admin.pengguna.index', 'can' => 'kelola-pengguna'],
        ]],
        ['group' => 'Kegiatan', 'items' => [
            ['label' => 'Program Kerja', 'icon' => 'squares', 'route' => 'admin.program-kerja.index', 'can' => 'lihat-program-kerja'],
            ['label' => 'Agenda', 'icon' => 'calendar', 'route' => null],
            ['label' => 'Rapat', 'icon' => 'clock', 'route' => 'admin.rapat.index', 'can' => 'lihat-rapat'],
            ['label' => 'Berita Acara', 'icon' => 'document', 'route' => 'admin.berita-acara.index', 'can' => 'lihat-rapat'],
            ['label' => 'Absensi', 'icon' => 'clipboard', 'route' => 'admin.absen.index', 'can' => 'lihat-rapat'],
            ['label' => 'Verifikasi Izin', 'icon' => 'check-circle', 'route' => 'admin.izin.index', 'can' => 'verifikasi-izin'],
            ['label' => 'Rekap Kehadiran', 'icon' => 'users', 'route' => 'admin.rekap-kehadiran.index', 'can' => 'lihat-rekap-kehadiran'],
        ]],
        ['group' => 'Konten', 'items' => [
            ['label' => 'Berita', 'icon' => 'newspaper', 'route' => 'admin.berita.index', 'can' => 'kelola-berita'],
            ['label' => 'Materi', 'icon' => 'document', 'route' => 'admin.materi.index', 'can' => 'kelola-materi'],
            ['label' => 'Sejarah', 'icon' => 'book-open', 'route' => 'admin.periode.index', 'can' => 'kelola-organisasi'],
            ['label' => 'Aspirasi', 'icon' => 'chat', 'route' => 'admin.aspirasi.index', 'can' => 'kelola-aspirasi'],
        ]],
    ],

    'rapat' => [
        'jeda_menit' => 30,
        'segera_hari' => 1, // status "Segera" dimulai H-1
    ],

    'absensi' => [
        'qr_detik' => 30,                  // QR berganti tiap N detik
        'qr_toleransi_slot' => 2,          // token lama yang masih diterima (30 dtk x 2 = valid ±60-90 dtk)
        'buka_sebelum_menit' => 15,        // absen dibuka N menit sebelum rapat mulai
        'toleransi_terlambat_menit' => 15, // lewat N menit dari jam mulai = Terlambat
        'batas_alpa' => 3,                 // pengurus dengan Alpa >= N disorot di rekap
    ],

    /*
    |--------------------------------------------------------------------------
    | Izin / Sakit
    |--------------------------------------------------------------------------
    | verifikator_divisi : nama divisi yang memverifikasi izin (persis seperti di Data Organisasi).
    | verifikator_jabatan: null = seluruh anggota divisi; ['kepala_divisi'] = hanya Kadiv.
    | susulan_jam        : izin masih bisa diajukan N jam setelah rapat selesai.
    */
    'izin' => [
        'verifikator_divisi' => 'Divisi PPO',
        'verifikator_jabatan' => null,
        'susulan_jam' => 24,
    ],

    /*
    |--------------------------------------------------------------------------
    | Kop surat dokumen resmi (berita acara)
    |--------------------------------------------------------------------------
    | Logo diletakkan di public/images/kop/. Baris "PERIODE ..." diambil otomatis
    | dari periode rapat, jadi tidak perlu diisi di sini.
    */
    'kop' => [
        'organisasi' => 'HIMPUNAN MAHASISWA TEKNIK INFORMATIKA',
        'universitas' => 'UNIVERSITAS TEKNOLOGI BANDUNG',
        'alamat' => 'Jl. Soekarno-Hatta No. 378 Bandung 40325 Telp. (081) 222255777',
        'kontak' => 'Fax. (022) 5224000 website: https://utb.univ.ac.id',
        'logo_kiri' => 'images/kop/logo-utb.png',
        'logo_kanan' => 'images/kop/logo-himatif.png',
    ],

    'socials' => [
        ['name' => 'Instagram', 'icon' => 'instagram', 'url' => env('HIMATIF_INSTAGRAM_URL', 'https://instagram.com')],
        ['name' => 'YouTube', 'icon' => 'youtube', 'url' => env('HIMATIF_YOUTUBE_URL', 'https://youtube.com')],
    ],

    /*
    | Menu navigasi utama. `active` adalah pola nama route (Route::is)
    | yang menandai menu sedang aktif.
    */
    'nav' => [
        ['label' => 'Beranda', 'route' => 'home', 'active' => 'home'],
        ['label' => 'Berita', 'route' => 'berita.index', 'active' => 'berita.*'],
        [
            'label' => 'Tentang Kami',
            'active' => 'sejarah.*',
            'children' => [
                ['label' => 'Sejarah & Periode', 'route' => 'sejarah.index', 'anchor' => 'perjalanan'],
                ['label' => 'Visi & Misi', 'route' => 'sejarah.index', 'anchor' => 'visi-misi'],
                ['label' => 'Struktur Organisasi', 'route' => 'sejarah.index', 'anchor' => 'struktur'],
                ['label' => 'Program Kerja', 'route' => 'sejarah.index', 'anchor' => 'program-kerja'],
            ],
        ],
        ['label' => 'Materi', 'route' => 'materi.index', 'active' => 'materi.*'],
        ['label' => 'Aspirasi', 'route' => 'aspirasi.index', 'active' => 'aspirasi.*'],
    ],

];
