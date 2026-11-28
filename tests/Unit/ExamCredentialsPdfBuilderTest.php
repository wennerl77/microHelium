<?php

namespace Tests\Unit;

use App\Models\Contest;
use App\Services\ExamCredentialsPdfBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExamCredentialsPdfBuilderTest extends TestCase
{
    use RefreshDatabase;

    public function test_builds_credential_cards_with_member_list_and_summary_table(): void
    {
        $contest = Contest::factory()->create(['name' => 'Maratona Turing N2']);

        $credentials = [
            [
                'school' => 'IFMG - Ouro Branco',
                'team' => 'Equipe Turing',
                'leader' => 'Maria Clara',
                'username' => 'team-a1b2',
                'password' => 'Pato98Xy',
                'members' => 'Maria Clara, Joao Pedro, Ana Souza',
            ],
            [
                'school' => 'IFMG - Lafaiete',
                'team' => 'Equipe Dijkstra',
                'leader' => 'Carlos Lima',
                'username' => 'team-c3d4',
                'password' => 'Forte45K',
                'members' => 'Carlos Lima',
            ],
        ];

        $pdf = app(ExamCredentialsPdfBuilder::class)->build($contest, $credentials);

        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringContainsString('%%EOF', $pdf);
        // 2 equipes = 1 página de cards + 1 página de tabela = 2 páginas
        $this->assertStringContainsString('/Count 2', $pdf);
        $this->assertStringContainsString('Equipe Turing', $pdf);
        $this->assertStringContainsString('team-a1b2', $pdf);
        $this->assertStringContainsString('Pato98Xy', $pdf);
        $this->assertStringContainsString('Maria Clara', $pdf);
        $this->assertStringContainsString('Joao Pedro', $pdf);
        $this->assertStringContainsString('Ana Souza', $pdf);
        $this->assertStringNotContainsString('Maria Clara, Joao Pedro', $pdf);

        if (is_executable('/usr/bin/qpdf')) {
            $tmp = tempnam(sys_get_temp_dir(), 'cred_').'.pdf';
            file_put_contents($tmp, $pdf);
            exec('/usr/bin/qpdf --check '.escapeshellarg($tmp).' 2>&1', $out, $code);
            @unlink($tmp);
            $this->assertSame(0, $code, 'qpdf --check falhou: '.implode("\n", $out));
        }
    }
}
