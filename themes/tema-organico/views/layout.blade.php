<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('titulo', $user?->nombre . ' ' . $user?->apellidos . ' · ' . ($profile?->slogan ?? 'Psicología clínica'))</title>
    <meta name="description" content="@yield('descripcion', \Illuminate\Support\Str::limit(strip_tags($profile?->sobre_mi ?? ''), 160))">
    <meta name="theme-color" content="#2980b9">

    <meta property="og:type" content="website">
    <meta property="og:title" content="@yield('og_title', $user?->nombre . ' ' . $user?->apellidos)">
    <meta property="og:description" content="@yield('og_description', \Illuminate\Support\Str::limit(strip_tags($profile?->sobre_mi ?? ''), 160))">
    @if ($profile?->foto_path)
        <meta property="og:image" content="{{ asset('storage/' . $profile->foto_path) }}">
    @endif

    @include('_shared.canonical')

    @include('_shared.favicon')
    @include('_shared.demo-meta')

    <link rel="stylesheet" href="{{ theme_asset('assets/css/fonts.css', 'tema-base') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ theme_asset('assets/css/styles.css') }}">
    <link rel="stylesheet" href="{{ asset('css/wysiwyg.css') }}">

    <script type="application/ld+json">
    {
        "@@context": "https://schema.org",
        "@type": "LocalBusiness",
        "name": "{{ $user?->nombre }} {{ $user?->apellidos }}",
        "telephone": "{{ $profile?->telefono_publico }}",
        "email": "{{ $profile?->email_publico }}",
        @if ($profile?->direccion)"address": "{{ $profile->direccion }}",@endif
        "image": "{{ $profile?->foto_path ? asset('storage/' . $profile->foto_path) : '' }}",
        "description": "{{ \Illuminate\Support\Str::limit(strip_tags($profile?->sobre_mi ?? ''), 200) }}"
    }
    </script>
</head>
<body class="t-organico">
    @include('_shared.demo-banner')
    @include('theme::partials.nav')

    <main class="t-organico__main">
        @yield('contenido')
    </main>

    @include('theme::partials.footer')

    <button class="t-organico__top" id="t-organico-top" aria-label="Volver arriba"><i class="fa-solid fa-chevron-up"></i></button>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const top = document.getElementById('t-organico-top');
            const nav = document.querySelector('.t-organico__nav');
            window.addEventListener('scroll', () => {
                if (window.scrollY > 400) top.classList.add('t-organico__top--show');
                else top.classList.remove('t-organico__top--show');
                if (nav && window.scrollY > 80) nav.classList.add('t-organico__nav--scrolled');
                else if (nav) nav.classList.remove('t-organico__nav--scrolled');
            });
            top.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));

            const toggle = document.querySelector('.t-organico__nav-toggle');
            const menu = document.querySelector('.t-organico__nav-list');
            if (toggle && menu) {
                toggle.addEventListener('click', () => {
                    const open = menu.classList.toggle('t-organico__nav-list--open');
                    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                });
            }
        });
    </script>
    <script src="{{ theme_asset('assets/js/blog-ajax.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
