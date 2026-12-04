<?php

namespace Tests\Unit;

use App\Support\HtmlSanitizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** The about page renders this output with innerHTML, so it must never let script through. */
class HtmlSanitizerTest extends TestCase
{
    public static function payloads(): array
    {
        return [
            'script tag' => ['<p>hi</p><script>alert(1)</script>', ['<script', 'alert(1)']],
            'event handler' => ['<img src="/a.png" onerror="alert(1)">', ['onerror', 'alert(1)']],
            'javascript link' => ['<a href="javascript:alert(1)">x</a>', ['javascript:']],
            'entity-encoded javascript link' => ['<a href="&#106;avascript:alert(1)">x</a>', ['avascript:']],
            'protocol-relative image' => ['<img src="//evil.test/x.png">', ['evil.test']],
            'svg onload' => ['<svg onload="alert(1)"><circle /></svg>', ['<svg', 'onload']],
            'iframe' => ['<iframe src="https://evil.test"></iframe>', ['<iframe', 'evil.test']],
            'style expression' => ['<p style="background:url(javascript:alert(1))">x</p>', ['javascript:', 'background']],
            'unknown wrapper hides script' => ['<custom><script>alert(1)</script>ok</custom>', ['<script', '<custom', 'alert(1)']],
        ];
    }

    #[DataProvider('payloads')]
    public function test_strips_dangerous_markup(string $input, array $mustNotContain): void
    {
        $out = HtmlSanitizer::clean($input);

        foreach ($mustNotContain as $needle) {
            $this->assertStringNotContainsStringIgnoringCase($needle, $out);
        }
    }

    public function test_keeps_allowed_formatting(): void
    {
        $out = HtmlSanitizer::clean('<p style="text-align:center">Hi <b>there</b> <a href="https://a.test">link</a></p><img src="/uploads/about/x.png" alt="x">');

        $this->assertStringContainsString('<p style="text-align: center">', $out);
        $this->assertStringContainsString('<b>there</b>', $out);
        $this->assertStringContainsString('href="https://a.test"', $out);
        $this->assertStringContainsString('rel="noopener noreferrer"', $out);
        $this->assertStringContainsString('src="/uploads/about/x.png"', $out);
    }
}
