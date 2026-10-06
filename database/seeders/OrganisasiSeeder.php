<?php

namespace Database\Seeders;

use App\Models\Departemen;
use App\Models\Periode;
use Illuminate\Database\Seeder;

class OrganisasiSeeder extends Seeder
{
    /**
     * Data awal organisasi: 4 departemen + periode berjalan.
     * Aman dijalankan ulang (tidak menduplikasi).
     */
    public function run(): void
    {
        $departemens = [
            ['kode' => 'POSDM', 'nama' => 'Pengembangan Organisasi dan Sumber Daya Mahasiswa', 'urutan' => 1, 'divisi' => ['Divisi Kaderisasi', 'Divisi PPO']],
            ['kode' => 'KOMINFO', 'nama' => 'Komunikasi dan Informasi', 'urutan' => 2, 'divisi' => ['Divisi Media Kreatif', 'Divisi HUMAS']],
            ['kode' => 'PI', 'nama' => 'Penalaran Intelektual', 'urutan' => 3, 'divisi' => []],
            ['kode' => 'KWU', 'nama' => 'Kewirausahaan', 'urutan' => 4, 'divisi' => []],
        ];

        foreach ($departemens as $data) {
            $departemen = Departemen::firstOrCreate(
                ['kode' => $data['kode']],
                ['nama' => $data['nama'], 'urutan' => $data['urutan']],
            );

            foreach ($data['divisi'] as $i => $nama) {
                $departemen->divisis()->firstOrCreate(['nama' => $nama], ['urutan' => $i + 1]);
            }
        }

        if (Periode::doesntExist()) {
            Periode::create([
                'nama' => '2025 - 2026',
                'tanggal_mulai' => '2025-09-01',
                'tanggal_selesai' => '2026-08-31',
            ])->jadikanAktif();
        }
    }
}
