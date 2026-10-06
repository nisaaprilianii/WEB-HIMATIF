<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Membersihkan HTML dari editor (Trix) sebelum disimpan & ditampilkan dengan {!! !!}.
 *
 * Cara kerja "daftar putih": hanya tag & atribut di bawah yang dibiarkan.
 * - Tag berbahaya (script, style, iframe, form, ...) dibuang BESERTA isinya.
 * - Tag lain yang tidak dikenal "dibuka": tagnya hilang, teks di dalamnya tetap.
 * - Link hanya http(s)/mailto/relatif, jadi `javascript:` tidak bisa lolos.
 */
class HtmlBersih
{
    /** @var array<string, list<string>> tag => atribut yang boleh */
    private const TAG = [
        'div' => [],
        'p' => [],
        'br' => [],
        'span' => [],
        'strong' => [],
        'b' => [],
        'em' => [],
        'i' => [],
        'u' => [],
        'del' => [],
        's' => [],
        'h1' => [],
        'h2' => [],
        'h3' => [],
        'blockquote' => [],
        'pre' => [],
        'code' => [],
        'ul' => [],
        'ol' => [],
        'li' => [],
        'a' => ['href', 'title'],
        // Lampiran gambar Trix: <figure data-trix-attachment=...><img><figcaption>
        'figure' => ['class', 'data-trix-attachment', 'data-trix-content-type', 'data-trix-attributes'],
        'figcaption' => ['class'],
        'img' => ['src', 'alt', 'width', 'height'],
    ];

    /** Dibuang bersama seluruh isinya. */
    private const BUANG = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'svg', 'math', 'template', 'noscript', 'link', 'meta', 'head', 'title'];

    public static function bersihkan(?string $html): string
    {
        if (blank($html)) {
            return '';
        }

        $dom = new DOMDocument;
        // Prefix encoding supaya huruf non-ASCII (é, “”) tidak rusak; error HTML5 tidak ditampilkan.
        @$dom->loadHTML('<?xml encoding="UTF-8"><div id="__root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

        $root = $dom->getElementById('__root');
        if (! $root) {
            return '';
        }

        self::bersihkanAnak($root);

        $hasil = '';
        foreach ($root->childNodes as $anak) {
            $hasil .= $dom->saveHTML($anak);
        }

        return trim($hasil);
    }

    private static function bersihkanAnak(DOMNode $node): void
    {
        // Salin dulu: childNodes berubah saat node dihapus/dibuka.
        foreach (iterator_to_array($node->childNodes) as $anak) {
            if ($anak->nodeType === XML_COMMENT_NODE || $anak->nodeType === XML_PI_NODE) {
                $node->removeChild($anak);

                continue;
            }

            if (! $anak instanceof DOMElement) {
                continue; // teks biasa
            }

            $tag = strtolower($anak->tagName);

            if (in_array($tag, self::BUANG, true)) {
                $node->removeChild($anak);

                continue;
            }

            self::bersihkanAnak($anak);

            if (! array_key_exists($tag, self::TAG)) {
                // Buka: pindahkan isinya ke luar, buang tagnya.
                while ($anak->firstChild) {
                    $node->insertBefore($anak->firstChild, $anak);
                }
                $node->removeChild($anak);

                continue;
            }

            self::bersihkanAtribut($anak, self::TAG[$tag]);
        }
    }

    /**
     * @param  list<string>  $boleh
     */
    private static function bersihkanAtribut(DOMElement $el, array $boleh): void
    {
        foreach (iterator_to_array($el->attributes) as $atribut) {
            $nama = strtolower($atribut->name);
            $nilai = trim($atribut->value);

            $aman = in_array($nama, $boleh, true) && match ($nama) {
                'href', 'src' => self::urlAman($nilai, $nama === 'href'),
                'width', 'height' => ctype_digit($nilai),
                'class' => (bool) preg_match('/^[a-z0-9_\- ]*$/i', $nilai),
                default => true,
            };

            if (! $aman) {
                $el->removeAttribute($atribut->name);
            }
        }

        if ($el->tagName === 'a' && $el->hasAttribute('href')) {
            $el->setAttribute('rel', 'noopener noreferrer');
        }
    }

    private static function urlAman(string $url, bool $bolehMailto): bool
    {
        // Spasi/karakter kontrol di tengah skema (mis. "java\tscript:") ikut dibuang sebelum dicek.
        $bersih = strtolower(preg_replace('/[\x00-\x20]+/', '', $url));

        return str_starts_with($bersih, 'https://')
            || str_starts_with($bersih, 'http://')
            || ($bolehMailto && str_starts_with($bersih, 'mailto:'))
            || (str_starts_with($bersih, '/') && ! str_starts_with($bersih, '//'));
    }
}
