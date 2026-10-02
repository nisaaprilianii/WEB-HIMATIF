<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Mengelola gambar yang boleh diakses publik (banner, logo) di disk `public`.
 * File private (sertifikat, bukti absensi, materi) TIDAK memakai kelas ini.
 */
class BerkasPublik
{
    /**
     * Kembalikan path baru setelah mengganti/menghapus file lama.
     *
     * @param  string|null  $lama  path yang tersimpan sekarang
     * @param  UploadedFile|null  $baru  file yang diunggah (null = tidak diganti)
     * @param  bool  $hapus  centang "hapus gambar"
     */
    public static function ganti(?string $lama, ?UploadedFile $baru, bool $hapus, string $folder): ?string
    {
        if (! $baru && ! $hapus) {
            return $lama;
        }

        if ($lama) {
            Storage::disk('public')->delete($lama);
        }

        return $baru?->store($folder, 'public');
    }

    public static function hapus(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
