<?php

namespace Tests\Feature\Pacientes;

use App\Models\Paciente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuscarTelefonoTest extends TestCase
{
    use RefreshDatabase;

    public function test_encuentra_al_paciente_buscando_con_o_sin_prefijo(): void
    {
        $user = User::factory()->create();
        Paciente::create([
            'nombre' => 'Ana',
            'apellidos' => 'Ejemplo',
            'telefono' => '57600112233',
            'origen' => 'manual',
        ]);

        $conPrefijo = $this->actingAs($user)->getJson(route('dashboard.pacientes.buscar', ['q' => '+57 600 11 22 33']));
        $sinPrefijo = $this->actingAs($user)->getJson(route('dashboard.pacientes.buscar', ['q' => '600112233']));

        $conPrefijo->assertOk()->assertJsonCount(1);
        $sinPrefijo->assertOk()->assertJsonCount(1);
    }
}
