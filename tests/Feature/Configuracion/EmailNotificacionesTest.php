<?php

namespace Tests\Feature\Configuracion;

use App\Models\Setting;
use App\Models\User;
use App\Services\SmtpMailerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class EmailNotificacionesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guardar_limpia_los_espacios_de_la_contrasena_antes_de_cifrarla(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->put(route('dashboard.configuracion.email-notificaciones.update'), [
            'smtp_user' => 'psicologa@gmail.com',
            'smtp_password' => '  abcd efgh ijkl mnop  ',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $guardada = Setting::get('mail.smtp_password');
        $this->assertSame('abcdefghijklmnop', Crypt::decryptString($guardada));
    }

    public function test_guardar_fija_el_servidor_y_puerto_de_gmail_sin_pedirlos_en_el_formulario(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('dashboard.configuracion.email-notificaciones.update'), [
            'smtp_user' => 'psicologa@gmail.com',
        ]);

        $this->assertSame('smtp.gmail.com', Setting::get('mail.smtp_host'));
        $this->assertSame(587, Setting::get('mail.smtp_port'));
    }

    public function test_guardar_deriva_el_remitente_del_gmail_indicado(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('dashboard.configuracion.email-notificaciones.update'), [
            'smtp_user' => 'psicologa@gmail.com',
        ]);

        $this->assertSame('psicologa@gmail.com', Setting::get('mail.from_address'));
    }

    public function test_probar_rechaza_sin_gmail(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson(route('dashboard.configuracion.email-notificaciones.probar'), [
            'smtp_password' => 'abcdefghijklmnop',
        ]);

        $response->assertStatus(422);
        $response->assertJson(['ok' => false]);
    }

    public function test_probar_rechaza_sin_contrasena_cuando_no_hay_ninguna_guardada(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson(route('dashboard.configuracion.email-notificaciones.probar'), [
            'smtp_user' => 'psicologa@gmail.com',
        ]);

        $response->assertStatus(422);
        $response->assertJson(['ok' => false]);
    }

    public function test_probar_envia_con_la_contrasena_escrita_en_el_formulario(): void
    {
        $user = User::factory()->create();

        $this->mock(SmtpMailerService::class, function ($mock) {
            $mock->shouldReceive('enviarPrueba')
                ->once()
                ->with('psicologa@gmail.com', 'abcdefghijklmnop')
                ->andReturn(true);
        });

        $response = $this->actingAs($user)->postJson(route('dashboard.configuracion.email-notificaciones.probar'), [
            'smtp_user' => 'psicologa@gmail.com',
            'smtp_password' => 'abcd efgh ijkl mnop',
        ]);

        $response->assertOk();
        $response->assertJson(['ok' => true]);
    }

    public function test_probar_usa_la_contrasena_guardada_si_el_campo_llega_vacio(): void
    {
        $user = User::factory()->create();
        Setting::set('mail.smtp_password', Crypt::encryptString('abcdefghijklmnop'), 'mail');

        $this->mock(SmtpMailerService::class, function ($mock) {
            $mock->shouldReceive('enviarPrueba')
                ->once()
                ->with('psicologa@gmail.com', 'abcdefghijklmnop')
                ->andReturn(true);
        });

        $response = $this->actingAs($user)->postJson(route('dashboard.configuracion.email-notificaciones.probar'), [
            'smtp_user' => 'psicologa@gmail.com',
        ]);

        $response->assertOk();
        $response->assertJson(['ok' => true]);
    }

    public function test_probar_devuelve_error_claro_cuando_el_envio_falla(): void
    {
        $user = User::factory()->create();

        $this->mock(SmtpMailerService::class, function ($mock) {
            $mock->shouldReceive('enviarPrueba')->andReturn(false);
        });

        $response = $this->actingAs($user)->postJson(route('dashboard.configuracion.email-notificaciones.probar'), [
            'smtp_user' => 'psicologa@gmail.com',
            'smtp_password' => 'abcdefghijklmnop',
        ]);

        $response->assertOk();
        $response->assertJson(['ok' => false]);
        $this->assertNotEmpty($response->json('error'));
    }

    public function test_probar_requiere_sesion_iniciada(): void
    {
        $response = $this->postJson(route('dashboard.configuracion.email-notificaciones.probar'), [
            'smtp_user' => 'psicologa@gmail.com',
            'smtp_password' => 'abcdefghijklmnop',
        ]);

        $response->assertUnauthorized();
    }
}
