<?php

namespace App\Support;

use Dompdf\Dompdf;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Shared\Converter;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\Style\Tab;

class EksporKepanitiaan
{
    /**
     * @param  array<string, mixed>  $d
     */
    public static function pdf(array $d): string
    {
        $html = view('pages.admin.kepanitiaan.pdf', ['d' => $d])->render();

        $dompdf = new Dompdf(['defaultFont' => 'Times', 'isRemoteEnabled' => false]);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->render();

        return $dompdf->output();
    }

    /**
     * Berkas .docx sementara; mengembalikan path-nya (hapus setelah dikirim).
     *
     * @param  array<string, mixed>  $d
     */
    public static function word(array $d): string
    {
        $word = new PhpWord;
        $word->setDefaultFontName('Times New Roman');
        $word->setDefaultFontSize(12);
        $word->setDefaultParagraphStyle(['spaceAfter' => 0, 'lineHeight' => 1.25]);

        $section = $word->addSection([
            'pageSizeW' => Converter::cmToTwip(21),
            'pageSizeH' => Converter::cmToTwip(29.7),
            'marginTop' => Converter::cmToTwip(2.8),
            'marginBottom' => Converter::cmToTwip(2.2),
            'marginLeft' => Converter::cmToTwip(2.8),
            'marginRight' => Converter::cmToTwip(2.4),
        ]);

        $section->addText($d['judul'], ['bold' => true, 'size' => 14], [
            'alignment' => Jc::CENTER,
            'spaceAfter' => Converter::pointToTwip(18),
        ]);

        $poin = [
            'tabs' => [new Tab('left', Converter::cmToTwip(0.8))],
            'indentation' => ['left' => Converter::cmToTwip(0.8), 'hanging' => Converter::cmToTwip(0.8)],
        ];

        $tabel = $section->addTable(['borderSize' => 0, 'cellMargin' => 0]);

        foreach ($d['baris'] as $r) {
            $tabel->addRow(null, ['cantSplit' => true]);
            $tabel->addCell(Converter::cmToTwip(4.4))->addText($r['label'], null, ['spaceAfter' => Converter::pointToTwip(5)]);
            $tabel->addCell(Converter::cmToTwip(0.5))->addText(':', null, ['spaceAfter' => Converter::pointToTwip(5)]);
            $sel = $tabel->addCell(Converter::cmToTwip(9.3));

            $jumlah = count($r['isi']);
            foreach ($r['isi'] as $i => $teks) {
                $akhir = $i === $jumlah - 1 ? ['spaceAfter' => Converter::pointToTwip(5)] : [];
                $r['nomor']
                    ? $sel->addText(($i + 1) . ".\t" . $teks, null, $poin + $akhir)
                    : $sel->addText($teks, null, $akhir);
            }
        }

        $section->addText('Total panitia pelaksana: ' . $d['total'] . ' orang', ['italic' => true, 'size' => 10], [
            'spaceBefore' => Converter::pointToTwip(4),
        ]);

        if ($d['jobdesk'] !== []) {
            $section->addText('Deskripsi Pekerjaan', ['bold' => true], [
                'spaceBefore' => Converter::pointToTwip(16),
                'spaceAfter' => Converter::pointToTwip(4),
                'keepNext' => true,
            ]);

            foreach ($d['jobdesk'] as $divisi) {
                $section->addText($divisi['nama'], ['bold' => true], [
                    'spaceBefore' => Converter::pointToTwip(6),
                    'spaceAfter' => Converter::pointToTwip(2),
                    'keepNext' => true,
                ]);

                foreach ($divisi['poin'] as $n => $tugas) {
                    $section->addText(($n + 1) . ".\t" . $tugas, null, $poin + ['spaceAfter' => Converter::pointToTwip(2)]);
                }
            }
        }

        $path = tempnam(sys_get_temp_dir(), 'kp');
        IOFactory::createWriter($word, 'Word2007')->save($path);

        return $path;
    }
}