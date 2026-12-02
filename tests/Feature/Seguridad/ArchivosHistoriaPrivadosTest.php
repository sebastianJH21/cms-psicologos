<?php

namespace Tests\Feature\Seguridad;

use App\Models\Historia;
use App\Models\HistoriaArchivo;
use App\Models\Paciente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArchivosHistoriaPrivadosTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_adjunto_de_una_historia_no_se_sirve_sin_sesion(): void
    {
        Storage::fake('local');

        $paciente = Paciente::create([
            'nombre' => 'Paciente de prueba',
            'telefono' => '600000000',
        ]);

        $historia = Historia::create([
            'paciente_id' => $paciente->id,
            'fecha_sesion' => now()->toDateString(),
            'titulo' => 'Sesion de prueba',
            'contenido' => 'Contenido confidencial de la sesion.',
        ]);

        $contenidoSecreto = 'contenido-confidencial-del-paciente';
        $ruta = 'historias/' . $historia->id . '/adjunto.txt';
        Storage::disk('local')->put($ruta, $contenidoSecreto);

        $archivo = HistoriaArchivo::create([
            'historia_id' => $historia->id,
            'nombre_original' => 'adjunto.txt',
            'ruta' => $ruta,
            'tipo' => 'pdf',
            'mime_type' => 'text/plain',
            'tamanio' => strlen($contenidoSecreto),
        ]);

        $response = $this->get(route('dashboard.pacientes.historias.archivos.show', [
            'paciente' => $paciente->id,
            'historia' => $historia->id,
            'archivo' => $archivo->id,
        ]));

        $response->assertRedirect('/acceso-psicologa');
        $this->assertStringNotContainsString($contenidoSecreto, $response->getContent() ?: '');
        $this->assertGuest();
    }
}
