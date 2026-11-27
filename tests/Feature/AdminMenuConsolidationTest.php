<?php

namespace Tests\Feature;

use App\Models\Contest;
use Helium\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminMenuConsolidationTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create(['user_type' => 'admin']);
    }

    public function test_admin_sidebar_shows_grouped_navigation_and_hides_gerenciar_problemas(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->get('/backend/configurations');
        $response->assertOk();

        $html = $response->getContent();
        $this->assertStringContainsString('<p class="eyebrow px-3 pt-1">Problemas</p>', $html);
        $this->assertStringContainsString('<p class="eyebrow px-3 pt-1">Participantes</p>', $html);
        $this->assertStringContainsString('<p class="eyebrow px-3 pt-1">Provas</p>', $html);
        $this->assertStringContainsString('<p class="eyebrow px-3 pt-1">Sistema</p>', $html);
        $this->assertStringContainsString('Escolas e times', $html);
        $this->assertStringNotContainsString('href="/backend/organizations"', $html);
        $this->assertStringNotContainsString('Gerenciar Problemas', $html);
    }

    public function test_problem_bank_and_governance_share_tabs_and_keep_sidebar_active(): void
    {
        $admin = $this->createAdmin();

        $catalogResponse = $this->actingAs($admin)->get('/backend/problem-bank');
        $catalogResponse->assertOk();
        $catalogHtml = $catalogResponse->getContent();
        $this->assertStringContainsString('href="/backend/problem-bank"', $catalogHtml);
        $this->assertStringContainsString('href="/backend/bank-governance"', $catalogHtml);
        $this->assertStringContainsString('Catálogo', $catalogHtml);
        $this->assertStringContainsString('Organização', $catalogHtml);
        $this->assertMatchesRegularExpression('/href="\/backend\/problem-bank"[^>]*aria-current="page"/', $catalogHtml);
        $this->assertMatchesRegularExpression('/href="\/backend\/problem-bank" class="[^"]*bg-primary/', $catalogHtml);

        $governanceResponse = $this->actingAs($admin)->get('/backend/bank-governance');
        $governanceResponse->assertOk();
        $governanceHtml = $governanceResponse->getContent();
        $this->assertMatchesRegularExpression('/href="\/backend\/bank-governance"[^>]*aria-current="page"/', $governanceHtml);
        $this->assertMatchesRegularExpression('/href="\/backend\/problem-bank" class="[^"]*bg-primary/', $governanceHtml);
    }

    public function test_users_and_managed_accounts_share_tabs_and_keep_sidebar_active(): void
    {
        $admin = $this->createAdmin();

        $usersResponse = $this->actingAs($admin)->get('/backend/users');
        $usersResponse->assertOk();
        $usersHtml = $usersResponse->getContent();
        $this->assertStringContainsString('href="/backend/users"', $usersHtml);
        $this->assertStringContainsString('href="/backend/managed-accounts"', $usersHtml);
        $this->assertStringContainsString('Contas gerenciadas', $usersHtml);
        $this->assertMatchesRegularExpression('/href="\/backend\/users"[^>]*aria-current="page"/', $usersHtml);
        $this->assertMatchesRegularExpression('/href="\/backend\/users" class="[^"]*bg-primary/', $usersHtml);

        $managedResponse = $this->actingAs($admin)->get('/backend/managed-accounts');
        $managedResponse->assertOk();
        $managedHtml = $managedResponse->getContent();
        $this->assertMatchesRegularExpression('/href="\/backend\/managed-accounts"[^>]*aria-current="page"/', $managedHtml);
        $this->assertMatchesRegularExpression('/href="\/backend\/users" class="[^"]*bg-primary/', $managedHtml);
    }

    public function test_tools_page_no_longer_shows_moved_cards(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->get('/backend/tools');
        $response->assertOk();

        $html = $response->getContent();
        $this->assertStringNotContainsString('Organização do banco', $html);
        $this->assertStringNotContainsString('Contas gerenciadas', $html);
        $this->assertStringContainsString('Similaridade de código', $html);
    }

    public function test_contest_problems_page_title_and_links_from_contest_screens(): void
    {
        $admin = $this->createAdmin();
        $contest = Contest::factory()->create(['name' => 'Maratona Regional']);
        $practiceContest = Contest::factory()->create(['name' => 'Treino', 'is_practice' => true]);

        $configResponse = $this->actingAs($admin)->get('/backend/configurations');
        $configResponse->assertOk();
        $configResponse->assertSee('Problemas desta competição');
        $configResponse->assertSee('/backend/exercises?contest_id='.$contest->id);

        $editResponse = $this->actingAs($admin)->get("/backend/contest/{$contest->id}/edit");
        $editResponse->assertOk();
        $editResponse->assertSee('Problemas desta competição');
        $editResponse->assertSee('/backend/exercises?contest_id='.$contest->id);

        $problemsResponse = $this->actingAs($admin)->get("/backend/exercises?contest_id={$contest->id}");
        $problemsResponse->assertOk();
        $problemsResponse->assertSee('Problemas da competição');
        $problemsResponse->assertSee('Problemas em "Maratona Regional"', false);

        // Practice contest_id or invalid contest_id must fall back safely without error.
        $fallbackResponse = $this->actingAs($admin)->get("/backend/exercises?contest_id={$practiceContest->id}");
        $fallbackResponse->assertOk();
        $fallbackResponse->assertSee('Problemas em "Maratona Regional"', false);

        $invalidResponse = $this->actingAs($admin)->get('/backend/exercises?contest_id=999999');
        $invalidResponse->assertOk();
        $invalidResponse->assertSee('Problemas em "Maratona Regional"', false);
    }
}
