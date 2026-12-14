<?php

namespace Tests\Feature\Pacientes;

use App\Models\Disponibilidad;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VistaReservaRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_pagina_publica_de_reserva_renderiza_el_selector_de_prefijo_en_todos_los_temas(): void
    {
        Disponibilidad::create(['modalidad' => 'online', 'dia_semana' => 1, 'hora_inicio' => '09:00', 'hora_fin' => '14:00', 'activa' => true]);

        $temas = ['tema-base', 'tema-aurora', 'tema-bold', 'tema-clinica', 'tema-minimal', 'tema-modern', 'tema-natural', 'tema-organico', 'tema-sage', 'tema-violeta', 'tema-warm'];

        foreach ($temas as $tema) {
            Setting::set('active_theme', $tema, 'tema');

            $response = $this->get('/');

            $response->assertOk();
            $response->assertSee('id="cita-prefijo"', false);
        }
    }
}
