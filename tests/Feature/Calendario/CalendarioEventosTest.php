<?php

namespace Tests\Feature\Calendario;

use App\Models\Cita;
use App\Models\Evento;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarioEventosTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_vista_dia_devuelve_la_cita_y_los_eventos_extra_del_dia_exacto(): void
    {
        $user = User::factory()->create();
        $dia = Carbon::parse('2026-12-17');

        $cita = Cita::create([
            'nombre_provisional' => 'Paciente de prueba',
            'telefono_provisional' => '600111222',
            'modalidad' => 'presencial',
            'fecha_inicio' => $dia->copy()->setTime(10, 0),
            'fecha_fin' => $dia->copy()->setTime(10, 50),
            'estado' => 'confirmada',
        ]);

        $eventoUnDia = Evento::create([
            'titulo' => 'Evento de un día',
            'fecha_inicio' => $dia->copy()->setTime(14, 0),
            'fecha_fin' => $dia->copy()->setTime(15, 0),
            'color' => '#9b59b6',
        ]);

        $eventoVariosDias = Evento::create([
            'titulo' => 'Evento de varios días',
            'fecha_inicio' => $dia->copy()->setTime(9, 0),
            'fecha_fin' => $dia->copy()->addDays(2)->setTime(18, 0),
            'color' => '#3498db',
        ]);

        $response = $this->actingAs($user)->getJson(route('dashboard.calendario.eventos', [
            'start' => $dia->toDateString(),
            'end' => $dia->toDateString(),
        ]));

        $response->assertOk();
        $guids = collect($response->json())->pluck('guid');

        $this->assertTrue($guids->contains((string) $cita->id));
        $this->assertTrue($guids->contains('evt-' . $eventoUnDia->id));
        $this->assertTrue($guids->contains('evt-' . $eventoVariosDias->id));

        foreach ($response->json() as $evento) {
            if ($evento['guid'] === (string) $cita->id || $evento['guid'] === 'evt-' . $eventoUnDia->id) {
                $this->assertSame($dia->toDateString(), $evento['date']);
            }
        }
    }
}
