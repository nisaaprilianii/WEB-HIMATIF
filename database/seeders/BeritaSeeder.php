<?php

namespace Database\Seeders;

use App\Enums\StatusBerita;
use App\Models\Berita;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Berita contoh (pengganti data dummy slicing).
 * Jalankan: php artisan db:seed --class=BeritaSeeder
 */
class BeritaSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['HIMTEC 2026: Hackathon Vol.2', 'Kegiatan', 'news-himtec.webp', '-1 day', 'Saatnya berinovasi dan membangun solusi digital melalui Hackathon Vol. 2 dengan tema BuildApp With AI.'],
            ['IT HOLIC: Smart Innovation, Global Impact', 'Kegiatan', 'news-itholic.webp', '-3 days', 'Wadah untuk memperluas wawasan teknologi, berbagi inspirasi, dan menghadirkan inovasi dengan dampak yang lebih luas.'],
            ['Pembukaan Pendaftaran Peserta HIMTEC 2026', 'Pengumuman', 'event-himtec.webp', '-5 days', 'Pendaftaran peserta HIMTEC 2026 resmi dibuka! Jangan lewatkan kesempatan untuk mendapatkan pengalaman yang luar biasa.'],
            ['Pembagian Modul Praktikum Semester Ganjil 2026/2027', 'Akademik', 'event-shareit.webp', '-8 days', 'Modul praktikum untuk beberapa mata kuliah telah tersedia dan dapat diakses melalui menu Materi.'],
            ['Dokumentasi Kegiatan PEKMAT 2026', 'HIMATIF', 'news-pekmat.webp', '-10 days', 'Berikut merupakan dokumentasi dari rangkaian kegiatan PEKMAT 2026 yang telah sukses dilaksanakan.'],
            ['Open Rekrutmen BPH HIMATIF Periode 2026 - 2027', 'HIMATIF', 'event-itholic.webp', '-12 days', 'HIMATIF membuka kesempatan bagi mahasiswa Teknik Informatika untuk bergabung menjadi bagian dari keluarga besar HIMATIF.'],
        ];

        foreach ($data as [$judul, $kategori, $gambar, $kapan, $ringkasan]) {
            if (Berita::where('judul', $judul)->exists()) {
                continue; // aman dijalankan berulang
            }

            // Salin gambar contoh dari public/images/content ke disk public (seperti hasil unggahan).
            $path = "berita/contoh-{$gambar}";
            Storage::disk('public')->put($path, file_get_contents(public_path("images/content/{$gambar}")));

            $berita = new Berita([
                'judul' => $judul,
                'kategori' => $kategori,
                'ringkasan' => $ringkasan,
                'konten' => "<div>{$ringkasan}</div><div><br></div><div>Informasi lengkap dapat dilihat melalui media sosial resmi HIMATIF. "
                    . 'Untuk pertanyaan, hubungi pengurus melalui halaman <a href="/aspirasi">Aspirasi</a>.</div>',
                'status' => StatusBerita::Terbit,
                'diterbitkan_at' => now()->modify($kapan)->setTime(9, 0),
            ]);
            $berita->thumbnail = $path;
            // Slug diisi manual: DatabaseSeeder memakai WithoutModelEvents, jadi event `creating`
            // di model (yang biasanya membuat slug) TIDAK jalan saat `php artisan db:seed`.
            $berita->slug = Berita::slugUnik($judul);
            $berita->save();
        }
    }
}
