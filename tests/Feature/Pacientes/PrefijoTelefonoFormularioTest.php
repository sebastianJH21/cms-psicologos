<?php

namespace Tests\Feature\Pacientes;

use App\Models\Paciente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrefijoTelefonoFormularioTest extends TestCase
{
    use RefreshDatabase;

    public function test_crear_paciente_combina_prefijo_y_numero_local(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('dashboard.pacientes.store'), [
            'nombre' => 'Ana',
            'prefijo' => '+57',
            'telefono' => '600112233',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('pacientes', ['telefono' => '57600112233']);
    }

    public function test_no_permite_duplicar_el_telefono_combinado(): void
    {
        $user = User::factory()->create();
        Paciente::create(['nombre' => 'Ana', 'telefono' => '57600112233', 'origen' => 'manual']);

        $response = $this->actingAs($user)->post(route('dashboard.pacientes.store'), [
            'nombre' => 'Otra',
            'prefijo' => '+57',
            'telefono' => '600112233',
        ]);

        $response->assertSessionHasErrors('telefono');
    }
}
