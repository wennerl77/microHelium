<?php

namespace Tests\Unit;

use App\Services\Statements\StatementSanitizer;
use PHPUnit\Framework\TestCase;

class StatementSanitizerTest extends TestCase
{
    private StatementSanitizer $sanitizer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sanitizer = new StatementSanitizer;
    }

    public function test_returns_empty_string_for_null_or_blank_inputs(): void
    {
        $this->assertSame('', $this->sanitizer->sanitizeHtml(null));
        $this->assertSame('', $this->sanitizer->sanitizeHtml('   '));
        $this->assertSame('', $this->sanitizer->sanitizeCss(null));
        $this->assertSame('', $this->sanitizer->sanitizeCss('   '));
    }

    public function test_removes_dangerous_tags_and_subtrees(): void
    {
        $dirty = '<p>Olá</p><script>alert(1)</script><iframe src="https://evil.com">x</iframe><style>body{display:none}</style><svg onload="alert(1)"><circle /></svg><p>Mundo</p>';

        $clean = $this->sanitizer->sanitizeHtml($dirty);

        $this->assertStringContainsString('<p>Olá</p>', $clean);
        $this->assertStringContainsString('<p>Mundo</p>', $clean);
        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('alert(1)', $clean);
        $this->assertStringNotContainsString('<iframe', $clean);
        $this->assertStringNotContainsString('<style', $clean);
        $this->assertStringNotContainsString('<svg', $clean);
    }

    public function test_removes_event_handlers_inline_styles_and_javascript_urls(): void
    {
        $dirty = '<p onclick="evil()" style="color:red">Texto</p>'
            .'<a href="javascript:alert(1)" target="_blank">Link ruim</a>'
            .'<a href="&#106;avascript:alert(2)">Link ofuscado</a>'
            .'<a href="https://example.com" target="_blank">Link bom</a>'
            .'<img src="javascript:alert(1)" alt="ruim">'
            .'<img src="data:text/html,<script>alert(1)</script>" alt="data">'
            .'<img src="/problem-assets/123" alt="bom" onerror="evil()" style="width:10px" width="200">';

        $clean = $this->sanitizer->sanitizeHtml($dirty);

        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringNotContainsString('style=', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringNotContainsString('data:text/html', $clean);
        $this->assertStringContainsString('<p>Texto</p>', $clean);
        $this->assertStringContainsString('href="https://example.com"', $clean);
        $this->assertStringContainsString('rel="noopener noreferrer"', $clean);
        $this->assertStringContainsString('<img src="/problem-assets/123" alt="bom" width="200">', $clean);
        $this->assertStringNotContainsString('alt="ruim"', $clean);
        $this->assertStringNotContainsString('alt="data"', $clean);
    }

    public function test_preserves_semantic_tags_tables_lists_and_math_symbols(): void
    {
        $html = '<section data-section="description">'
            .'<h2>Soma de Matrizes</h2>'
            .'<p>Dado <em>N</em> tal que 1 ≤ N ≤ 10<sup>5</sup>, calcule ∑<sub>i=1</sub><sup>N</sup> <var>a<sub>i</sub></var> ∈ ℤ.</p>'
            .'<ul><li>Entrada única</li><li>Saída em <code>stdout</code></li></ul>'
            .'<table><thead><tr><th colspan="2">Exemplos</th></tr></thead>'
            .'<tbody><tr><td>1 2</td><td>3</td></tr></tbody></table>'
            .'</section>';

        $clean = $this->sanitizer->sanitizeHtml($html);

        $this->assertStringContainsString('<section data-section="description">', $clean);
        $this->assertStringContainsString('<h2>Soma de Matrizes</h2>', $clean);
        $this->assertStringContainsString('1 ≤ N ≤ 10<sup>5</sup>', $clean);
        $this->assertStringContainsString('∑<sub>i=1</sub><sup>N</sup>', $clean);
        $this->assertStringContainsString('<ul><li>Entrada única</li>', $clean);
        $this->assertStringContainsString('<th colspan="2">Exemplos</th>', $clean);
    }

    public function test_unwraps_unknown_non_dangerous_tags(): void
    {
        $clean = $this->sanitizer->sanitizeHtml('<custom-tag>Conteúdo <strong>importante</strong></custom-tag>');

        $this->assertSame('Conteúdo <strong>importante</strong>', $clean);
    }

    public function test_scopes_css_selectors_and_strips_dangerous_rules(): void
    {
        $css = <<<'CSS'
@import url("https://evil.com/steal.css");
/* @import hidden */
body > p, .box {
    color: #111;
    background-image: url("https://evil.com/track.png");
    width: expression(alert(1));
    behavior: url(/xss.htc);
    padding: 8px;
}
.problem-statement-html table {
    border-collapse: collapse;
    background: url("/problem-assets/grid.png");
}
@media (max-width: 600px) {
    h2 { font-size: 1.2rem; }
}
@keyframes pulse {
    0% { opacity: 0.5; }
    100% { opacity: 1; }
}
CSS;

        $scoped = $this->sanitizer->sanitizeCss($css);

        $this->assertStringNotContainsString('@import', $scoped);
        $this->assertStringNotContainsString('expression(', $scoped);
        $this->assertStringNotContainsString('behavior:', $scoped);
        $this->assertStringNotContainsString('https://evil.com', $scoped);

        $this->assertStringContainsString('.problem-statement-html > p, .problem-statement-html .box { color: #111; padding: 8px; }', $scoped);
        $this->assertStringContainsString('.problem-statement-html table { border-collapse: collapse; background: url("/problem-assets/grid.png"); }', $scoped);
        $this->assertStringNotContainsString('.problem-statement-html .problem-statement-html', $scoped);
        $this->assertStringContainsString('@media (max-width: 600px) { .problem-statement-html h2 { font-size: 1.2rem; } }', $scoped);
        $this->assertStringContainsString('@keyframes pulse { 0% { opacity: 0.5; } 100% { opacity: 1; } }', $scoped);
    }
}
