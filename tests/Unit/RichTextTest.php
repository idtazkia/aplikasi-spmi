<?php

namespace Tests\Unit;

use App\Support\RichText;
use Tests\TestCase;

/**
 * Regresi fix stored-XSS (Des 2026): toolbar Quill di browser hanya cosmetic,
 * request Livewire bisa dipalsukan membawa HTML apa pun — RichText::clean()
 * adalah satu-satunya pagar nyata, dipanggil di titik simpan tiap field rich-text.
 */
class RichTextTest extends TestCase
{
    public function test_strips_script_tag(): void
    {
        $this->assertSame('<p>Halo</p>', RichText::clean('<p>Halo</p><script>alert(1)</script>'));
    }

    public function test_strips_event_handler_attributes(): void
    {
        $result = RichText::clean('<p onclick="alert(1)">Klik</p>');
        $this->assertStringNotContainsString('onclick', $result);
        $this->assertStringNotContainsString('alert', $result);
    }

    public function test_strips_img_onerror(): void
    {
        $result = RichText::clean('<p>Teks</p><img src=x onerror=alert(2)>');
        $this->assertStringNotContainsString('onerror', $result);
        $this->assertStringNotContainsString('<img', $result);
    }

    public function test_strips_javascript_href(): void
    {
        $result = RichText::clean('<a href="javascript:alert(1)">Link</a>');
        $this->assertStringNotContainsString('javascript:', $result);
    }

    public function test_preserves_quill_toolbar_formatting(): void
    {
        $html = '<p><strong>Tebal</strong> <em>miring</em> <u>garis bawah</u></p>'
            . '<ol><li>satu</li><li>dua</li></ol><ul><li>poin</li></ul>';
        $this->assertSame($html, RichText::clean($html));
    }

    public function test_null_and_empty_pass_through(): void
    {
        $this->assertNull(RichText::clean(null));
        $this->assertSame('', RichText::clean(''));
    }
}
