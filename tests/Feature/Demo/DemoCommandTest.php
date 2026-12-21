<?php

namespace Tests\Feature\Demo;

use App\Models\Cita;
use App\Models\Paciente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoCommandTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'DemoClave2026';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_se_niega_sin_app_demo_true(): void
    {
        config(['app.demo' => false]);

        $codigo = Artisan::call('demo:cargar', ['--password' => self::PASSWORD]);

        $this->assertSame(1, $codigo);
        $this->assertSame(0, Paciente::count());
    }

    public function test_carga_contenido_de_demostracion(): void
    {
        config(['app.demo' => true]);

        $codigo = Artisan::call('demo:cargar', ['--password' => self::PASSWORD]);

        $this->assertSame(0, $codigo);
        $this->assertGreaterThan(0, Paciente::where('es_demo', true)->count());
        $this->assertGreaterThan(0, Cita::where('es_demo', true)->count());
        $this->assertTrue(Cita::where('es_demo', true)->where('estado', 'por_reprogramar')->exists());
    }

    public function test_segunda_ejecucion_no_duplica(): void
    {
        config(['app.demo' => true]);

        Artisan::call('demo:cargar', ['--password' => self::PASSWORD]);
        $pacientesAntes = Paciente::where('es_demo', true)->count();
        $citasAntes = Cita::where('es_demo', true)->count();

        Artisan::call('demo:cargar', ['--password' => self::PASSWORD]);

        $this->assertSame($pacientesAntes, Paciente::where('es_demo', true)->count());
        $this->assertSame($citasAntes, Cita::where('es_demo', true)->count());
    }

    public function test_reset_regenera_fechas_relativas_a_hoy(): void
    {
        config(['app.demo' => true]);

        Artisan::call('demo:cargar', ['--password' => self::PASSWORD]);
        Artisan::call('demo:cargar', ['--password' => self::PASSWORD, '--reset' => true]);

        $masReciente = Cita::where('es_demo', true)->orderByDesc('created_at')->first();
        $this->assertNotNull($masReciente);
        $this->assertTrue($masReciente->created_at->greaterThan(now()->subMinute()));
    }

    public function test_borrar_elimina_todo_el_contenido_demo(): void
    {
        config(['app.demo' => true]);

        Artisan::call('demo:cargar', ['--password' => self::PASSWORD]);
        $codigo = Artisan::call('demo:borrar', ['--force' => true]);

        $this->assertSame(0, $codigo);
        $this->assertSame(0, Paciente::where('es_demo', true)->count());
        $this->assertSame(0, Cita::where('es_demo', true)->count());
    }

    public function test_borrar_se_niega_sin_app_demo_true(): void
    {
        config(['app.demo' => true]);
        Artisan::call('demo:cargar', ['--password' => self::PASSWORD]);

        config(['app.demo' => false]);
        $codigo = Artisan::call('demo:borrar', ['--force' => true]);

        $this->assertSame(1, $codigo);
        $this->assertGreaterThan(0, Paciente::where('es_demo', true)->count());
    }
}
