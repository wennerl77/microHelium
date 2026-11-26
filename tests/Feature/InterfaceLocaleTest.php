<?php

namespace Tests\Feature;

use App\Support\InterfaceLocale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InterfaceLocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_default_locale_is_portuguese(): void
    {
        $this->assertSame('pt_BR', config('app.locale'));
        $this->assertSame('pt_BR', config('app.fallback_locale'));
        $this->assertSame(['pt_BR' => 'Português'], config('app.supported_locales'));
        $this->assertSame('pt-BR', InterfaceLocale::htmlLang());

        $this->get('/login')
            ->assertOk()
            ->assertSee('<html lang="pt-BR"', false)
            ->assertSee('Bem-vindo de volta!');
    }

    public function test_locale_switcher_is_absent_from_auth_and_app_layouts(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertDontSee('name="locale"', false)
            ->assertDontSee('Idioma');

        $team = $this->createTestUser(['user_type' => 'team']);

        $this->actingAs($team)->get('/home')
            ->assertOk()
            ->assertDontSee('name="locale"', false)
            ->assertDontSee('aria-label="Idioma"', false);
    }

    public function test_post_locale_route_no_longer_exists(): void
    {
        $response = $this->post('/locale', ['locale' => 'pt_BR']);

        $this->assertContains($response->status(), [404, 405]);
    }

    public function test_legacy_session_with_spanish_locale_renders_in_portuguese(): void
    {
        $this->withSession(['locale' => 'es'])->get('/login')
            ->assertOk()
            ->assertSee('<html lang="pt-BR"', false)
            ->assertSee('Bem-vindo de volta!')
            ->assertDontSee('¡Bienvenido de nuevo!');

        $this->withSession(['locale' => 'es'])->from('/login')
            ->post('/login', ['email' => 'nobody@example.com', 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => 'Credenciais invalidas.']);
    }

    public function test_frontend_catalog_returns_empty_and_layouts_render_i18n_catalog_cleanly(): void
    {
        $this->assertSame([], InterfaceLocale::frontendCatalog());
        $this->assertSame([], InterfaceLocale::frontendCatalog('pt_BR'));

        $this->get('/login')
            ->assertOk()
            ->assertSee('<script type="application/json" id="i18n-catalog"', false)
            ->assertSee('>{}</script>', false);

        $team = $this->createTestUser(['user_type' => 'team']);

        $this->actingAs($team)->get('/home')
            ->assertOk()
            ->assertSee('<script type="application/json" id="i18n-catalog"', false)
            ->assertSee('>{}</script>', false);

        $this->get('/rota-inexistente-para-testar-layout-de-erro')
            ->assertNotFound()
            ->assertSee('<html lang="pt-BR"', false)
            ->assertSee('<script type="application/json" id="i18n-catalog"', false)
            ->assertSee('>{}</script>', false);
    }
}
