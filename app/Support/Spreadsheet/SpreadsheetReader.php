<?php

namespace App\Support\Spreadsheet;

use RuntimeException;
use XMLReader;
use ZipArchive;

/**
 * Pembaca .xlsx dan .csv tanpa library tambahan (memakai ekstensi zip & xmlreader bawaan PHP).
 *
 * Hanya membaca SHEET PERTAMA dan nilainya sebagai teks. Cukup untuk impor data
 * tabular sederhana (daftar mahasiswa, dsb.). Rumus dibaca sebagai hasil terakhir
 * yang tersimpan di file.
 */
class SpreadsheetReader
{
    /**
     * @return \Generator<int, list<string>> baris demi baris, setiap sel sudah di-trim
     */
    public static function rows(string $path, string $extension): \Generator
    {
        return match (strtolower($extension)) {
            'xlsx' => self::xlsx($path),
            'csv', 'txt' => self::csv($path),
            default => throw new RuntimeException("Format .{$extension} tidak didukung."),
        };
    }

    /**
     * @return \Generator<int, list<string>>
     */
    private static function csv(string $path): \Generator
    {
        $handle = fopen($path, 'r');
        $first = (string) fgets($handle);
        rewind($handle);

        // Excel berbahasa Indonesia menyimpan CSV dengan pemisah titik koma.
        $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';

        $line = 0;
        while (($row = fgetcsv($handle, null, $delimiter, '"', '')) !== false) {
            if ($line++ === 0 && isset($row[0])) {
                $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', $row[0]); // buang BOM UTF-8
            }
            yield array_map(fn($cell) => trim((string) $cell), $row);
        }

        fclose($handle);
    }

    /**
     * @return \Generator<int, list<string>>
     */
    private static function xlsx(string $path): \Generator
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('File .xlsx rusak atau tidak bisa dibuka.');
        }

        $shared = self::sharedStrings($zip);
        $sheetXml = $zip->getFromName(self::firstSheetPath($zip));
        $zip->close();

        if ($sheetXml === false) {
            throw new RuntimeException('Sheet pertama tidak ditemukan di file .xlsx.');
        }

        $reader = new XMLReader;
        $reader->XML($sheetXml);

        $row = null;
        $col = 0;
        $type = null;

        while ($reader->read()) {
            if ($reader->nodeType === XMLReader::ELEMENT) {
                switch ($reader->localName) {
                    case 'row':
                        $row = [];
                        break;
                    case 'c':
                        $col = self::columnIndex((string) $reader->getAttribute('r'));
                        $type = $reader->getAttribute('t');
                        $row[$col] = '';
                        break;
                    case 'v':
                        $value = $reader->readString();
                        $row[$col] = match ($type) {
                            's' => $shared[(int) $value] ?? '',
                            'b' => $value === '1' ? 'TRUE' : 'FALSE',
                            'str', 'inlineStr', 'e' => $value,
                            default => self::number($value),
                        };
                        break;
                    case 'is': // <c t="inlineStr"><is><t>teks</t></is></c>
                        $row[$col] = self::innerText($reader->readOuterXml());
                        break;
                }
            } elseif ($reader->nodeType === XMLReader::END_ELEMENT && $reader->localName === 'row') {
                if ($row !== []) {
                    $max = max(array_keys($row));
                    $filled = array_replace(array_fill(0, $max + 1, ''), $row);
                    yield array_map('trim', $filled);
                }
                $row = null;
            }
        }

        $reader->close();
    }

    /**
     * Angka bulat (mis. NIM 2410631170001) dikembalikan tanpa ".0" atau notasi E.
     */
    private static function number(string $value): string
    {
        if (is_numeric($value) && (float) $value == floor((float) $value) && abs((float) $value) < 1e15) {
            return sprintf('%.0f', (float) $value);
        }

        return $value;
    }

    /**
     * "A1" → 0, "B7" → 1, "AA3" → 26
     */
    private static function columnIndex(string $ref): int
    {
        $letters = preg_replace('/\d+/', '', $ref);
        $index = 0;
        foreach (str_split($letters) as $char) {
            $index = $index * 26 + (ord(strtoupper($char)) - 64);
        }

        return max(0, $index - 1);
    }

    /**
     * @return list<string>
     */
    private static function sharedStrings(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');
        if ($xml === false) {
            return [];
        }

        $strings = [];
        $reader = new XMLReader;
        $reader->XML($xml);
        while ($reader->read()) {
            if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'si') {
                $strings[] = self::innerText($reader->readOuterXml());
            }
        }

        return $strings;
    }

    /**
     * Gabungkan semua <t> (teks kaya/rich text dipecah menjadi beberapa <r><t>).
     * <rPh> (fonetik Jepang) diabaikan.
     */
    private static function innerText(string $xml): string
    {
        $xml = preg_replace('#<(\w+:)?rPh\b.*?</(\w+:)?rPh>#s', '', $xml);
        preg_match_all('#<(?:\w+:)?t(?:\s[^>]*)?>(.*?)</(?:\w+:)?t>#s', $xml, $matches);

        return html_entity_decode(implode('', $matches[1]), ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    /**
     * Cari file XML sheet pertama lewat workbook.xml → workbook.xml.rels
     * (sheet pertama tidak selalu bernama sheet1.xml).
     */
    private static function firstSheetPath(ZipArchive $zip): string
    {
        $fallback = 'xl/worksheets/sheet1.xml';
        $workbook = $zip->getFromName('xl/workbook.xml');
        $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');

        if (! $workbook || ! $rels || ! preg_match('#<(?:\w+:)?sheet\b[^>]*\br:id="([^"]+)"#', $workbook, $sheet)) {
            return $fallback;
        }

        // Petakan Id → Target untuk setiap <Relationship>, apa pun urutan atributnya.
        preg_match_all('#<(?:\w+:)?Relationship\b([^>]*)/?>#', $rels, $nodes);
        foreach ($nodes[1] as $attributes) {
            preg_match('#\bId="([^"]+)"#', $attributes, $id);
            preg_match('#\bTarget="([^"]+)"#', $attributes, $target);

            if (($id[1] ?? null) === $sheet[1] && isset($target[1])) {
                $file = ltrim($target[1], '/');

                return str_starts_with($file, 'xl/') ? $file : 'xl/' . $file;
            }
        }

        return $fallback;
    }
}
