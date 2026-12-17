<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Menyimpan foto dokumentasi di disk privat. Bila ekstensi GD tersedia, foto diperkecil (maks 1600 px)
 * dan diluruskan sesuai EXIF, supaya PDF/Word tidak membengkak dan foto HP tidak terputar.
 */
class GambarDokumentasi
{
    public static function simpan(UploadedFile $file): string
    {
        $jpeg = self::kecilkanKeJpeg((string) $file->getRealPath());
        $ekstensi = $jpeg ? 'jpg' : (strtolower($file->extension() ?: 'jpg'));
        $path = 'berita-acara/dokumentasi/' . Str::uuid() . '.' . $ekstensi;

        Storage::disk('local')->put($path, $jpeg ?? $file->get());

        return $path;
    }

    private static function kecilkanKeJpeg(string $berkas, int $maksLebar = 1600): ?string
    {
        if (! function_exists('imagecreatefromstring') || $berkas === '') {
            return null;
        }

        $data = @file_get_contents($berkas);
        $gambar = $data ? @imagecreatefromstring($data) : false;

        if (! $gambar) {
            return null;
        }

        if (function_exists('exif_read_data')) {
            $exif = @exif_read_data($berkas);
            $sudut = [3 => 180, 6 => -90, 8 => 90][$exif['Orientation'] ?? 1] ?? 0;

            if ($sudut !== 0 && ($putar = imagerotate($gambar, $sudut, 0))) {
                imagedestroy($gambar);
                $gambar = $putar;
            }
        }

        if (imagesx($gambar) > $maksLebar && ($kecil = imagescale($gambar, $maksLebar))) {
            imagedestroy($gambar);
            $gambar = $kecil;
        }

        // Latar putih agar PNG transparan tidak menjadi hitam di JPEG.
        $kanvas = imagecreatetruecolor(imagesx($gambar), imagesy($gambar));
        imagefill($kanvas, 0, 0, imagecolorallocate($kanvas, 255, 255, 255));
        imagecopy($kanvas, $gambar, 0, 0, 0, 0, imagesx($gambar), imagesy($gambar));

        ob_start();
        imagejpeg($kanvas, null, 82);
        $jpeg = ob_get_clean();

        imagedestroy($gambar);
        imagedestroy($kanvas);

        return $jpeg ?: null;
    }
}