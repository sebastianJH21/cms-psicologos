<?php

namespace Tests\Feature\Console;

use App\Models\Paciente;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MigrarPrefijoTelefonoPacientesTest extends TestCase
{
    use RefreshDatabase;

    private function insertarLegado(string $nombre, string $telefono): int
    {
        return DB::table('pacientes')->insertGetId([
            'nombre' => $nombre,
            'telefono' => $telefono,
            'origen' => 'manual',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_aplica_el_prefijo_por_defecto_a_los_numeros_sin_prefijo(): void
    {
        Setting::set('telefono.prefijo_pais_defecto', '+57', 'telefono');
        $sinPrefijoId = $this->insertarLegado('Ana', '600112233');
        $conPrefijoId = $this->insertarLegado('Luis', '+34700112233');

        $this->artisan('pacientes:migrar-prefijo-telefono')
            ->expectsOutputToContain('Teléfonos actualizados con el prefijo +57: 2')
            ->assertExitCode(0);

        $this->assertSame('57600112233', DB::table('pacientes')->find($sinPrefijoId)->telefono);
        $this->assertSame('34700112233', DB::table('pacientes')->find($conPrefijoId)->telefono);
    }

    public function test_detecta_duplicados_tras_normalizar_sin_fusionarlos(): void
    {
        Setting::set('telefono.prefijo_pais_defecto', '+57', 'telefono');
        $unoId = $this->insertarLegado('Ana', '600112233');
        $dosId = $this->insertarLegado('Otra Ana', '+57600112233');

        $this->artisan('pacientes:migrar-prefijo-telefono')
            ->expectsOutputToContain('Duplicados detectados')
            ->assertExitCode(0);

        $this->assertSame('600112233', DB::table('pacientes')->find($unoId)->telefono);
        $this->assertSame('+57600112233', DB::table('pacientes')->find($dosId)->telefono);
        $this->assertDatabaseCount('pacientes', 2);
    }

    public function test_guarda_una_copia_de_seguridad_antes_de_migrar(): void
    {
        Paciente::create(['nombre' => 'Ana', 'telefono' => '600112233', 'origen' => 'manual']);

        $this->artisan('pacientes:migrar-prefijo-telefono')->assertExitCode(0);

        $archivos = glob(storage_path('app/backups/pacientes_telefono_*.json'));
        $this->assertNotEmpty($archivos);
    }
}
