<?php

namespace Database\Seeders;

use App\Enums\StatusBerita;
use App\Models\MataKuliah;
use App\Models\Materi;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Mata kuliah & materi contoh (pengganti data dummy slicing).
 * Jalankan: php artisan db:seed --class=MateriSeeder
 */
class MateriSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            // [mata kuliah, semester, judul, dosen, deskripsi]
            ['Pengantar Teknologi Informasi', 1, 'Pengenalan Sistem Informasi', 'Bapak Andi', 'Pengenalan dasar teknologi informasi, konsep sistem, dan perkembangan ICT.'],
            ['Algoritma dan Pemrograman', 1, 'Flowchart & Pseudocode', 'Ibu Rina', 'Konsep algoritma, flowchart, pseudocode, dan dasar pemrograman terstruktur.'],
            ['Matematika Diskrit', 2, 'Logika Proposisi', 'Bapak Dedi', 'Logika proposisi, himpunan, relasi, fungsi, dan teori graf dasar.'],
            ['Struktur Data', 3, 'Linked List, Stack, Queue', 'Ibu Sari', 'Array, linked list, stack, queue, tree, dan graph beserta implementasinya.'],
            ['Jaringan Komputer', 3, 'Model OSI dan TCP/IP', 'Bapak Yusuf', 'Model OSI dan TCP/IP, pengalamatan IP, routing, dan perangkat jaringan.'],
            ['Pemrograman Web', 4, 'HTML, CSS, dan JavaScript Dasar', 'Bapak Fajar', 'HTML, CSS, JavaScript, dan dasar pengembangan aplikasi web dengan framework.'],
        ];

        foreach ($data as [$mk, $semester, $judul, $dosen, $deskripsi]) {
            $mataKuliah = MataKuliah::firstOrCreate(['nama' => $mk], ['semester' => $semester]);

            if ($mataKuliah->materis()->where('judul', $judul)->exists()) {
                continue; // aman dijalankan berulang
            }

            $path = 'materi/contoh-' . str($judul)->slug() . '.pdf';
            Storage::disk('local')->put($path, $this->pdf("{$mk} - {$judul}"));

            $materi = new Materi([
                'mata_kuliah_id' => $mataKuliah->id,
                'judul' => $judul,
                'deskripsi' => $deskripsi,
                'tahun_ajaran' => Materi::pilihanTahunAjaran()[0],
                'dosen' => $dosen,
                'status' => StatusBerita::Terbit,
            ]);
            $materi->forceFill([
                'file_path' => $path,
                'file_nama' => basename($path),
                'file_tipe' => 'pdf',
                'file_ukuran' => Storage::disk('local')->size($path),
                // Diisi manual: DatabaseSeeder memakai WithoutModelEvents (event `saving` tidak jalan).
                'diterbitkan_at' => now(),
            ])->save();
        }
    }

    /**
     * PDF satu halaman berisi satu baris teks (cukup untuk dicoba dibuka/diunduh).
     */
    private function pdf(string $teks): string
    {
        $teks = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $teks);
        $isi = "BT /F1 18 Tf 72 720 Td ({$teks}) Tj ET";
        $objek = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length ' . strlen($isi) . " >>\nstream\n{$isi}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $posisi = [];
        foreach ($objek as $i => $o) {
            $posisi[] = strlen($pdf);
            $pdf .= ($i + 1) . " 0 obj\n{$o}\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= 'xref' . "\n0 " . (count($objek) + 1) . "\n0000000000 65535 f \n";
        foreach ($posisi as $p) {
            $pdf .= sprintf("%010d 00000 n \n", $p);
        }

        return $pdf . 'trailer << /Size ' . (count($objek) + 1) . " /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
    }
}
