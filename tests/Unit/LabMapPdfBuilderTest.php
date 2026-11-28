<?php

namespace Tests\Unit;

use App\Models\Contest;
use App\Models\ExamParticipation;
use App\Models\Lab;
use App\Models\LabAssignment;
use App\Models\School;
use App\Models\SchoolTeam;
use App\Models\Site;
use App\Services\LabMapPdfBuilder;
use Helium\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LabMapPdfBuilderTest extends TestCase
{
    use RefreshDatabase;

    public function test_builds_minimalist_cards_with_member_list_and_single_summary_table_without_login(): void
    {
        $contest = Contest::factory()->create(['name' => 'Maratona Turing OB']);
        $site = Site::factory()->for($contest)->create(['name' => 'IFMG - Ouro Branco']);
        $labs = Lab::ensureDefaultsForSite($site);
        $school = School::create(['name' => 'IFMG Ouro Branco', 'city' => 'Ouro Branco']);

        for ($i = 1; $i <= 10; $i++) {
            $team = User::factory()->create([
                'user_type' => User::TYPE_TEAM,
                'contest_id' => $contest->id,
                'site_id' => $site->id,
                'fullname' => "Equipe Ouro {$i}",
                'username' => "secretlogin{$i}",
            ]);

            if ($i === 1) {
                $schoolTeam = SchoolTeam::create(['school_id' => $school->id, 'name' => 'Equipe Ouro 1', 'level' => 1]);
                $schoolTeam->members()->create(['name' => 'Maria Clara']);
                $schoolTeam->members()->create(['name' => 'Joao Pedro']);
                ExamParticipation::create([
                    'school_team_id' => $schoolTeam->id,
                    'contest_id' => $contest->id,
                    'user_id' => $team->user_id,
                    'phase' => 1,
                ]);
            }

            LabAssignment::create([
                'site_id' => $site->id,
                'lab_id' => $labs[($i - 1) % 3]->id,
                'user_id' => $team->user_id,
                'pc_number' => $i === 10 ? null : $i,
            ]);
        }

        $pdf = app(LabMapPdfBuilder::class)->buildForSite($site);

        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringContainsString('%%EOF', $pdf);
        // 10 equipes = 2 páginas de cards (8 + 2) + 1 página final única da tabela = 3 páginas.
        $this->assertStringContainsString('/Count 3', $pdf);
        $this->assertStringContainsString('Equipe Ouro 1', $pdf);
        $this->assertStringContainsString('SEM PC', $pdf);
        $this->assertStringContainsString('Mapeamento de Equipes', $pdf);

        // Login de acesso não deve vazar no PDF nem aparecer na tabela
        $this->assertStringNotContainsString('secretlogin1', $pdf);
        $this->assertStringNotContainsString('(LOGIN)', $pdf);

        // Membros listados verticalmente (linhas separadas no stream)
        $this->assertStringContainsString('Maria Clara', $pdf);
        $this->assertStringContainsString('Joao Pedro', $pdf);
        $this->assertStringNotContainsString('Maria Clara, Joao Pedro', $pdf);

        if (is_executable('/usr/bin/qpdf')) {
            $tmp = tempnam(sys_get_temp_dir(), 'labmap_').'.pdf';
            file_put_contents($tmp, $pdf);
            exec('/usr/bin/qpdf --check '.escapeshellarg($tmp).' 2>&1', $out, $code);
            @unlink($tmp);
            $this->assertSame(0, $code, 'qpdf --check falhou: '.implode("\n", $out));
        }
    }

    public function test_summary_table_stays_on_a_single_final_page_even_with_40_teams(): void
    {
        $contest = Contest::factory()->create(['name' => 'Prova Lotada']);
        $site = Site::factory()->for($contest)->create(['name' => 'IFMG - Ouro Branco']);
        $labs = Lab::ensureDefaultsForSite($site);

        foreach ($labs as $lab) {
            $lab->update(['pc_count' => 40]);
        }

        for ($i = 1; $i <= 40; $i++) {
            $team = User::factory()->create([
                'user_type' => User::TYPE_TEAM,
                'contest_id' => $contest->id,
                'site_id' => $site->id,
                'fullname' => "Time {$i}",
                'username' => "time{$i}",
            ]);

            LabAssignment::create([
                'site_id' => $site->id,
                'lab_id' => $labs[($i - 1) % 3]->id,
                'user_id' => $team->user_id,
                'pc_number' => $i,
            ]);
        }

        $pdf = app(LabMapPdfBuilder::class)->buildForSite($site);

        // 40 equipes = 5 páginas de cards (40 / 8) + 1 página única final = 6 páginas.
        $this->assertStringContainsString('/Count 6', $pdf);
    }
}
