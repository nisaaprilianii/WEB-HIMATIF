<?php

namespace App\Support;

use App\Enums\Jabatan;
use App\Models\Kepanitiaan;
use App\Models\Pengurus;
use App\Models\ProgramKerja;
use Illuminate\Support\Str;

class DokumenKepanitiaan
{
    /**
     * Ketua & Wakil Ketua aktif di periode proker (Ketua lebih dulu).
     *
     * @return list<string>
     */
    public static function penanggungJawab(ProgramKerja $pk): array
    {
        return Pengurus::query()
            ->where('periode_id', $pk->periode_id)
            ->where('is_aktif', true)
            ->whereIn('jabatan', [Jabatan::Ketua->value, Jabatan::WakilKetua->value])
            ->urut()
            ->with('mahasiswa:id,nama')
            ->get()
            ->map(fn(Pengurus $p) => $p->mahasiswa->nama)
            ->all();
    }

    /**
     * Data siap cetak (pratinjau, PDF, Word).
     * baris = [{label, isi: [teks...], nomor: bool}], jobdesk = [{nama, poin: [...]}].
     *
     * @return array<string, mixed>
     */
    public static function data(ProgramKerja $pk, Kepanitiaan $kp): array
    {
        $ketua = $pk->ketuaPelaksana?->mahasiswa?->nama;
        $baris = [];
        $jobdesk = [];
        $catatan = [];
        $posisi = []; // nama (huruf kecil) => [nama asli, [posisi...]]

        $catat = function (string $nama, string $tempat) use (&$posisi) {
            $kunci = mb_strtolower($nama);
            $posisi[$kunci] ??= [$nama, []];
            $posisi[$kunci][1][] = $tempat;
        };

        $tambah = function (string $label, array $isi) use (&$baris) {
            if ($isi !== []) {
                $baris[] = ['label' => $label, 'isi' => $isi, 'nomor' => count($isi) > 1];
            }
        };

        $tambah('Pelindung', Kepanitiaan::daftarNama($kp->pelindung));
        $tambah('Pembina', Kepanitiaan::daftarNama($kp->pembina));
        $tambah('Penanggung Jawab', self::penanggungJawab($pk));
        $tambah('Pengawas', Kepanitiaan::daftarNama($kp->pengawas));
        $tambah('Ketua Pelaksana', $ketua ? [$ketua] : []);
        $tambah('Sekretaris Acara', $kp->sekretaris_nama ? [$kp->sekretaris_nama] : []);
        $tambah('Bendahara Acara', $kp->bendahara_nama ? [$kp->bendahara_nama] : []);

        if ($ketua) {
            $catat($ketua, 'Ketua Pelaksana');
        } else {
            $catatan[] = 'Ketua pelaksana belum ditentukan di data program kerja.';
        }
        if ($kp->sekretaris_nama) {
            $catat($kp->sekretaris_nama, 'Sekretaris Acara');
        } else {
            $catatan[] = 'Sekretaris acara belum diisi.';
        }
        if ($kp->bendahara_nama) {
            $catat($kp->bendahara_nama, 'Bendahara Acara');
        } else {
            $catatan[] = 'Bendahara acara belum diisi.';
        }
        if (blank($kp->pelindung) && blank($kp->pembina)) {
            $catatan[] = 'Pelindung dan pembina belum diisi.';
        }

        foreach ($kp->divisis as $divisi) {
            $label = Str::startsWith(Str::lower($divisi->nama), 'divisi ') ? $divisi->nama : 'Divisi ' . $divisi->nama;
            $anggota = $divisi->anggotas->sortBy(fn($a) => $a->isKoordinator() ? 0 : 1)->values();

            if ($anggota->isEmpty()) {
                $baris[] = ['label' => $label, 'isi' => ['-'], 'nomor' => false];
                $catatan[] = "{$label} belum punya anggota.";
            } else {
                $baris[] = [
                    'label' => $label,
                    'isi' => $anggota->map(fn($a) => $a->nama . ($a->isKoordinator() ? ' (Koordinator Divisi)' : ''))->all(),
                    'nomor' => true,
                ];

                if (! $anggota->contains(fn($a) => $a->isKoordinator())) {
                    $catatan[] = "{$label} belum punya Koordinator Divisi.";
                }
            }

            foreach ($anggota as $a) {
                $catat($a->nama, $label);
            }

            if ($poin = Kepanitiaan::poinJobdesk($divisi->jobdesk)) {
                $jobdesk[] = ['nama' => $label, 'poin' => $poin];
            }
        }

        foreach ($posisi as [$nama, $tempat]) {
            if (count($tempat) > 1) {
                $catatan[] = "{$nama} tercatat di beberapa posisi: " . implode(', ', $tempat) . '.';
            }
        }

        return [
            'judul' => $kp->judul,
            'proker' => $pk->nama,
            'baris' => $baris,
            'jobdesk' => $jobdesk,
            'total' => count($posisi),
            'catatan' => $catatan,
        ];
    }
}