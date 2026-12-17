@extends('dashboard.layout')

@section('titulo', 'Mensaje de WhatsApp')

@php
    $breadcrumbs = [
        ['label' => 'Inicio', 'url' => route('dashboard.home')],
        ['label' => 'Configuración'],
        ['label' => 'Mensaje de WhatsApp'],
    ];
@endphp

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/dashboard/configuracion.css') }}">
@endpush

@section('contenido')
    <header class="page-header">
        <div>
            <h1 class="page-header__title">
                <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
                Mensaje de WhatsApp
            </h1>
            <p class="page-header__subtitle">
                Personaliza el mensaje que se abre al pulsar "Confirmar por WhatsApp" en una cita. Puedes escribir emojis con normalidad.
            </p>
        </div>
    </header>

    <div class="aviso-advertencia">
        <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
        <span>
            No incluyas datos clínicos ni información sensible en estos mensajes: se envían por WhatsApp y quedan guardados en el chat del paciente.
        </span>
    </div>

    <form method="POST" action="{{ route('dashboard.configuracion.whatsapp.update') }}" id="form-whatsapp-plantilla">
        @csrf
        @method('PUT')

        <section class="panel" data-whatsapp-grupo="confirmacion">
            <header class="panel__header">
                <h2 class="panel__title">
                    <i class="fa-solid fa-message" aria-hidden="true"></i>
                    Mensaje de confirmación de cita
                </h2>
            </header>
            <p class="panel__subtitle">
                Se usa en el botón "Confirmar por WhatsApp" de las citas.
            </p>

            <div class="placeholders-grid">
                @foreach ($variables as $variable => $descripcion)
                    <button type="button" class="placeholder-item placeholder-item--btn" data-variable-btn="{{ $variable }}">
                        <code class="placeholder-item__code">{{ $variable }}</code>
                        <span class="placeholder-item__desc">{{ $descripcion }}</span>
                    </button>
                @endforeach
            </div>

            <div class="form-field">
                <label class="form-label" for="plantilla_confirmacion">
                    <i class="fa-solid fa-pen" aria-hidden="true"></i>
                    Mensaje
                </label>
                <textarea
                    id="plantilla_confirmacion"
                    name="plantilla_confirmacion"
                    class="form-input"
                    rows="5"
                    maxlength="1000"
                    data-whatsapp-plantilla
                >{{ old('plantilla_confirmacion', $plantilla) }}</textarea>
                @error('plantilla_confirmacion') <span class="form-error">{{ $message }}</span> @enderror
                <div class="form-field__actions">
                    <button
                        type="button"
                        class="btn btn--ghost btn--sm"
                        data-restore-plantilla
                        data-confirm-click
                        data-confirm-title="Restaurar mensaje por defecto"
                        data-confirm="¿Restaurar el mensaje de confirmación a su texto original? Se perderán los cambios no guardados en este campo."
                        data-confirm-label="Restaurar"
                        data-confirm-style="primary"
                        data-restore-defecto="{{ $plantillaPorDefecto }}"
                    >
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                        Restaurar texto por defecto
                    </button>
                </div>
            </div>

            <div class="form-field">
                <span class="form-label">
                    <i class="fa-regular fa-face-smile" aria-hidden="true"></i>
                    Emojis para tu mensaje
                </span>
                <p class="form-hint">Pulsa un emoji para añadirlo en el mensaje, en la posición donde tengas el cursor.</p>
                <div class="emoji-picker__grid">
                    @foreach ($emojis as $emoji)
                        <button type="button" class="emoji-picker__btn" data-emoji-btn aria-label="Insertar {{ $emoji }}">{{ $emoji }}</button>
                    @endforeach
                </div>
                <a href="{{ $enlaceMasEmojis }}" target="_blank" rel="noopener" class="emoji-picker__link">
                    <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
                    ¿Buscas más emojis? Ver lista completa
                </a>
            </div>

            <div class="form-field">
                <span class="form-label">
                    <i class="fa-solid fa-eye" aria-hidden="true"></i>
                    Vista previa (con datos de ejemplo)
                </span>
                <div class="whatsapp-preview">
                    <p class="whatsapp-preview__bubble" data-whatsapp-preview>{{ $previsualizacion }}</p>
                </div>
            </div>
        </section>

        <section class="panel" data-whatsapp-grupo="pago">
            <header class="panel__header">
                <h2 class="panel__title">
                    <i class="fa-solid fa-sack-dollar" aria-hidden="true"></i>
                    Mensaje de recordatorio de pago
                </h2>
            </header>
            <p class="panel__subtitle">
                Se usa en el botón "Recordar pago" de las citas confirmadas que aún no se han pagado.
            </p>

            <div class="placeholders-grid">
                @foreach ($variablesPago as $variable => $descripcion)
                    <div class="placeholder-item">
                        <code class="placeholder-item__code">{{ $variable }}</code>
                        <span class="placeholder-item__desc">{{ $descripcion }}</span>
                    </div>
                @endforeach
            </div>

            <div class="form-field">
                <label class="form-label" for="plantilla_recordatorio_pago">
                    <i class="fa-solid fa-pen" aria-hidden="true"></i>
                    Mensaje
                </label>
                <textarea
                    id="plantilla_recordatorio_pago"
                    name="plantilla_recordatorio_pago"
                    class="form-input"
                    rows="5"
                    maxlength="1000"
                    data-whatsapp-plantilla
                >{{ old('plantilla_recordatorio_pago', $plantillaPago) }}</textarea>
                @error('plantilla_recordatorio_pago') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-field">
                <span class="form-label">
                    <i class="fa-regular fa-face-smile" aria-hidden="true"></i>
                    Emojis para tu mensaje
                </span>
                <p class="form-hint">Pulsa un emoji para añadirlo en el mensaje, en la posición donde tengas el cursor.</p>
                <div class="emoji-picker__grid">
                    @foreach ($emojis as $emoji)
                        <button type="button" class="emoji-picker__btn" data-emoji-btn aria-label="Insertar {{ $emoji }}">{{ $emoji }}</button>
                    @endforeach
                </div>
                <a href="{{ $enlaceMasEmojis }}" target="_blank" rel="noopener" class="emoji-picker__link">
                    <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
                    ¿Buscas más emojis? Ver lista completa
                </a>
            </div>

            <div class="form-field">
                <span class="form-label">
                    <i class="fa-solid fa-eye" aria-hidden="true"></i>
                    Vista previa (con datos de ejemplo)
                </span>
                <div class="whatsapp-preview">
                    <p class="whatsapp-preview__bubble" data-whatsapp-preview>{{ $previsualizacionPago }}</p>
                </div>
            </div>
        </section>

        <section class="panel" data-whatsapp-grupo="reprogramar">
            <header class="panel__header">
                <h2 class="panel__title">
                    <i class="fa-solid fa-calendar-days" aria-hidden="true"></i>
                    Mensaje de reprogramación de cita
                </h2>
            </header>
            <p class="panel__subtitle">
                Se usa en el botón "Escribir para reprogramar" de las citas que necesitan cambiar de horario.
            </p>

            <div class="placeholders-grid">
                @foreach ($variablesReprogramar as $variable => $descripcion)
                    <button type="button" class="placeholder-item placeholder-item--btn" data-variable-btn="{{ $variable }}">
                        <code class="placeholder-item__code">{{ $variable }}</code>
                        <span class="placeholder-item__desc">{{ $descripcion }}</span>
                    </button>
                @endforeach
            </div>

            <div class="form-field">
                <label class="form-label" for="plantilla_reprogramar">
                    <i class="fa-solid fa-pen" aria-hidden="true"></i>
                    Mensaje
                </label>
                <textarea
                    id="plantilla_reprogramar"
                    name="plantilla_reprogramar"
                    class="form-input"
                    rows="5"
                    maxlength="1000"
                    data-whatsapp-plantilla
                >{{ old('plantilla_reprogramar', $plantillaReprogramar) }}</textarea>
                @error('plantilla_reprogramar') <span class="form-error">{{ $message }}</span> @enderror
                <div class="form-field__actions">
                    <button
                        type="button"
                        class="btn btn--ghost btn--sm"
                        data-restore-plantilla
                        data-confirm-click
                        data-confirm-title="Restaurar mensaje por defecto"
                        data-confirm="¿Restaurar el mensaje de reprogramación a su texto original? Se perderán los cambios no guardados en este campo."
                        data-confirm-label="Restaurar"
                        data-confirm-style="primary"
                        data-restore-defecto="{{ $plantillaReprogramarPorDefecto }}"
                    >
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                        Restaurar texto por defecto
                    </button>
                </div>
            </div>

            <div class="form-field">
                <span class="form-label">
                    <i class="fa-regular fa-face-smile" aria-hidden="true"></i>
                    Emojis para tu mensaje
                </span>
                <p class="form-hint">Pulsa un emoji para añadirlo en el mensaje, en la posición donde tengas el cursor.</p>
                <div class="emoji-picker__grid">
                    @foreach ($emojis as $emoji)
                        <button type="button" class="emoji-picker__btn" data-emoji-btn aria-label="Insertar {{ $emoji }}">{{ $emoji }}</button>
                    @endforeach
                </div>
                <a href="{{ $enlaceMasEmojis }}" target="_blank" rel="noopener" class="emoji-picker__link">
                    <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
                    ¿Buscas más emojis? Ver lista completa
                </a>
            </div>

            <div class="form-field">
                <span class="form-label">
                    <i class="fa-solid fa-eye" aria-hidden="true"></i>
                    Vista previa (con datos de ejemplo)
                </span>
                <div class="whatsapp-preview">
                    <p class="whatsapp-preview__bubble" data-whatsapp-preview>{{ $previsualizacionReprogramar }}</p>
                </div>
            </div>
        </section>

        <div class="form-actions">
            <button type="submit" class="btn btn--primary">
                <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                Guardar plantillas
            </button>
        </div>
    </form>

    @php
        $datosPreview = [
            'confirmacion' => $datosPrevisualizacion,
            'pago' => $datosPrevisualizacionPago,
            'reprogramar' => $datosPrevisualizacionReprogramar,
        ];
    @endphp

    @push('scripts')
        <script>
            window.WhatsappPreviewDatos = @json($datosPreview);
        </script>
        <script src="{{ asset('js/dashboard/whatsapp-plantilla.js') }}" defer></script>
    @endpush
@endsection
