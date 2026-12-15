<?php

namespace Tests\Unit\Models;

use App\Models\Cita;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CitaWhatsappAccionTest extends TestCase
{
    use RefreshDatabase;

    private function crearCita(string $estado): Cita
    {
        $inicio = Carbon::now()->addDays(3)->setTime(10, 0);

        return Cita::create([
            'nombre_provisional' => 'Paciente de prueba',
            'telefono_provisional' => '600111222',
            'modalidad' => 'presencial',
            'fecha_inicio' => $inicio,
            'fecha_fin' => $inicio->copy()->addMinutes(50),
            'estado' => $estado,
        ]);
    }

    public function test_por_reprogramar_solo_ofrece_avisar_por_whatsapp(): void
    {
        $cita = $this->crearCita('por_reprogramar');

        $accion = $cita->whatsapp_accion;

        $this->assertNotNull($accion);
        $this->assertSame('Avisar por WhatsApp', $accion['texto']);
        $this->assertStringContainsString('wa.me/600111222', $accion['url']);
    }

    public function test_pendiente_solo_ofrece_confirmar_cita_por_whatsapp(): void
    {
        $cita = $this->crearCita('pendiente');

        $accion = $cita->whatsapp_accion;

        $this->assertNotNull($accion);
        $this->assertSame('Confirmar cita por WhatsApp', $accion['texto']);
        $this->assertStringContainsString('wa.me/600111222', $accion['url']);
    }

    #[DataProvider('estadosSinBoton')]
    public function test_otros_estados_no_ofrecen_ningun_boton(string $estado): void
    {
        $cita = $this->crearCita($estado);

        $this->assertNull($cita->whatsapp_accion);
    }

    public static function estadosSinBoton(): array
    {
        return [
            'confirmada' => ['confirmada'],
            'realizada' => ['realizada'],
            'no_asistio' => ['no_asistio'],
            'cancelada' => ['cancelada'],
        ];
    }
}
