<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class LoginTest extends TestCase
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

    private function cookieDeSesion(TestResponse $response)
    {
        foreach ($response->headers->getCookies() as $cookie) {
            if ($cookie->getName() === config('session.cookie')) {
                return $cookie;
            }
        }

        return null;
    }

    public function test_exige_los_dos_campos(): void
    {
        $response = $this->post('/acceso-psicologa', []);

        $response->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest();
    }

    public function test_login_correcto_con_email_y_password(): void
    {
        $this->crearPsicologa();

        $response = $this->post('/acceso-psicologa', [
            'email' => 'psicologa@example.com',
            'password' => 'ClaveSegura123',
        ]);

        $response->assertRedirect('/panel-psicologa');
        $this->assertAuthenticated();
    }

    public function test_password_incorrecta_da_error_generico(): void
    {
        $this->crearPsicologa();

        $response = $this->post('/acceso-psicologa', [
            'email' => 'psicologa@example.com',
            'password' => 'clave-equivocada',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_bloquea_tras_varios_intentos_fallidos(): void
    {
        $this->crearPsicologa();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/acceso-psicologa', [
                'email' => 'psicologa@example.com',
                'password' => 'clave-incorrecta',
            ]);
        }

        $response = $this->post('/acceso-psicologa', [
            'email' => 'psicologa@example.com',
            'password' => 'ClaveSegura123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_logout_invalida_la_sesion(): void
    {
        $user = $this->crearPsicologa();

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect('/acceso-psicologa');
        $this->assertGuest();
    }

    public function test_sin_recordarme_la_cookie_de_sesion_se_pierde_al_cerrar_el_navegador(): void
    {
        $this->crearPsicologa();

        $response = $this->post('/acceso-psicologa', [
            'email' => 'psicologa@example.com',
            'password' => 'ClaveSegura123',
        ]);

        $cookie = $this->cookieDeSesion($response);

        $this->assertNotNull($cookie);
        $this->assertSame(0, $cookie->getExpiresTime());
    }

    public function test_con_recordarme_la_cookie_de_sesion_persiste(): void
    {
        $this->crearPsicologa();

        $response = $this->post('/acceso-psicologa', [
            'email' => 'psicologa@example.com',
            'password' => 'ClaveSegura123',
            'remember' => '1',
        ]);

        $cookie = $this->cookieDeSesion($response);

        $this->assertNotNull($cookie);
        $this->assertGreaterThan(time(), $cookie->getExpiresTime());
        $this->assertLessThanOrEqual(time() + config('session.lifetime') * 60 + 5, $cookie->getExpiresTime());
    }

    public function test_con_recordarme_la_persistencia_se_mantiene_en_peticiones_siguientes(): void
    {
        $user = $this->crearPsicologa();

        $this->post('/acceso-psicologa', [
            'email' => 'psicologa@example.com',
            'password' => 'ClaveSegura123',
            'remember' => '1',
        ]);

        $response = $this->actingAs($user)->withSession(['recordar_sesion' => true])->get('/panel-psicologa');

        $cookie = $this->cookieDeSesion($response);

        $this->assertNotNull($cookie);
        $this->assertGreaterThan(time(), $cookie->getExpiresTime());
    }

    public function test_no_crea_la_cookie_de_recordar_me_de_laravel_de_larga_duracion(): void
    {
        $this->crearPsicologa();

        $response = $this->post('/acceso-psicologa', [
            'email' => 'psicologa@example.com',
            'password' => 'ClaveSegura123',
            'remember' => '1',
        ]);

        $nombresCookies = array_map(fn ($c) => $c->getName(), $response->headers->getCookies());
        $tieneCookieRememberMe = array_filter($nombresCookies, fn ($n) => str_starts_with($n, 'remember_web_'));

        $this->assertEmpty($tieneCookieRememberMe);
    }
}
