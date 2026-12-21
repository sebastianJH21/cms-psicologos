<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Articulo;
use App\Models\Cita;
use App\Models\Faq;
use App\Models\Historia;
use App\Models\Paciente;
use App\Support\Paginacion;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class BuscadorController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $tamano = Paginacion::tamano($request);

        $vacio = fn () => new LengthAwarePaginator([], 0, $tamano, 1);

        $resultados = [
            'pacientes'  => $vacio(),
            'citas'      => $vacio(),
            'historias'  => $vacio(),
            'articulos'  => $vacio(),
            'faqs'       => $vacio(),
        ];

        $total = 0;

        if (mb_strlen($q) >= 2) {
            $like = '%' . $q . '%';

            $resultados['pacientes'] = Paciente::query()
                ->where(function ($qb) use ($like) {
                    $qb->where('nombre', 'like', $like)
                       ->orWhere('apellidos', 'like', $like)
                       ->orWhere('telefono', 'like', $like)
                       ->orWhere('email', 'like', $like)
                       ->orWhere('dni', 'like', $like);
                })
                ->orderBy('nombre')
                ->paginate($tamano, ['*'], 'pagina_pacientes')
                ->withQueryString();

            $resultados['citas'] = Cita::query()
                ->where(function ($qb) use ($like) {
                    $qb->where('nombre_provisional', 'like', $like)
                       ->orWhere('telefono_provisional', 'like', $like)
                       ->orWhere('motivo', 'like', $like)
                       ->orWhere('notas_internas', 'like', $like);
                })
                ->orderByDesc('fecha_inicio')
                ->paginate($tamano, ['*'], 'pagina_citas')
                ->withQueryString();

            $resultados['historias'] = Historia::query()
                ->where(function ($qb) use ($like) {
                    $qb->where('titulo', 'like', $like)
                       ->orWhere('contenido', 'like', $like);
                })
                ->with('paciente')
                ->orderByDesc('fecha_sesion')
                ->paginate($tamano, ['*'], 'pagina_historias')
                ->withQueryString();

            $resultados['articulos'] = Articulo::query()
                ->where(function ($qb) use ($like) {
                    $qb->where('titulo', 'like', $like)
                       ->orWhere('extracto', 'like', $like)
                       ->orWhere('contenido', 'like', $like);
                })
                ->orderByDesc('updated_at')
                ->paginate($tamano, ['*'], 'pagina_articulos')
                ->withQueryString();

            $resultados['faqs'] = Faq::query()
                ->where(function ($qb) use ($like) {
                    $qb->where('pregunta', 'like', $like)
                       ->orWhere('respuesta', 'like', $like);
                })
                ->orderBy('orden')
                ->paginate($tamano, ['*'], 'pagina_faqs')
                ->withQueryString();

            $total = collect($resultados)->sum(fn ($items) => $items->total());
        }

        return view('dashboard.buscador.index', compact('q', 'resultados', 'total'));
    }
}
