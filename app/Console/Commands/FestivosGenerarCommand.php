<?php

namespace App\Console\Commands;

use App\Services\FestivoService;
use Illuminate\Console\Command;

class FestivosGenerarCommand extends Command
{
    protected $signature = 'festivos:generar';

    protected $description = 'Genera (de forma idempotente) los festivos de Colombia de hoy a hoy + 1 año y limpia los que ya no aplican por cambio de ley.';

    public function handle(FestivoService $festivos): int
    {
        $resultado = $festivos->generar();

        $this->info(sprintf(
            'Festivos: %d creados, %d actualizados, %d borrados, %d conservados.',
            $resultado['creados'],
            $resultado['actualizados'],
            $resultado['borrados'],
            $resultado['conservados'],
        ));

        return self::SUCCESS;
    }
}
