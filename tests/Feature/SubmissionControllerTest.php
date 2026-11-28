<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Contest;
use App\Models\Language;
use App\Models\Problem;
use App\Models\Run;
use App\Models\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SubmissionControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test guests are redirected from the submissions page.
     */
    public function test_guest_is_redirected_from_submissions_page()
    {
        $response = $this->get(route('submissions'));
        $response->assertRedirect(route('login'));
    }

    /**
     * Test authenticated user can view their submissions.
     */
    public function test_authenticated_user_can_view_submissions()
    {
        $user = $this->createTestUser();

        // Mocking the database schema and data for the test
        $this->setupDatabaseForSubmissions($user->user_id);

        $response = $this->actingAs($user)->get(route('submissions'));

        $response->assertStatus(200);
        $response->assertViewIs('submissions');
        $response->assertViewHas('submissions', function ($submissions) {
            return $submissions->count() === 1;
        });
        $response->assertViewHas('totalCount', 1);
        $response->assertViewHas('acceptedCount', 1);
    }

    /**
     * Helper to set up the complex database state needed for submissions
     */
    private function setupDatabaseForSubmissions($userId)
    {
        DB::table('contests')->insert(['id' => 1, 'name' => 'Test Contest']);
        DB::table('sites')->insert(['id' => 1, 'contest_id' => 1, 'name' => 'Main Site']);
        DB::table('problems')->insert(['id' => 1, 'contest_id' => 1, 'name' => 'Test Problem', 'short_name' => 'A', 'basename' => 'p1']);
        DB::table('languages')->insert(['id' => 1, 'contest_id' => 1, 'name' => 'PHP', 'extension' => 'php']);
        DB::table('answers')->insert(['id' => 1, 'contest_id' => 1, 'name' => 'Accepted', 'short_name' => 'AC', 'is_accepted' => true]);

        DB::table('runs')->insert([
            'user_id' => $userId,
            'contest_id' => 1,
            'site_id' => 1,
            'problem_id' => 1,
            'language_id' => 1,
            'answer_id' => 1,
            'run_number' => 1,
            'filename' => 'test.php',
            'source_file' => '/tmp/test.php',
            'source_hash' => 'hash',
            'contest_time' => 120,
            'status' => 'judged',
        ]);
    }

    public function test_post_freeze_verdicts_are_masked_for_team_until_unfreeze(): void
    {
        $contest = Contest::factory()->create([
            'duration' => 300,
            'freeze_time' => 60,
            'unfrozen_at' => null,
        ]);
        $site = Site::factory()->create(['contest_id' => $contest->id]);
        $problem = Problem::factory()->create(['contest_id' => $contest->id]);
        $language = Language::factory()->create(['contest_id' => $contest->id]);
        $answer = Answer::factory()->create([
            'contest_id' => $contest->id,
            'short_name' => 'AC',
            'is_accepted' => true,
        ]);

        $team = $this->createTestUser([
            'user_type' => 'team',
            'contest_id' => $contest->id,
            'site_id' => $site->id,
        ]);

        $preFreezeRun = Run::factory()->create([
            'contest_id' => $contest->id,
            'site_id' => $site->id,
            'user_id' => $team->user_id,
            'problem_id' => $problem->id,
            'language_id' => $language->id,
            'answer_id' => $answer->id,
            'status' => 'judged',
            'contest_time' => 1000,
            'auto_judge_result' => 'AC',
            'auto_judge_stdout' => 'secret output',
            'auto_judge_stderr' => 'secret err',
        ]);

        $postFreezeRun = Run::factory()->create([
            'contest_id' => $contest->id,
            'site_id' => $site->id,
            'user_id' => $team->user_id,
            'problem_id' => $problem->id,
            'language_id' => $language->id,
            'answer_id' => $answer->id,
            'status' => 'judged',
            'contest_time' => 15000,
            'auto_judge_result' => 'AC',
            'auto_judge_stdout' => 'secret output',
            'auto_judge_stderr' => 'secret err',
            'measured_wall_ms' => 420,
            'measured_cpu_ms' => 380,
            'auto_judge_start' => now()->subSeconds(5),
            'auto_judge_end' => now(),
        ]);

        $postFreezePendingRun = Run::factory()->create([
            'contest_id' => $contest->id,
            'site_id' => $site->id,
            'user_id' => $team->user_id,
            'problem_id' => $problem->id,
            'language_id' => $language->id,
            'answer_id' => null,
            'status' => 'pending',
            'contest_time' => 15500,
        ]);

        // Durante o freeze: apenas o envio pré-freeze aparece como AC; pós-freeze fica mascarado
        // e exibe "Placar congelado" no lugar de "Em avaliação".
        $response = $this->actingAs($team)->get(route('submissions'));
        $response->assertStatus(200);
        $response->assertSeeText('Placar congelado');
        $response->assertDontSeeText('Em avaliação');
        $response->assertViewHas('totalCount', 3);
        $response->assertViewHas('acceptedCount', 1);
        $response->assertViewHas('submissions', function ($submissions) use ($preFreezeRun, $postFreezeRun, $postFreezePendingRun) {
            $pre = $submissions->firstWhere('id', $preFreezeRun->id);
            $post = $submissions->firstWhere('id', $postFreezeRun->id);
            $postPending = $submissions->firstWhere('id', $postFreezePendingRun->id);

            return $pre->status === 'judged'
                && $pre->result === 'AC'
                && $pre->is_frozen === false
                && $post->status === 'judging'
                && $post->is_frozen === true
                && $post->result === null
                && $post->answer_id === null
                && $post->auto_judge_result === null
                && $post->auto_judge_stdout === null
                && $post->auto_judge_stderr === null
                && $post->measured_wall_ms === null
                && $post->measured_cpu_ms === null
                && $post->auto_judge_start === null
                && $post->auto_judge_end === null
                && $postPending->status === 'judging'
                && $postPending->is_frozen === true;
        });

        // Após o descongelamento: veredito real aparece e "Placar congelado" some
        $contest->update(['unfrozen_at' => now()]);

        $afterUnfreeze = $this->actingAs($team)->get(route('submissions'));
        $afterUnfreeze->assertStatus(200);
        $afterUnfreeze->assertDontSeeText('Placar congelado');
        $afterUnfreeze->assertViewHas('acceptedCount', 2);
        $afterUnfreeze->assertViewHas('submissions', function ($submissions) use ($postFreezeRun) {
            $post = $submissions->firstWhere('id', $postFreezeRun->id);

            return $post->status === 'judged'
                && $post->result === 'AC'
                && $post->is_frozen === false;
        });
    }
}
