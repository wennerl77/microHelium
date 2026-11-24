<?php

namespace Tests\Feature;

use App\Models\Contest;
use App\Models\PracticePublication;
use App\Models\Problem;
use App\Models\ProblemBank;
use App\Models\ProblemStatement;
use App\Models\Site;
use App\Services\Practice\PracticeContest;
use Helium\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HtmlStatementRenderingTest extends TestCase
{
    use RefreshDatabase;

    public function test_contest_exercise_show_renders_sanitized_html_and_nonced_scoped_css(): void
    {
        $contest = Contest::factory()->running()->create(['is_active' => true, 'is_public' => true]);
        $site = Site::factory()->create(['contest_id' => $contest->id]);
        $team = User::factory()->create([
            'contest_id' => $contest->id,
            'site_id' => $site->id,
            'user_type' => 'team',
        ]);

        $statement = ProblemStatement::create([
            'html' => '<p>Calcule <strong>A + B</strong>.</p><script>alert("xss")</script><img src="/assets/x.png" onerror="alert(1)" alt="Diagrama">',
            'css' => 'p { color: #123456; }',
            'created_by' => $team->user_id,
        ]);

        $problem = Problem::factory()->create([
            'contest_id' => $contest->id,
            'statement_id' => $statement->id,
            'description' => 'Resumo legado',
        ]);

        $response = $this->actingAs($team)->get(route('exercise.show', $problem));

        $response->assertOk();
        $response->assertSee('problem-statement-html', false);
        $response->assertSee('reading-content', false);
        $response->assertSee('<p>Calcule <strong>A + B</strong>.</p>', false);
        $response->assertDontSee('<script>alert("xss")</script>', false);
        $response->assertDontSee('onerror="alert(1)"', false);

        // Verifica que o <style> usa o nonce da CSP da resposta e escopa o CSS.
        $csp = (string) $response->headers->get('Content-Security-Policy');
        preg_match("/'nonce-([^']+)'/", $csp, $matches);
        $nonce = $matches[1] ?? '';
        $this->assertNotSame('', $nonce);

        $response->assertSee('<style nonce="'.$nonce.'">', false);
        $response->assertSee('.problem-statement-html p', false);
    }

    public function test_contest_exercises_index_renders_plain_summary_without_html_tags(): void
    {
        $contest = Contest::factory()->running()->create(['is_active' => true, 'is_public' => true]);
        $site = Site::factory()->create(['contest_id' => $contest->id]);
        $team = User::factory()->create([
            'contest_id' => $contest->id,
            'site_id' => $site->id,
            'user_type' => 'team',
        ]);

        $statement = ProblemStatement::create([
            'html' => '<p>Primeiro parágrafo.</p><p><strong>Segundo</strong> parágrafo.</p>',
            'css' => '',
            'created_by' => $team->user_id,
        ]);

        Problem::factory()->create([
            'contest_id' => $contest->id,
            'statement_id' => $statement->id,
            'description' => '<p>Descrição com tag</p>',
        ]);

        $response = $this->actingAs($team)->get(route('exercises'));

        $response->assertOk();
        $response->assertSee('Primeiro parágrafo. Segundo parágrafo.');
        $response->assertDontSee('<p>Primeiro parágrafo.</p>', false);
    }

    public function test_practice_api_returns_plain_summary_and_sanitized_html_statement(): void
    {
        $practiceContest = app(PracticeContest::class)->contest();
        $admin = User::factory()->create(['user_type' => 'admin']);

        $statement = ProblemStatement::create([
            'html' => '<h2>Entrada</h2><p>Leia dois inteiros.</p><script>evil()</script>',
            'css' => 'h2 { font-size: 1.2rem; }',
            'created_by' => $admin->user_id,
        ]);

        $bank = ProblemBank::create([
            'code' => 'PRAC-1',
            'name' => 'Soma Prática',
            'description' => 'Descrição fallback',
            'input_description' => 'Dois inteiros.',
            'output_description' => 'Um inteiro.',
            'time_limit' => 1,
            'memory_limit' => 256,
            'is_active' => true,
            'statement_id' => $statement->id,
        ]);

        $snapshot = Problem::factory()->create([
            'contest_id' => $practiceContest->id,
            'short_name' => 'PRAC1',
            'name' => 'Soma Prática',
            'description' => 'Descrição fallback',
            'statement_id' => $statement->id,
        ]);

        PracticePublication::create([
            'problem_bank_id' => $bank->id,
            'problem_id' => $snapshot->id,
            'published_by' => $admin->user_id,
            'published_at' => now(),
            'version' => 1,
            'source_snapshot_hash' => hash('sha256', 'test'),
        ]);

        $indexResponse = $this->getJson('/api/frontend/practice/problems');
        $indexResponse->assertOk();
        $indexResponse->assertJsonPath('items.0.summary', 'Entrada Leia dois inteiros.');

        $showResponse = $this->getJson('/api/frontend/practice/problems/'.$snapshot->id);
        $showResponse->assertOk();
        $statementHtml = (string) $showResponse->json('problem.statement_html');
        $statementCss = (string) $showResponse->json('problem.statement_css');

        $this->assertStringContainsString('<h2>Entrada</h2><p>Leia dois inteiros.</p>', $statementHtml);
        $this->assertStringNotContainsString('<script>', $statementHtml);
        $this->assertStringContainsString('.problem-statement-html h2', $statementCss);
    }

    public function test_problem_bank_renders_plain_summary_and_passes_sanitized_html_for_modal(): void
    {
        $admin = User::factory()->create(['user_type' => 'admin']);

        $statement = ProblemStatement::create([
            'html' => '<p>Enunciado <em>rico</em> do banco.</p><script>xss()</script>',
            'css' => 'em { color: #056e96; }',
            'created_by' => $admin->user_id,
        ]);

        ProblemBank::create([
            'code' => 'BANK-1',
            'name' => 'Problema Banco',
            'description' => 'Fallback texto',
            'input_description' => 'Entrada teste.',
            'output_description' => 'Saída teste.',
            'time_limit' => 1,
            'memory_limit' => 256,
            'difficulty' => 'easy',
            'is_active' => true,
            'statement_id' => $statement->id,
        ]);

        $response = $this->actingAs($admin)->get(route('backend.problem-bank'));

        $response->assertOk();
        $response->assertSee('Enunciado rico do banco.');
        $response->assertSee('statement_html', false);
        $response->assertDontSee('<script>xss()</script>', false);
    }
}
