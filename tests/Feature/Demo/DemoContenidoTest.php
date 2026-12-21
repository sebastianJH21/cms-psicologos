<?php

namespace Tests\Feature\Demo;

use App\Models\Cita;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoContenidoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        config(['app.demo' => true]);
        Artisan::call('demo:cargar', ['--password' => 'DemoClave2026']);
    }

    public function test_paginas_publicas_muestran_contenido_de_la_demo(): void
    {
        $this->get('/')->assertOk()->assertSee('Sebastian Jimenez', false);
        $this->followingRedirects()->get(route('public.servicios'))->assertOk()->assertSee('Terapia individual', false);
        $this->followingRedirects()->get(route('public.blog'))->assertOk()->assertDontSee('No hay artículos', false);
        $this->followingRedirects()->get(route('public.faq'))->assertOk()->assertSee('¿Cuánto dura una sesión?', false);
        $this->followingRedirects()->get(route('public.cita'))->assertOk();
    }

    public function test_panel_muestra_contenido_de_la_demo(): void
    {
        $psicologa = User::first();

        $this->actingAs($psicologa)->get(route('dashboard.home'))->assertOk();
        $this->actingAs($psicologa)->get(route('dashboard.citas.index'))->assertOk()->assertDontSee('No hay citas', false);
        $this->actingAs($psicologa)->get(route('dashboard.calendario.index'))->assertOk();
        $this->actingAs($psicologa)->get(route('dashboard.facturacion.index'))->assertOk();
        $this->actingAs($psicologa)->get(route('dashboard.historias.index'))->assertOk()->assertDontSee('No hay historias', false);
    }

    public function test_el_mes_actual_tiene_citas_pagadas_para_la_grafica_de_facturacion(): void
    {
        $citasPagadasEsteMes = Cita::where('es_demo', true)
            ->where('pagado', true)
            ->whereBetween('fecha_inicio', [now()->startOfMonth(), now()->endOfMonth()])
            ->count();

        $this->assertGreaterThan(0, $citasPagadasEsteMes);
    }
}
