@extends('auth.layout')

@section('titulo', 'Verificar código')
@section('subtitulo', 'Panel privado de la psicóloga')

@section('contenido')
    <h2 id="auth-title" class="auth__title">Verifica tu email</h2>

    @if (session('success'))
        <div class="auth__alert auth__alert--success" role="status">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="auth__alert" role="alert">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <p class="auth__hint" style="margin-bottom: 1.6rem;">
        Introduce el código de 6 dígitos que te hemos enviado por email. Caduca a los 10 minutos.
    </p>

    <form method="POST" action="{{ route('recuperar-pwd.verificar') }}" class="auth__form" novalidate>
        @csrf

        <div class="auth__field">
            <label for="codigo">Código de verificación</label>
            <input
                type="text"
                id="codigo"
                name="codigo"
                value="{{ old('codigo') }}"
                inputmode="numeric"
                pattern="[0-9]*"
                maxlength="6"
                autocomplete="one-time-code"
                required
                @class(['auth__input', 'auth__input--error' => $errors->has('codigo')])
                style="text-align:center; letter-spacing:0.6rem; font-size:2rem; font-weight:700;"
            >
        </div>

        <button type="submit" class="auth__submit">Verificar código</button>
    </form>

    <div class="auth__footer" style="margin-top: 2rem; text-align: center;">
        <p style="font-size: 1.3rem;">¿No te llegó? <a href="{{ route('recuperar-pwd.show') }}" style="color: var(--color-primary); text-decoration: none;">Solicitar un código nuevo</a></p>
    </div>
@endsection
