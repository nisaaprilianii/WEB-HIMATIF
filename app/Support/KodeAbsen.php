<?php

namespace App\Support;

use App\Models\Rapat;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * Token QR absensi: HMAC dari (rapat, slot waktu) dengan rahasia per rapat.
 * Tidak disimpan; dihitung ulang saat divalidasi. Token berganti tiap slot dan cepat kedaluwarsa,
 * sehingga screenshot yang disebarkan tidak berguna lama.
 */
class KodeAbsen
{
    public static function detikPerSlot(): int
    {
        return max(10, (int) config('himatif.absensi.qr_detik', 30));
    }

    public static function slot(?int $timestamp = null): int
    {
        return intdiv($timestamp ?? now()->getTimestamp(), self::detikPerSlot());
    }

    /**
     * Detik tersisa sampai token berganti.
     */
    public static function detikSisa(?int $timestamp = null): int
    {
        $t = $timestamp ?? now()->getTimestamp();

        return self::detikPerSlot() - ($t % self::detikPerSlot());
    }

    public static function token(Rapat $rapat, int $slot): string
    {
        return substr(
            hash_hmac('sha256', $rapat->getKey() . '|' . $slot, (string) $rapat->kode_rahasia . '|' . config('app.key')),
            0,
            24,
        );
    }

    public static function tokenSekarang(Rapat $rapat): string
    {
        return self::token($rapat, self::slot());
    }

    public static function valid(Rapat $rapat, ?string $token): bool
    {
        if (! $token || ! $rapat->kode_rahasia) {
            return false;
        }

        $sekarang = self::slot();
        $toleransi = max(0, (int) config('himatif.absensi.qr_toleransi_slot', 2));

        for ($i = 0; $i <= $toleransi; $i++) {
            if (hash_equals(self::token($rapat, $sekarang - $i), $token)) {
                return true;
            }
        }

        return false;
    }

    public static function url(Rapat $rapat): string
    {
        return route('admin.absen.konfirmasi', ['rapat' => $rapat, 't' => self::tokenSekarang($rapat)]);
    }

    /**
     * Markup <svg> QR untuk token saat ini (tanpa deklarasi XML agar aman disisipkan ke HTML).
     */
    public static function svg(Rapat $rapat, int $ukuran = 360): string
    {
        $renderer = new ImageRenderer(new RendererStyle($ukuran, 2), new SvgImageBackEnd());
        $svg = (new Writer($renderer))->writeString(self::url($rapat));

        return preg_replace('/^<\?xml[^>]*\?>\s*/', '', $svg);
    }
}