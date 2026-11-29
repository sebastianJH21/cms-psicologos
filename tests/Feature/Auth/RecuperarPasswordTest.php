<?php

namespace Tests\Feature\Auth;

use App\Models\PasswordResetToken;
use App\Models\User;
use App\Services\SmtpMailerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RecuperarPasswordTest extends TestCase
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

    private function mockearMailerDisponible(): void
    {
        $this->mock(SmtpMailerService::class, function ($mock) {
            $mock->shouldReceive('disponible')->andReturn(true);
            $mock->shouldReceive('enviar')->andReturn(true);
        });
    }

    public function test_sin_mail_configurado_avisa_en_vez_de_fallar_en_silencio(): void
    {
        $this->crearPsicologa();

        $this->mock(SmtpMailerService::class, function ($mock) {
            $mock->shouldReceive('disponible')->andReturn(false);
        });

        $response = $this->post('/recuperar-pwd', ['email' => 'psicologa@example.com']);

        $response->assertSessionHasErrors('email');
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'psicologa@example.com']);
    }

    public function test_solicitar_codigo_crea_token_hasheado_con_expiracion(): void
    {
        $this->crearPsicologa();
        $this->mockearMailerDisponible();

        $response = $this->post('/recuperar-pwd', ['email' => 'psicologa@example.com']);

        $response->assertRedirect(route('recuperar-pwd.verificar.show'));

        $token = PasswordResetToken::find('psicologa@example.com');
        $this->assertNotNull($token);
        $this->assertNotNull($token->expires_at);
        $this->assertTrue($token->expires_at->isFuture());
        $this->assertSame(0, $token->intentos);
    }

    public function test_verificar_con_codigo_correcto_permite_llegar_al_paso_3(): void
    {
        $this->crearPsicologa();
        $this->mockearMailerDisponible();

        $this->post('/recuperar-pwd', ['email' => 'psicologa@example.com']);

        PasswordResetToken::where('email', 'psicologa@example.com')->update([
            'token' => Hash::make('123456'),
        ]);

        $response = $this->post('/recuperar-pwd/verificar', ['codigo' => '123456']);

        $response->assertRedirect(route('recuperar-pwd.nueva.show'));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'psicologa@example.com']);
    }

    public function test_verificar_con_codigo_incorrecto_incrementa_intentos(): void
    {
        $this->crearPsicologa();
        $this->mockearMailerDisponible();

        $this->post('/recuperar-pwd', ['email' => 'psicologa@example.com']);

        $response = $this->post('/recuperar-pwd/verificar', ['codigo' => '000000']);

        $response->assertSessionHasErrors('codigo');
        $this->assertSame(1, PasswordResetToken::find('psicologa@example.com')->intentos);
    }

    public function test_codigo_se_bloquea_tras_cinco_intentos_fallidos(): void
    {
        $this->crearPsicologa();
        $this->mockearMailerDisponible();

        $this->post('/recuperar-pwd', ['email' => 'psicologa@example.com']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/recuperar-pwd/verificar', ['codigo' => '000000']);
        }

        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'psicologa@example.com']);
    }

    public function test_codigo_expirado_no_se_puede_verificar(): void
    {
        $this->crearPsicologa();
        $this->mockearMailerDisponible();

        $this->post('/recuperar-pwd', ['email' => 'psicologa@example.com']);

        PasswordResetToken::where('email', 'psicologa@example.com')->update([
            'token' => Hash::make('123456'),
            'expires_at' => now()->subMinute(),
        ]);

        $response = $this->post('/recuperar-pwd/verificar', ['codigo' => '123456']);

        $response->assertRedirect(route('recuperar-pwd.show'));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'psicologa@example.com']);
    }

    public function test_no_se_puede_entrar_al_paso_3_sin_haber_verificado(): void
    {
        $response = $this->get('/recuperar-pwd/nueva-contrasena');

        $response->assertRedirect(route('recuperar-pwd.show'));
    }

    public function test_flujo_completo_actualiza_la_contrasena(): void
    {
        $usuario = $this->crearPsicologa();
        $this->mockearMailerDisponible();

        $this->post('/recuperar-pwd', ['email' => 'psicologa@example.com']);
        PasswordResetToken::where('email', 'psicologa@example.com')->update([
            'token' => Hash::make('654321'),
        ]);
        $this->post('/recuperar-pwd/verificar', ['codigo' => '654321']);

        $response = $this->post('/recuperar-pwd/nueva-contrasena', [
            'password' => 'NuevaClave123',
            'password_confirmation' => 'NuevaClave123',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('NuevaClave123', $usuario->refresh()->password));
    }

    public function test_el_rate_limit_bloquea_demasiadas_solicitudes(): void
    {
        $this->crearPsicologa();
        $this->mockearMailerDisponible();

        for ($i = 0; $i < 3; $i++) {
            $this->post('/recuperar-pwd', ['email' => 'psicologa@example.com']);
        }

        $response = $this->post('/recuperar-pwd', ['email' => 'psicologa@example.com']);

        $response->assertSessionHasErrors('email');
    }
}
