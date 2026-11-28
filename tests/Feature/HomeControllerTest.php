<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Contest;
use App\Models\Language;
use App\Models\Problem;
use App\Models\Run;
use App\Models\Site;
use Helium\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test the home page loads correctly and displays statistics.
     *
     * @return void
     */
    public function test_home_page_loads_with_correct_data()
    {
        // 1. Arrange
        // Issue #106: this used to seed `exercises` and `teams`, the 2017
        // Helium tables, and assert the dashboard counted them. A contest
        // created through the wizard writes to `problems` and `users` and
        // never touches those, so the assertion was locking in the bug: on
        // a real contest the dashboard showed 0 problems and 0 teams next
        // to a non-zero submission count.
        $contest = Contest::factory()->create(['is_active' => true]);
        $site = Site::factory()->create(['contest_id' => $contest->id]);

        Problem::factory()->count(2)->create(['contest_id' => $contest->id]);
        User::factory()->count(3)->create([
            'contest_id' => $contest->id,
            'site_id' => $site->id,
            'user_type' => 'team',
        ]);

        // 2. Act
        $response = $this->get('/');

        // 3. Assert
        $response->assertStatus(200);
        $response->assertViewIs('home');

        // Assert that the correct data is passed to the view
        $response->assertViewHas('totalProblems', 2);
        $response->assertViewHas('totalTeams', 3);
        $response->assertViewHas('totalSubmissions'); // Just check for existence
        $response->assertViewHas('acceptedSubmissions');
        $response->assertViewHas('recentSubmissions');
    }

    /**
     * Test that the /home route is protected by auth middleware.
     *
     * @return void
     */
    public function test_named_home_route_requires_authentication()
    {
        $response = $this->get('/home');

        $response->assertRedirect('/login');
    }

    public function test_home_masks_post_freeze_verdicts_and_excludes_from_accepted_count_until_unfreeze(): void
    {
        $contest = Contest::factory()->create([
            'is_active' => true,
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
            'auto_judge_stdout' => 'secret',
            'auto_judge_stderr' => 'secret',
            'auto_judge_start' => now()->subSeconds(4),
            'auto_judge_end' => now(),
        ]);

        $response = $this->actingAs($team)->get('/home');
        $response->assertStatus(200);
        $response->assertSeeText('Placar congelado');
        $response->assertViewHas('totalSubmissions', 2);
        $response->assertViewHas('acceptedSubmissions', 1);
        $response->assertViewHas('recentSubmissions', function ($recent) use ($preFreezeRun, $postFreezeRun) {
            $pre = $recent->firstWhere('id', $preFreezeRun->id);
            $post = $recent->firstWhere('id', $postFreezeRun->id);

            return $pre->status === 'judged'
                && $pre->result === 'AC'
                && $pre->is_frozen === false
                && $post->status === 'judging'
                && $post->is_frozen === true
                && $post->time === null
                && $post->result === null
                && $post->answer_id === null
                && $post->auto_judge_result === null
                && $post->auto_judge_stdout === null
                && $post->auto_judge_stderr === null;
        });

        $contest->update(['unfrozen_at' => now()]);

        $afterUnfreeze = $this->actingAs($team)->get('/home');
        $afterUnfreeze->assertStatus(200);
        $afterUnfreeze->assertDontSeeText('Placar congelado');
        $afterUnfreeze->assertViewHas('acceptedSubmissions', 2);
        $afterUnfreeze->assertViewHas('recentSubmissions', function ($recent) use ($postFreezeRun) {
            $post = $recent->firstWhere('id', $postFreezeRun->id);

            return $post->status === 'judged' && $post->result === 'AC' && $post->is_frozen === false;
        });
    }
}
