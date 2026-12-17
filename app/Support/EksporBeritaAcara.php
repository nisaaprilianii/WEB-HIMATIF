<?php

namespace App\Support;

use Dompdf\Dompdf;
use PhpOffice\PhpWord\Element\AbstractContainer;
use PhpOffice\PhpWord\Element\Section;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Shared\Converter;
use PhpOffice\PhpWord\Shared\Html;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\Style\Tab;

class EksporBeritaAcara
{
    /**
     * PDF dari tampilan yang sama dengan pratinjau. Mengembalikan isi berkas (binary).
     *
     * @param  array<string, mixed>  $d  data mode 'pdf'
     */
    public static function pdf(array $d): string
    {
        @ini_set('memory_limit', '256M'); // foto dokumentasi disisipkan sebagai data URI

        $html = view('pages.admin.berita-acara.pdf', ['d' => $d])->render();

        $dompdf = new Dompdf(['defaultFont' => 'Times', 'isRemoteEnabled' => false]);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->render();

        return $dompdf->output();
    }

    /**
     * Berkas .docx sementara. Mengembalikan path-nya (hapus setelah dikirim).
     *
     * @param  array<string, mixed>  $d  data mode 'word'
     */
    public static function word(array $d): string
    {
        @ini_set('memory_limit', '256M');

        $word = new PhpWord;
        $word->setDefaultFontName('Times New Roman');
        $word->setDefaultFontSize(12);
        $word->setDefaultParagraphStyle(['spaceAfter' => 0, 'lineHeight' => 1.25]);
        $word->addTitleStyle(
            1,
            ['bold' => true, 'size' => 12],
            ['spaceBefore' => Converter::pointToTwip(8), 'spaceAfter' => Converter::pointToTwip(3)],
        );

        $section = $word->addSection([
            'pageSizeW' => Converter::cmToTwip(21),
            'pageSizeH' => Converter::cmToTwip(29.7),
            'marginTop' => Converter::cmToTwip(2.5),
            'marginBottom' => Converter::cmToTwip(2.2),
            'marginLeft' => Converter::cmToTwip(2.4),
            'marginRight' => Converter::cmToTwip(2.4),
            'headerHeight' => Converter::cmToTwip(0.8),
        ]);

        self::kopWord($section, $d['kop']);

        $tengah = ['alignment' => Jc::CENTER, 'spaceAfter' => 0];
        $section->addText($d['judul'], ['bold' => true], $tengah);
        $section->addText($d['subjudul'], ['bold' => true], $tengah);

        $indent = Converter::cmToTwip(1.2);
        $isi = ['indentation' => ['left' => $indent]];
        $bagian = function (string $no, string $judul) use ($section, $indent) {
            $section->addText(
                "{$no}\t{$judul}",
                ['bold' => true],
                ['tabs' => [new Tab('left', $indent)], 'spaceBefore' => Converter::pointToTwip(9), 'keepNext' => true],
            );
        };

        $bagian('I.', 'Nama Kegiatan');
        $section->addText('Kegiatan ini merupakan ' . $d['nama_kegiatan'], null, $isi);

        $bagian('II.', 'Perihal Kegiatan');
        $section->addText($d['perihal'] ?: '-', null, $isi);

        $bagian('III.', 'Tempat dan Tanggal');
        $kv = $isi + ['tabs' => [new Tab('left', Converter::cmToTwip(3.4))]];
        $section->addText("Tempat\t: " . $d['tempat'], null, $kv);
        $section->addText("Tanggal\t: " . $d['tanggal'], null, $kv);

        $bagian('IV.', 'Waktu');
        $section->addText('Dilaksanakan pada ' . $d['waktu'], null, $isi);

        $bagian('V.', 'Peserta Kegiatan');
        self::pesertaWord($section, $d['peserta'], $isi);

        $bagian('VI.', 'Hasil Kegiatan');
        self::hasilWord($section, $d['hasil']);

        $bagian('VII.', 'Dokumentasi');

        if ($d['dokumentasi'] === []) {
            $section->addText('-', null, $isi);
        }

        foreach ($d['dokumentasi'] as $foto) {
            $section->addImage($foto['src'], [
                'width' => Converter::cmToPoint($foto['lebar_cm']),
                'height' => Converter::cmToPoint($foto['tinggi_cm']),
                'alignment' => Jc::CENTER,
            ]);

            if ($foto['keterangan']) {
                $section->addText($foto['keterangan'], ['italic' => true, 'size' => 10], ['alignment' => Jc::CENTER, 'spaceAfter' => 120]);
            }
        }

        $path = tempnam(sys_get_temp_dir(), 'ba');
        IOFactory::createWriter($word, 'Word2007')->save($path);

        return $path;
    }

    /**
     * @param  array<string, mixed>  $kop
     */
    private static function kopWord(Section $section, array $kop): void
    {
        $header = $section->addHeader();
        $tabel = $header->addTable(['borderSize' => 0, 'cellMargin' => 0]);
        $tabel->addRow();

        $kiri = $tabel->addCell(Converter::cmToTwip(2.8), ['valign' => 'center']);
        $teks = $tabel->addCell(Converter::cmToTwip(10.6), ['valign' => 'center']);
        $kanan = $tabel->addCell(Converter::cmToTwip(2.8), ['valign' => 'center']);

        self::logoWord($kiri, $kop['logo_kiri']);
        self::logoWord($kanan, $kop['logo_kanan']);

        $tengah = ['alignment' => Jc::CENTER, 'spaceAfter' => 0, 'lineHeight' => 1.0];

        foreach (['organisasi', 'universitas', 'periode'] as $kunci) {
            $teks->addText($kop[$kunci], ['bold' => true, 'size' => 12], $tengah);
        }
        foreach (['alamat', 'kontak'] as $kunci) {
            $teks->addText($kop[$kunci], ['size' => 10], $tengah);
        }

        $header->addText('', ['size' => 2], ['borderBottomSize' => 18, 'borderBottomColor' => '000000', 'spaceBefore' => 0, 'spaceAfter' => 0]);
    }

    private static function logoWord(AbstractContainer $cell, ?string $path): void
    {
        if (! $path || ! is_file($path)) {
            return;
        }

        [$lebar, $tinggi] = getimagesize($path);
        $h = Converter::cmToPoint(2.0);

        $cell->addImage($path, ['width' => $h * $lebar / $tinggi, 'height' => $h, 'alignment' => Jc::CENTER]);
    }

    /**
     * Dua kolom bernomor berkelanjutan (seperti contoh), dengan kolom pertama sebagai indentasi.
     *
     * @param  list<string>  $peserta
     * @param  array<string, mixed>  $isi
     */
    private static function pesertaWord(Section $section, array $peserta, array $isi): void
    {
        if ($peserta === []) {
            $section->addText('-', null, $isi);

            return;
        }

        $separuh = (int) ceil(count($peserta) / 2);

        $tabel = $section->addTable(['borderSize' => 0, 'cellMargin' => 0]);
        $tabel->addRow();
        $tabel->addCell(Converter::cmToTwip(1.2))->addText('');
        $kiri = $tabel->addCell(Converter::cmToTwip(7.2));
        $kanan = $tabel->addCell(Converter::cmToTwip(7.2));

        foreach ($peserta as $i => $nama) {
            ($i < $separuh ? $kiri : $kanan)->addText(($i + 1) . '. ' . $nama, null, ['spaceAfter' => 0]);
        }

        $kanan->addText('', null, ['spaceAfter' => 0]);
    }

    private static function hasilWord(Section $section, string $htmlBersih): void
    {
        $tabel = $section->addTable(['borderSize' => 0, 'cellMargin' => 0]);
        $tabel->addRow();
        $tabel->addCell(Converter::cmToTwip(1.2))->addText('');
        $sel = $tabel->addCell(Converter::cmToTwip(15));

        $xhtml = DokumenBeritaAcara::htmlUntukWord($htmlBersih);

        if ($xhtml === '') {
            $sel->addText('-');

            return;
        }

        try {
            Html::addHtml($sel, $xhtml, false, false);
        } catch (\Throwable) {
            // Struktur HTML yang tidak didukung PhpWord: tetap tampilkan isinya sebagai teks biasa.
            $sel->addText(trim(html_entity_decode(strip_tags($xhtml))));
        }
    }
}