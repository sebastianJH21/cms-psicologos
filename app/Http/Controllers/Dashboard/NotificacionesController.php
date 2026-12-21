<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Cita;
use App\Models\Setting;
use App\Support\Paginacion;
use Illuminate\Http\Request;

class NotificacionesController extends Controller
{
    public function index(Request $request)
    {
        $lastSeen = Setting::get('notifications.bookings_last_seen_at');
        $tamano = Paginacion::tamano($request);

        $base = fn () => Cita::query()->where('origen', 'publica')->orderByDesc('created_at');

        $nuevasQuery = $base();
        $vistasQuery = $base();

        if ($lastSeen) {
            $nuevasQuery->where('created_at', '>', $lastSeen);
            $vistasQuery->where('created_at', '<=', $lastSeen);
        } else {
            $vistasQuery->whereRaw('1 = 0');
        }

        $nuevas = $nuevasQuery->paginate($tamano, ['*'], 'pagina_nuevas')->withQueryString();
        $vistas = $vistasQuery->paginate($tamano, ['*'], 'pagina_vistas')->withQueryString();

        Setting::set('notifications.bookings_last_seen_at', now()->toDateTimeString(), 'notifications');

        return view('dashboard.notificaciones.index', compact('nuevas', 'vistas'));
    }
}
