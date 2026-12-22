<?php

namespace App\Console\Commands;

use App\Services\Demo\DemoDataService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class DemoCargarCommand extends Command
{
    protected $signature = 'demo:cargar {--reset : Borra el contenido demo existente y lo recrea con fechas relativas a hoy} {--password= : Contraseña de acceso de la demo}';

    protected $description = 'Carga (o regenera) los datos ficticios de la instalación de demostración. Solo corre con APP_DEMO=true.';

    public function handle(DemoDataService $demo): int
    {
        if (!$demo->disponible()) {
            $this->error('APP_DEMO no vale "true": este comando se niega a ejecutarse para proteger datos reales.');

            return self::FAILURE;
        }

        $password = $this->option('password') ?: env('DEMO_PASSWORD') ?: $this->secret('Contraseña de acceso de la demo (no se mostrará)');

        $validador = Validator::make(['password' => $password], [
            'password' => ['required', Password::min(10)->numbers()->mixedCase()],
        ]);

        if ($validador->fails()) {
            $this->error('Contraseña inválida: ' . $validador->errors()->first('password'));

            return self::FAILURE;
        }

        $resultado = $demo->cargar($password, (bool) $this->option('reset'));

        if ($resultado['contenido_omitido']) {
            $this->warn('Ya existía contenido de demostración; no se duplicó. Usa --reset para regenerar fechas.');
        }

        $this->info('Demo cargada correctamente:');
        foreach (['pacientes', 'citas', 'historias', 'articulos', 'ingresos', 'gastos'] as $clave) {
            $this->line("  {$clave}: {$resultado[$clave]}");
        }

        return self::SUCCESS;
    }
}
