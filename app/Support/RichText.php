<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Bersihkan HTML dari editor Quill (toolbar cuma bold/italic/underline/list,
 * lihat resources/js/app.js Alpine.data('quillField')) sebelum disimpan — klien
 * cuma mencegah lewat UI, request bisa dipalsukan lewat luar browser membawa HTML
 * apa pun. Allow-list persis fitur toolbar; tak ada href/src/style/on* krn toolbar
 * tak pernah menawarkannya.
 */
class RichText
{
    private static ?HtmlSanitizer $sanitizer = null;

    public static function clean(?string $html): ?string
    {
        if ($html === null || $html === '') {
            return $html;
        }

        if (!self::$sanitizer) {
            $config = (new HtmlSanitizerConfig())
                ->allowElement('p')
                ->allowElement('br')
                ->allowElement('strong')
                ->allowElement('em')
                ->allowElement('u')
                ->allowElement('b')
                ->allowElement('i')
                ->allowElement('ol')
                ->allowElement('ul')
                ->allowElement('li');
            self::$sanitizer = new HtmlSanitizer($config);
        }

        return self::$sanitizer->sanitize($html);
    }
}
