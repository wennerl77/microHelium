<?php

namespace Tests\Feature;

use Tests\TestCase;

class SectionTabsPartialTest extends TestCase
{
    public function test_renders_active_tab_with_aria_current_and_hides_unauthorized_tabs(): void
    {
        $html = view('partials.section-tabs', [
            'ariaLabel' => 'Abas do Banco de Problemas',
            'tabs' => [
                [
                    'label' => 'Catálogo',
                    'url' => '/backend/problem-bank',
                    'active' => true,
                    'visible' => true,
                ],
                [
                    'label' => 'Organização',
                    'url' => '/backend/bank-governance',
                    'active' => false,
                    'visible' => false,
                ],
            ],
        ])->render();

        $this->assertStringContainsString('aria-label="Abas do Banco de Problemas"', $html);
        $this->assertStringContainsString('href="/backend/problem-bank"', $html);
        $this->assertStringContainsString('aria-current="page"', $html);
        $this->assertStringContainsString('Catálogo', $html);
        $this->assertStringNotContainsString('Organização', $html);
        $this->assertStringNotContainsString('/backend/bank-governance', $html);
    }

    public function test_renders_nothing_when_all_tabs_are_hidden(): void
    {
        $html = trim(view('partials.section-tabs', [
            'tabs' => [
                [
                    'label' => 'Oculta',
                    'url' => '/backend/hidden',
                    'active' => false,
                    'visible' => false,
                ],
            ],
        ])->render());

        $this->assertSame('', $html);
    }
}
