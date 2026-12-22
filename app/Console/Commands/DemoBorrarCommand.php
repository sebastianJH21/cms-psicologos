<?php

namespace App\Console\Commands;

use App\Services\Demo\DemoDataService;
use Illuminate\Console\Command;

class DemoBorrarCommand extends Command
{
    protected $signature = 'demo:borrar {--force : No pedir confirmación}';

    protected $description = 'Borra todo el contenido ficticio de la instalación de demostración. Solo corre con APP_DEMO=true.';

    public function handle(DemoDataService $demo): int
    {
        if (!$demo->disponible()) {
            $this->error('APP_DEMO no vale "true": este comando se niega a ejecutarse para proteger datos reales.');

            return self::FAILURE;
        }

        if (!$this->option('force') && !$this->confirm('¿Borrar todo el contenido de demostración (pacientes, citas, historias, blog, facturación, etc.)?')) {
            $this->warn('Cancelado, no se borró nada.');

            return self::SUCCESS;
        }

        $resultado = $demo->borrar();

        $this->info('Contenido de demostración borrado:');
        foreach ($resultado as $clave => $cantidad) {
            $this->line("  {$clave}: {$cantidad}");
        }

        return self::SUCCESS;
    }
}
