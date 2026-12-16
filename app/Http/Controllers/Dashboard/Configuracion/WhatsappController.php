<?php

namespace App\Http\Controllers\Dashboard\Configuracion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\Configuracion\WhatsappRequest;
use App\Models\Setting;
use App\Services\WhatsappService;

class WhatsappController extends Controller
{
    public function __construct(private WhatsappService $whatsapp)
    {
    }

    public function edit()
    {
        $plantilla = $this->whatsapp->plantilla();
        $plantillaPago = $this->whatsapp->plantillaPago();
        $plantillaReprogramar = $this->whatsapp->plantillaReprogramar();

        return view('dashboard.configuracion.whatsapp.edit', [
            'plantilla' => $plantilla,
            'plantillaPago' => $plantillaPago,
            'plantillaReprogramar' => $plantillaReprogramar,
            'variables' => WhatsappService::VARIABLES,
            'variablesPago' => WhatsappService::VARIABLES_PAGO,
            'variablesReprogramar' => WhatsappService::VARIABLES_REPROGRAMAR,
            'emojis' => WhatsappService::EMOJIS_SUGERIDOS,
            'enlaceMasEmojis' => WhatsappService::ENLACE_MAS_EMOJIS,
            'previsualizacion' => $this->whatsapp->previsualizar($plantilla),
            'previsualizacionPago' => $this->whatsapp->previsualizarPago($plantillaPago),
            'previsualizacionReprogramar' => $this->whatsapp->previsualizarReprogramar($plantillaReprogramar),
            'datosPrevisualizacion' => $this->whatsapp->datosPrevisualizacion(),
            'datosPrevisualizacionPago' => $this->whatsapp->datosPrevisualizacionPago(),
            'datosPrevisualizacionReprogramar' => $this->whatsapp->datosPrevisualizacionReprogramar(),
            'plantillaPorDefecto' => WhatsappService::PLANTILLA_POR_DEFECTO,
            'plantillaReprogramarPorDefecto' => WhatsappService::PLANTILLA_REPROGRAMAR_POR_DEFECTO,
        ]);
    }

    public function update(WhatsappRequest $request)
    {
        Setting::set('whatsapp.plantilla_confirmacion', $request->validated('plantilla_confirmacion'), 'whatsapp');
        Setting::set('whatsapp.plantilla_recordatorio_pago', $request->validated('plantilla_recordatorio_pago'), 'whatsapp');
        Setting::set('whatsapp.plantilla_reprogramar', $request->validated('plantilla_reprogramar'), 'whatsapp');

        return redirect()
            ->route('dashboard.configuracion.whatsapp.edit')
            ->with('success', 'Plantillas de WhatsApp actualizadas correctamente.');
    }
}
