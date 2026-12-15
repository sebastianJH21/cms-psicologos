@props(['href', 'texto' => 'WhatsApp', 'textoId' => null, 'size' => null])

<a
    {{ $attributes->merge(['target' => '_blank', 'rel' => 'noopener', 'class' => 'btn btn--whatsapp' . ($size ? ' btn--' . $size : '')]) }}
    href="{{ $href }}"
>
    <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
    <span @if ($textoId) id="{{ $textoId }}" @endif>{{ $texto }}</span>
</a>
