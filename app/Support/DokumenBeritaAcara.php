<?php

namespace App\Support;

use App\Enums\StatusKehadiran;
use App\Models\BeritaAcara;
use App\Models\Rapat;
use DOMDocument;
use DOMElement;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Menyusun data dokumen berita acara dari rapat + absensi + isi yang diinput sekretaris.
 * Satu sumber data untuk pratinjau layar, PDF, dan Word.
 */
class DokumenBeritaAcara
{
    /**
     * @param  'web'|'pdf'|'word'  $mode  web: URL (layar); pdf: data URI; word: path berkas
     * @return array<string, mixed>
     */
    public static function data(Rapat $rapat, BeritaAcara $ba, string $mode = 'web'): array
    {
        $rapat->loadMissing('periode:id,nama');
        $kop = (array) config('himatif.kop');

        $periode = mb_strtoupper(str_replace('/', '-', (string) $rapat->periode?->nama));
        $nomor = $rapat->nomorUrut();

        return [
            'kop' => [
                'organisasi' => $kop['organisasi'] ?? '',
                'universitas' => $kop['universitas'] ?? '',
                'periode' => str_starts_with($periode, 'PERIODE') ? $periode : trim('PERIODE ' . $periode),
                'alamat' => $kop['alamat'] ?? '',
                'kontak' => $kop['kontak'] ?? '',
                'logo_kiri' => self::logo($kop['logo_kiri'] ?? null, $mode),
                'logo_kanan' => self::logo($kop['logo_kanan'] ?? null, $mode),
            ],
            'judul' => 'BERITA ACARA RAPAT',
            'subjudul' => $nomor
                ? 'KE – ' . $nomor . ' ' . mb_strtoupper($rapat->nama_kegiatan)
                : mb_strtoupper($rapat->judul),
            'nama_kegiatan' => $rapat->nama_kegiatan ?: $rapat->judul,
            'perihal' => $rapat->deskripsi,
            'tempat' => $rapat->tempatLabel(),
            'tanggal' => $rapat->tanggal->locale('id')->translatedFormat('d F Y'),
            'waktu' => 'pukul ' . self::jam($rapat->jam_mulai) . ' s.d. ' . self::jam($rapat->jam_selesai) . ' WIB',
            'peserta' => $ba->peserta ?? self::pesertaHadir($rapat),
            'hasil' => HtmlBersih::bersihkan($ba->hasil_kegiatan),
            'dokumentasi' => self::dokumentasi($rapat, $ba, $mode),
        ];
    }

    /**
     * Nama pengurus yang tercatat Hadir atau Terlambat, urut abjad.
     *
     * @return list<string>
     */
    public static function pesertaHadir(Rapat $rapat): array
    {
        return $rapat->absensis()
            ->whereIn('status', [StatusKehadiran::Hadir->value, StatusKehadiran::Terlambat->value])
            ->with('pengurus.mahasiswa:id,nama')
            ->get()
            ->map(fn($absensi) => $absensi->pengurus?->mahasiswa?->nama)
            ->filter()
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();
    }

    /**
     * Mengubah HTML editor menjadi XHTML yang bisa dibaca PhpWord (div menjadi p, tag ditutup rapi).
     */
    public static function htmlUntukWord(?string $html): string
    {
        if (blank($html)) {
            return '';
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        @$dom->loadHTML('<?xml encoding="UTF-8"><div id="__root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

        $root = $dom->getElementById('__root');

        if (! $root) {
            return '';
        }

        $blok = ['div', 'p', 'ul', 'ol', 'h1', 'h2', 'h3', 'blockquote', 'pre'];

        foreach (iterator_to_array($dom->getElementsByTagName('div')) as $div) {
            if ($div === $root) {
                continue;
            }

            $punyaBlok = false;

            foreach ($div->childNodes as $anak) {
                if ($anak instanceof DOMElement && in_array(strtolower($anak->tagName), $blok, true)) {
                    $punyaBlok = true;
                    break;
                }
            }

            if ($punyaBlok) {
                continue;
            }

            $p = $dom->createElement('p');

            while ($div->firstChild) {
                $p->appendChild($div->firstChild);
            }

            $div->parentNode->replaceChild($p, $div);
        }

        $hasil = '';

        foreach ($root->childNodes as $anak) {
            $hasil .= $dom->saveXML($anak);
        }

        return $hasil;
    }

    private static function jam(mixed $nilai): string
    {
        return str_replace(':', '.', substr((string) $nilai, 0, 5));
    }

    private static function logo(?string $relatif, string $mode): ?string
    {
        if (! $relatif) {
            return null;
        }

        $path = public_path($relatif);

        if (! is_file($path)) {
            return null;
        }

        return match ($mode) {
            'pdf' => 'data:' . File::mimeType($path) . ';base64,' . base64_encode((string) file_get_contents($path)),
            'word' => $path,
            default => asset($relatif),
        };
    }

    /**
     * @return list<array{src: string, keterangan: ?string, lebar_cm: float, tinggi_cm: float}>
     */
    private static function dokumentasi(Rapat $rapat, BeritaAcara $ba, string $mode): array
    {
        if (! $ba->exists) {
            return [];
        }

        $disk = Storage::disk('local');
        $hasil = [];

        foreach ($ba->dokumentasis as $dok) {
            if (! $disk->exists($dok->path)) {
                continue;
            }

            $berkas = $disk->path($dok->path);
            [$lebar, $tinggi] = @getimagesize($berkas) ?: [4, 3];

            // Muat dalam kotak 13 x 11 cm tanpa mengubah rasio.
            $w = min(13.0, 11.0 * $lebar / $tinggi);
            $h = $w * $tinggi / $lebar;

            $hasil[] = [
                'src' => match ($mode) {
                    'pdf' => 'data:' . File::mimeType($berkas) . ';base64,' . base64_encode((string) file_get_contents($berkas)),
                    'word' => $berkas,
                    default => route('admin.berita-acara.gambar', [$rapat, $dok]),
                },
                'keterangan' => $dok->keterangan,
                'lebar_cm' => round($w, 2),
                'tinggi_cm' => round($h, 2),
            ];
        }

        return $hasil;
    }
}