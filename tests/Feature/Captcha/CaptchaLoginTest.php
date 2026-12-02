<?php

namespace Tests\Feature\Captcha;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CaptchaLoginTest extends TestCase
{
    use RefreshDatabase;

    private function crearPsicologa(): User
    {
        return User::factory()->create([
            'email' => 'psicologa@example.com',
            'telefono' => '600112233',
            'password' => bcrypt('ClaveSegura123'),
        ]);
    }

    private function activarCaptcha(): void
    {
        config([
            'captcha.enabled' => true,
            'captcha.site_key' => 'test-site-key',
            'captcha.secret_key' => 'test-secret-key',
        ]);
    }

    /** @return array<string, mixed> */
    private function datosLogin(array $overrides = []): array
    {
        return array_merge([
            'email' => 'psicologa@example.com',
            'password' => 'ClaveSegura123',
        ], $overrides);
    }

    public function test_con_el_modulo_desactivado_el_login_no_exige_token(): void
    {
        $this->crearPsicologa();

        $response = $this->post('/acceso-psicologa', $this->datosLogin());

        $response->assertRedirect('/panel-psicologa');
        $this->assertAuthenticated();
    }

    public function test_un_token_valido_permite_iniciar_sesion(): void
    {
        $this->crearPsicologa();
        $this->activarCaptcha();
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true], 200)]);

        $response = $this->post('/acceso-psicologa', $this->datosLogin(['captcha_token' => 'token-valido']));

        $response->assertRedirect('/panel-psicologa');
        $this->assertAuthenticated();
    }

    public function test_un_token_invalido_rechaza_el_login(): void
    {
        $this->crearPsicologa();
        $this->activarCaptcha();
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => false], 200)]);

        $response = $this->post('/acceso-psicologa', $this->datosLogin(['captcha_token' => 'token-invalido']));

        $response->assertSessionHasErrors('captcha_token');
        $this->assertGuest();
    }

    public function test_un_token_ausente_rechaza_el_login_con_el_modulo_activo(): void
    {
        $this->crearPsicologa();
        $this->activarCaptcha();
        Http::fake();

        $response = $this->post('/acceso-psicologa', $this->datosLogin());

        $response->assertSessionHasErrors('captcha_token');
        $this->assertGuest();
    }

    public function test_si_cloudflare_no_responde_no_bloquea_el_login(): void
    {
        $this->crearPsicologa();
        $this->activarCaptcha();
        Http::fake(function () {
            throw new ConnectionException('No se pudo conectar con Cloudflare.');
        });

        $response = $this->post('/acceso-psicologa', $this->datosLogin(['captcha_token' => 'token-cualquiera']));

        $response->assertRedirect('/panel-psicologa');
        $this->assertAuthenticated();
    }
}
