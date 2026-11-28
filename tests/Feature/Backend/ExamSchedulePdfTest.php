<?php

namespace Tests\Feature\Backend;

use App\Models\Contest;
use App\Models\ExamTemplate;
use App\Models\ProblemBank;
use App\Models\School;
use Helium\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExamSchedulePdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_scheduled_view_has_export_pdf_button_and_only_admin_can_export_credentials_pdf(): void
    {
        $admin = $this->createAdminUser();
        $staff = $this->createTestUser(['user_type' => User::TYPE_STAFF]);
        $teamUser = $this->createTestUser(['user_type' => User::TYPE_TEAM]);

        $bank = ProblemBank::factory()->create(['code' => 'P01', 'name' => 'Problema Um']);
        $template = ExamTemplate::create([
            'level' => 1,
            'code' => 'N1',
            'name' => 'Prova Nível 1',
            'duration' => 180,
            'freeze_minutes' => 30,
            'penalty' => 20,
        ]);
        $template->problems()->attach($bank->id, ['position' => 1]);

        $school = School::create(['name' => 'IFMG - Campus Ouro Branco', 'city' => 'Ouro Branco']);
        $schoolTeam = $school->teams()->create(['name' => 'Alpha OB', 'level' => 1]);
        $schoolTeam->members()->create(['name' => 'Ana Clara']);

        $response = $this->actingAs($admin)->post(route('backend.exams.store'), [
            'template_id' => $template->id,
            'start_date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '14:00',
            'duration' => 180,
            'freeze_minutes' => 30,
            'school_ids' => [$school->id],
            'team_ids' => [$schoolTeam->id],
        ]);

        $response->assertOk()
            ->assertViewIs('backend.exams.scheduled')
            ->assertSee('Exportar PDF')
            ->assertSee('credentials-pdf');

        $contest = Contest::where('exam_template_id', $template->id)->firstOrFail();

        $payload = [
            'credentials_json' => json_encode([
                [
                    'school' => 'IFMG - Campus Ouro Branco',
                    'team' => 'Alpha OB',
                    'leader' => 'Ana Clara',
                    'username' => 'team-xyz1',
                    'password' => 'Ab3cD9Ef',
                    'members' => 'Ana Clara',
                ],
            ]),
        ];

        $this->actingAs($staff)->post(route('backend.exams.credentials-pdf', $contest), $payload)->assertStatus(403);
        $this->actingAs($teamUser)->post(route('backend.exams.credentials-pdf', $contest), $payload)->assertStatus(403);

        $pdfResponse = $this->actingAs($admin)->post(route('backend.exams.credentials-pdf', $contest), $payload);
        $pdfResponse->assertOk();
        $pdfResponse->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', (string) $pdfResponse->getContent());
        $this->assertStringContainsString('Alpha OB', (string) $pdfResponse->getContent());
    }
}
