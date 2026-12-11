@extends('auth.layout')

@section('titulo', 'Recuperar contraseña')
@section('subtitulo', 'Panel privado de la psicóloga')

@section('contenido')
    <h2 id="auth-title" class="auth__title">Recuperar contraseña</h2>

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
        Indica el email con el que accedes al panel. Te enviaremos un código de 6 dígitos para verificar tu identidad.
    </p>

    <form method="POST" action="{{ route('recuperar-pwd.enviar') }}" class="auth__form" novalidate>
        @csrf

        <div class="auth__field">
            <label for="email">Email</label>
            <input
                type="email"
                id="email"
                name="email"
                value="{{ old('email') }}"
                autocomplete="username"
                required
                inputmode="email"
                @class(['auth__input', 'auth__input--error' => $errors->has('email')])
            >
        </div>

        <button type="submit" class="auth__submit">Enviar código</button>
    </form>

    <div class="auth__footer" style="margin-top: 2rem; text-align: center;">
        <p style="font-size: 1.3rem;"><a href="{{ route('login') }}" style="color: var(--color-primary); text-decoration: none;">Volver a iniciar sesión</a></p>
    </div>
@endsection
