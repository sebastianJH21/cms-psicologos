<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Support\PaisesTelefono;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class MigrarPrefijoTelefonoPacientes extends Command
{
    protected $signature = 'pacientes:migrar-prefijo-telefono';

    protected $description = 'Aplica el prefijo de país por defecto a los teléfonos de pacientes que no lo tienen, tras hacer una copia de seguridad';

    public function handle(): int
    {
        $prefijoDefecto = Setting::get('telefono.prefijo_pais_defecto', PaisesTelefono::PREFIJO_DEFECTO);
        $prefijoDigitos = ltrim($prefijoDefecto, '+');

        $pacientes = DB::table('pacientes')->get(['id', 'nombre', 'apellidos', 'telefono']);

        $this->hacerCopiaSeguridad($pacientes);

        $nuevos = [];
        foreach ($pacientes as $paciente) {
            $actual = (string) $paciente->telefono;
            $nuevos[$paciente->id] = str_starts_with($actual, '+')
                ? ltrim($actual, '+')
                : $prefijoDigitos . $actual;
        }

        $duplicados = $this->detectarDuplicados($pacientes, $nuevos);
        $idsEnDuplicado = $duplicados->flatten(1)->pluck('id')->flip();

        $cambiados = 0;
        foreach ($pacientes as $paciente) {
            $nuevo = $nuevos[$paciente->id];
            if ($nuevo !== (string) $paciente->telefono && !$idsEnDuplicado->has($paciente->id)) {
                DB::table('pacientes')->where('id', $paciente->id)->update(['telefono' => $nuevo]);
                $cambiados++;
            }
        }

        $this->info("Pacientes procesados: {$pacientes->count()}");
        $this->info("Teléfonos actualizados con el prefijo +{$prefijoDigitos}: {$cambiados}");

        if ($duplicados->isNotEmpty()) {
            $this->warn('Duplicados detectados tras normalizar (no se fusionaron):');
            foreach ($duplicados as $telefono => $grupo) {
                $nombres = $grupo->map(fn ($p) => "#{$p->id} {$p->nombre} {$p->apellidos}")->implode(', ');
                $this->warn("  +{$telefono}: {$nombres}");
            }
        } else {
            $this->info('No se detectaron duplicados.');
        }

        return self::SUCCESS;
    }

    private function hacerCopiaSeguridad(\Illuminate\Support\Collection $pacientes): void
    {
        $ruta = storage_path('app/backups');
        if (!is_dir($ruta)) {
            mkdir($ruta, 0755, true);
        }

        $archivo = $ruta . '/pacientes_telefono_' . now()->format('Y_m_d_His') . '.json';
        file_put_contents($archivo, $pacientes->toJson(JSON_PRETTY_PRINT));

        $this->info("Copia de seguridad guardada en: {$archivo}");
    }

    private function detectarDuplicados(\Illuminate\Support\Collection $pacientes, array $nuevos): \Illuminate\Support\Collection
    {
        return $pacientes
            ->groupBy(fn ($p) => $nuevos[$p->id])
            ->filter(fn ($grupo) => $grupo->count() > 1);
    }
}
