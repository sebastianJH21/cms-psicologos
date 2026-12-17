@extends('dashboard.layout')

@section('titulo', 'Email y notificaciones')

@php
    $breadcrumbs = [
        ['label' => 'Inicio', 'url' => route('dashboard.home')],
        ['label' => 'Configuración'],
        ['label' => 'Email y notificaciones'],
    ];
@endphp

@section('contenido')
    <header class="page-header">
        <div>
            <h1 class="page-header__title">
                <i class="fa-solid fa-envelope-circle-check" aria-hidden="true"></i>
                Email y notificaciones
            </h1>
            <p class="page-header__subtitle">
                Configura el correo para recibir avisos cuando un paciente reserve una cita.
            </p>
        </div>
    </header>

    <div class="panel email-tutorial">
        <h2 class="email-tutorial__title">
            <i class="fa-brands fa-google" aria-hidden="true"></i>
            ¿Cómo configurar Gmail para enviar emails?
        </h2>

        <p class="email-tutorial__intro">
            <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
            <span>
                Antes de empezar, necesitas una cuenta de <strong>Gmail personal</strong> y tener activada la <strong>verificación en dos pasos</strong>.
            </span>
        </p>

        <x-pasos-numerados>
            <x-pasos-numerados.item>
                Abre <a href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener">myaccount.google.com/apppasswords</a> (se abre en una pestaña nueva).
            </x-pasos-numerados.item>
            <x-pasos-numerados.item>
                Crea una contraseña de aplicación con el nombre <code>AgenderCMS</code>.
            </x-pasos-numerados.item>
            <x-pasos-numerados.item>
                Copia la clave de <strong>16 caracteres</strong> que te muestra Google.
            </x-pasos-numerados.item>
            <x-pasos-numerados.item>
                Pégala aquí abajo, junto con tu Gmail.
            </x-pasos-numerados.item>
            <x-pasos-numerados.item>
                Pulsa <strong>"Guardar configuración"</strong>.
            </x-pasos-numerados.item>
            <x-pasos-numerados.item>
                Pulsa <strong>"Enviar correo de prueba"</strong> para comprobar que todo funciona.
            </x-pasos-numerados.item>
        </x-pasos-numerados>

        <div class="email-tutorial__note">
            <i class="fa-solid fa-circle-question" aria-hidden="true"></i>
            <span>
                <strong>¿No te aparece la opción?</strong>
                Las cuentas de trabajo o de colegio, con protección avanzada, o que solo usan una llave de seguridad, no permiten crear esta contraseña. Usa una cuenta personal de Gmail.
            </span>
        </div>

        <div class="aviso-advertencia">
            <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
            <span>
                La contraseña normal de tu Gmail <strong>no sirve</strong> aquí. Si cambias la contraseña de tu cuenta de Google, tendrás que crear una contraseña de aplicación nueva.
            </span>
        </div>
    </div>

    <form method="POST" action="{{ route('dashboard.configuracion.email-notificaciones.update') }}">
        @csrf
        @method('PUT')

        <section class="panel">
            <h2 class="panel__title">
                <i class="fa-brands fa-google" aria-hidden="true"></i>
                Configuración de Gmail
            </h2>

            <div class="form-grid">
                <div class="form-field">
                    <label class="form-label" for="smtp_user">Tu Gmail</label>
                    <input
                        type="email"
                        id="smtp_user"
                        name="smtp_user"
                        class="form-input"
                        value="{{ old('smtp_user', $config['smtp_user']) }}"
                        placeholder="tuemail@gmail.com"
                        autocomplete="email"
                    >
                    @error('smtp_user') <span class="form-error">{{ $message }}</span> @enderror
                </div>

                <div class="form-field">
                    <label class="form-label" for="smtp_password">
                        Contraseña de aplicación
                        @if ($config['has_password'])
                            <span class="badge badge--success" style="font-size:1.1rem">Guardada</span>
                        @endif
                    </label>
                    <input
                        type="password"
                        id="smtp_password"
                        name="smtp_password"
                        class="form-input"
                        placeholder="{{ $config['has_password'] ? '••••••••••••••••' : 'Clave de 16 caracteres de Google' }}"
                        autocomplete="new-password"
                    >
                    <span class="form-hint">Deja en blanco para no cambiar la contraseña guardada.</span>
                    @error('smtp_password') <span class="form-error">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="form-field" style="margin-top: 2rem">
                <label class="checkbox-field">
                    <input type="hidden" name="notif_enabled" value="0">
                    <input
                        type="checkbox"
                        name="notif_enabled"
                        value="1"
                        @checked($config['notif_enabled'])
                    >
                    <span class="checkbox-field__label">
                        <i class="fa-solid fa-bell" aria-hidden="true"></i>
                        Activar notificaciones por email al recibir nuevas reservas
                    </span>
                </label>
            </div>

            <div class="form-actions">
                <button
                    type="button"
                    class="btn btn--ghost"
                    id="email-test-btn"
                    data-prueba-url="{{ route('dashboard.configuracion.email-notificaciones.probar') }}"
                >
                    <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                    Enviar correo de prueba
                </button>
                <button type="submit" class="btn btn--primary">
                    <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                    Guardar configuración
                </button>
            </div>
            <p class="email-test__resultado" id="email-test-resultado" aria-live="polite"></p>

            <details class="detalles-tecnicos">
                <summary>Datos técnicos</summary>
                <dl class="detalles-tecnicos__lista">
                    <div>
                        <dt>Servidor SMTP</dt>
                        <dd>{{ $config['smtp_host'] }}</dd>
                    </div>
                    <div>
                        <dt>Puerto</dt>
                        <dd>{{ $config['smtp_port'] }}</dd>
                    </div>
                </dl>
            </details>
        </section>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/dashboard/email-notificaciones.js') }}" defer></script>
@endpush
