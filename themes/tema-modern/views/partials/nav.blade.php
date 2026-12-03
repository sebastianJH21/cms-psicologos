@php
    $isLanding = ($themeMode ?? 'landing') === 'landing';
    $home = $isLanding ? '/#home' : url('/');
    $about = $isLanding ? '/#about' : url('/sobre-mi');
    $services = $isLanding ? '/#services' : url('/servicios');
    $blog = $isLanding ? '/#blog' : url('/blog');
    $faqUrl = $isLanding ? '/#faq' : url('/preguntas-frecuentes');
    $citaUrl = $isLanding ? '/#cita' : url('/pide-cita');
@endphp
<header class="t-mod__nav">
    <div class="t-mod__nav-inner">
        @php $brandLogo = function_exists('logo_data') ? logo_data() : ['url' => null, 'icon' => null]; @endphp
        @php $brandNombreMod = trim(($user?->nombre ?? '') . ' ' . ($user?->apellidos ?? '')); @endphp
        <a href="{{ $home }}" class="t-mod__brand">
            @if (!empty($brandLogo['url']))
                <span class="t-mod__brand-mark"><img src="{{ $brandLogo['url'] }}" alt="{{ $brandNombreMod ?: 'Logo' }}"></span>
            @elseif (!empty($brandLogo['icon']))
                <span class="t-mod__brand-mark"><i class="fa-solid {{ $brandLogo['icon'] }}" aria-hidden="true"></i></span>
            @else
                <span class="t-mod__brand-dot" aria-hidden="true"></span>
            @endif
            <span class="t-mod__name-mark">{{ $brandNombreMod }}</span>
        </a>
        <button class="t-mod__nav-toggle" aria-label="Menú" aria-expanded="false" aria-controls="t-mod-nav-list"><i class="fa-solid fa-bars" aria-hidden="true"></i></button>
        <ul class="t-mod__nav-list" id="t-mod-nav-list">
            <li><a href="{{ $home }}">Inicio</a></li>
            @if ($features['sobre_mi'] ?? true)<li><a href="{{ $about }}">Sobre mí</a></li>@endif
            @if ($features['servicios'] ?? true)<li><a href="{{ $services }}">Servicios</a></li>@endif
            @if ($features['blog'] ?? true)<li><a href="{{ $blog }}">Blog</a></li>@endif
            @if ($features['faq'] ?? true)<li><a href="{{ $faqUrl }}">FAQ</a></li>@endif
            @php
                $telLimpioMod = preg_replace('/[^0-9+]/', '', $profile?->telefono_publico ?? '');
                $telWaMod = preg_replace('/[^0-9]/', '', $profile?->telefono_publico ?? '');
                $waUrlMod = !empty($social['whatsapp']) ? $social['whatsapp'] : ($telWaMod ? 'https://wa.me/' . $telWaMod : null);
            @endphp
            @if ($telLimpioMod)<li class="t-mod__nav-list-contact"><a href="tel:{{ $telLimpioMod }}"><i class="fa-solid fa-phone" aria-hidden="true"></i> Llamar</a></li>@endif
            @if ($waUrlMod)<li class="t-mod__nav-list-contact"><a href="{{ $waUrlMod }}" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp" aria-hidden="true"></i> WhatsApp</a></li>@endif
        </ul>
        <div class="t-mod__nav-actions">
            @if ($telLimpioMod)<a href="tel:{{ $telLimpioMod }}" class="t-mod__nav-icon" aria-label="Llamar"><i class="fa-solid fa-phone"></i></a>@endif
            @if ($waUrlMod)<a href="{{ $waUrlMod }}" target="_blank" rel="noopener" class="t-mod__nav-icon t-mod__nav-icon--wa" aria-label="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>@endif
            @if ($features['reservas'] ?? true)<a href="{{ $citaUrl }}" class="t-mod__nav-cta">Pedir cita <i class="fa-solid fa-arrow-right"></i></a>@endif
        </div>
    </div>
</header>
