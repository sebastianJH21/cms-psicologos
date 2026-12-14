<?php

namespace Tests\Feature\Pacientes;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SelectorPrefijoRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_alta_de_paciente_usa_el_componente_selector_de_prefijo(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('dashboard.pacientes.create'));

        $response->assertOk();
        $response->assertSee('data-selector-prefijo', false);
        $response->assertSee('name="prefijo"', false);
        $response->assertSee('value="+57"', false);
        $response->assertDontSee('<select id="prefijo"', false);
    }

    public function test_la_cita_manual_usa_el_componente_selector_de_prefijo(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('dashboard.citas.create'));

        $response->assertOk();
        $response->assertSee('data-selector-prefijo', false);
        $response->assertSee('name="prefijo_provisional"', false);
        $response->assertDontSee('<select id="prefijo_provisional"', false);
    }
}
