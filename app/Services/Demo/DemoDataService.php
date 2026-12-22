<?php

namespace App\Services\Demo;

use App\Models\Articulo;
use App\Models\CategoriaBlog;
use App\Models\Cita;
use App\Models\Evento;
use App\Models\Faq;
use App\Models\Gasto;
use App\Models\Historia;
use App\Models\IngresoManual;
use App\Models\Paciente;
use App\Models\PeriodoVacaciones;
use App\Models\PlanPrecio;
use App\Models\Servicio;
use App\Models\Terapia;
use App\Services\InstallerService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Orquesta la carga y el borrado de la instalación de demostración. Guarda
 * tras `config('app.demo') === true` (ver config/app.php); los comandos
 * artisan son los únicos llamadores.
 */
class DemoDataService
{
    public function __construct(
        private DemoContenidoPublico $contenidoPublico,
        private DemoPacientesYCitas $pacientesYCitas,
        private DemoFacturacionDemo $facturacion,
        private InstallerService $instalador,
    ) {
    }

    public function disponible(): bool
    {
        return config('app.demo') === true;
    }

    public function yaExisteContenido(): bool
    {
        return Paciente::where('es_demo', true)->exists();
    }

    public function cargar(string $password, bool $reset): array
    {
        return DB::transaction(function () use ($password, $reset) {
            if ($reset) {
                $this->borrarContenido();
            }

            $this->contenidoPublico->sembrarUsuarioYPerfil($password);
            $this->contenidoPublico->sembrarAjustes();
            Artisan::call('festivos:generar');

            $contenidoOmitido = !$reset && $this->yaExisteContenido();

            if (!$contenidoOmitido) {
                $this->contenidoPublico->sembrarServiciosTerapiasPlanesFaqs();
                $this->contenidoPublico->sembrarBlog();

                $pacientes = $this->pacientesYCitas->sembrarPacientes();
                $this->pacientesYCitas->sembrarDisponibilidadYVacaciones();
                $this->pacientesYCitas->sembrarCitasYReprogramacion($pacientes);
                $this->pacientesYCitas->sembrarHistorias($pacientes);

                $this->facturacion->sembrar();
            }

            if (!$this->instalador->isInstalled()) {
                $this->instalador->markInstalled();
            }

            return $this->contar() + ['contenido_omitido' => $contenidoOmitido];
        });
    }

    public function borrar(): array
    {
        return DB::transaction(fn () => $this->borrarContenido());
    }

    private function borrarContenido(): array
    {
        $citas = Cita::withTrashed()->where('es_demo', true)->forceDelete();
        $historias = Historia::withTrashed()->where('es_demo', true)->count();
        $pacientes = Paciente::withTrashed()->where('es_demo', true)->forceDelete();
        $articulos = Articulo::withTrashed()->where('es_demo', true)->forceDelete();

        return [
            'citas' => $citas,
            'pacientes' => $pacientes,
            'historias' => $historias,
            'articulos' => $articulos,
            'categorias' => CategoriaBlog::where('es_demo', true)->delete(),
            'faqs' => Faq::where('es_demo', true)->delete(),
            'servicios' => Servicio::where('es_demo', true)->delete(),
            'terapias' => Terapia::where('es_demo', true)->delete(),
            'planes' => PlanPrecio::where('es_demo', true)->delete(),
            'gastos' => Gasto::where('es_demo', true)->delete(),
            'ingresos' => IngresoManual::where('es_demo', true)->delete(),
            'eventos' => Evento::where('es_demo', true)->delete(),
            'periodos' => PeriodoVacaciones::where('es_demo', true)->delete(),
        ];
    }

    private function contar(): array
    {
        return [
            'pacientes' => Paciente::where('es_demo', true)->count(),
            'citas' => Cita::where('es_demo', true)->count(),
            'historias' => Historia::where('es_demo', true)->count(),
            'articulos' => Articulo::where('es_demo', true)->count(),
            'ingresos' => IngresoManual::where('es_demo', true)->count(),
            'gastos' => Gasto::where('es_demo', true)->count(),
        ];
    }
}
