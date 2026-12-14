@props([
    'name',
    'id' => null,
    'value' => null,
    'opciones' => null,
    'disabled' => false,
])

@php
    $id = $id ?: $name;
    $opciones = $opciones ?? \App\Support\PaisesTelefono::opcionesDetalladas();
    $valorActual = $value ?: \App\Support\PaisesTelefono::PREFIJO_DEFECTO;
    $actual = collect($opciones)->firstWhere('valor', $valorActual) ?? $opciones[0];
@endphp

<div class="selector-prefijo" data-selector-prefijo>
    <button type="button"
        class="selector-prefijo__btn"
        id="{{ $id }}-btn"
        aria-haspopup="listbox"
        aria-expanded="false"
        aria-controls="{{ $id }}-lista"
        aria-label="Prefijo del país: {{ $actual['nombre'] }} {{ $actual['valor'] }}"
        @disabled($disabled)
    >
        <img class="selector-prefijo__bandera" src="{{ asset('assets/banderas/' . $actual['iso'] . '.svg') }}" alt="" width="20" height="14">
        <span class="selector-prefijo__codigo">{{ $actual['valor'] }}</span>
        <i class="fa-solid fa-chevron-down selector-prefijo__chevron" aria-hidden="true"></i>
    </button>

    <div class="selector-prefijo__panel" id="{{ $id }}-lista" hidden>
        <div class="selector-prefijo__buscar-wrap">
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            <input type="text" class="selector-prefijo__buscar" placeholder="Buscar país..." aria-label="Buscar país" autocomplete="off">
        </div>
        <ul class="selector-prefijo__opciones" role="listbox" aria-label="Prefijo del país">
            @foreach ($opciones as $op)
                <li class="selector-prefijo__opcion{{ $op['valor'] === $valorActual ? ' selector-prefijo__opcion--activa' : '' }}"
                    role="option"
                    id="{{ $id }}-opcion-{{ $op['iso'] }}"
                    data-valor="{{ $op['valor'] }}"
                    data-texto="{{ \Illuminate\Support\Str::lower($op['nombre'] . ' ' . $op['codigo']) }}"
                    aria-selected="{{ $op['valor'] === $valorActual ? 'true' : 'false' }}">
                    <img src="{{ asset('assets/banderas/' . $op['iso'] . '.svg') }}" alt="" width="20" height="14">
                    <span class="selector-prefijo__nombre">{{ $op['nombre'] }}</span>
                    <span class="selector-prefijo__valor">{{ $op['valor'] }}</span>
                </li>
            @endforeach
            <li class="selector-prefijo__vacio" hidden>Sin resultados</li>
        </ul>
    </div>

    <input type="hidden" name="{{ $name }}" id="{{ $id }}" value="{{ $valorActual }}" @disabled($disabled)>
</div>
