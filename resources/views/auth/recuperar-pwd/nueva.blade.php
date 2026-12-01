@extends('auth.layout')

@section('titulo', 'Nueva contraseña')
@section('subtitulo', 'Panel privado de la psicóloga')

@section('contenido')
    <h2 id="auth-title" class="auth__title">Elige una nueva contraseña</h2>

    @if ($errors->any())
        <div class="auth__alert" role="alert">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('recuperar-pwd.actualizar') }}" class="auth__form" novalidate>
        @csrf

        <div class="auth__field">
            <label for="password">Nueva contraseña</label>
            <div class="auth__password">
                <input
                    type="password"
                    id="password"
                    name="password"
                    autocomplete="new-password"
                    required
                    @class(['auth__input', 'auth__input--error' => $errors->has('password')])
                >
                <button type="button" class="auth__toggle" data-toggle-password aria-label="Mostrar u ocultar contraseña" aria-pressed="false">
                    <span data-icon-show>Mostrar</span>
                    <span data-icon-hide hidden>Ocultar</span>
                </button>
            </div>
            <small class="auth__hint">Mínimo 10 caracteres, con una mayúscula y un número.</small>
        </div>

        <div class="auth__field">
            <label for="password_confirmation">Confirmar contraseña</label>
            <div class="auth__password">
                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    autocomplete="new-password"
                    required
                    class="auth__input"
                >
                <button type="button" class="auth__toggle" data-toggle-password aria-label="Mostrar u ocultar contraseña" aria-pressed="false">
                    <span data-icon-show>Mostrar</span>
                    <span data-icon-hide hidden>Ocultar</span>
                </button>
            </div>
        </div>

        <button type="submit" class="auth__submit">Actualizar contraseña</button>
    </form>
@endsection
