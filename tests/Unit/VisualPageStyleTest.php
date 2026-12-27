<?php

namespace Tests\Unit;

use App\Support\VisualPage;
use PHPUnit\Framework\TestCase;

class VisualPageStyleTest extends TestCase
{
    public function test_text_size_and_alignment_survive_cleaning_but_unsafe_styles_do_not(): void
    {
        $out = VisualPage::sanitize('<p style="font-size: 1.25em; text-align: center; position: fixed; background: url(x)">Hi <span style="font-size: 1.2em">big</span></p>');

        $this->assertStringContainsString('font-size: 1.25em', $out);
        $this->assertStringContainsString('text-align: center', $out);
        $this->assertStringContainsString('<span style="font-size: 1.2em">big</span>', $out);
        $this->assertStringNotContainsString('position', $out);
        $this->assertStringNotContainsString('url(', $out);
    }
}
