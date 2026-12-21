@props(['p' => null, 'ajax' => false, 'cliente' => false, 'id' => null])

@if ($cliente)
    <div class="paginador" data-paginador data-paginador-cliente="{{ $id }}">
        <p class="paginador__info" data-paginador-info></p>
        <div class="paginador__controles">
            <label class="paginador__tamano-label">
                Mostrar
                <select class="paginador__tamano" data-paginador-tamano aria-label="Elementos por página">
                    @foreach (\App\Support\Paginacion::TAMANOS as $tamano)
                        <option value="{{ $tamano }}" @selected($tamano === \App\Support\Paginacion::POR_DEFECTO)>{{ $tamano }}</option>
                    @endforeach
                </select>
            </label>
            <nav class="paginador__nav" aria-label="Paginación" data-paginador-nav></nav>
        </div>
    </div>
@elseif ($p && $p->total() > 0)
    <div class="paginador" data-paginador @if ($ajax) data-paginador-ajax @endif>
        <p class="paginador__info">
            Mostrando {{ $p->firstItem() }}–{{ $p->lastItem() }} de {{ $p->total() }}
        </p>
        <div class="paginador__controles">
            <label class="paginador__tamano-label">
                Mostrar
                <select class="paginador__tamano" data-paginador-tamano aria-label="Elementos por página">
                    @foreach (\App\Support\Paginacion::TAMANOS as $tamano)
                        <option value="{{ $tamano }}" @selected($p->perPage() == $tamano)>{{ $tamano }}</option>
                    @endforeach
                </select>
            </label>
            @if ($p->hasPages())
                <nav class="paginador__nav" aria-label="Paginación">
                    <ul class="paginador__lista">
                        @if ($p->onFirstPage())
                            <li class="paginador__item paginador__item--disabled">
                                <span class="paginador__btn" aria-hidden="true"><i class="fa-solid fa-chevron-left"></i></span>
                            </li>
                        @else
                            <li class="paginador__item">
                                <a class="paginador__btn" href="{{ $p->previousPageUrl() }}" rel="prev" aria-label="Anterior"><i class="fa-solid fa-chevron-left"></i></a>
                            </li>
                        @endif

                        @foreach ($p->getUrlRange(max(1, $p->currentPage() - 2), min($p->lastPage(), $p->currentPage() + 2)) as $numero => $url)
                            @if ($numero == $p->currentPage())
                                <li class="paginador__item paginador__item--active">
                                    <span class="paginador__btn is-active" aria-current="page">{{ $numero }}</span>
                                </li>
                            @else
                                <li class="paginador__item">
                                    <a class="paginador__btn" href="{{ $url }}">{{ $numero }}</a>
                                </li>
                            @endif
                        @endforeach

                        @if ($p->hasMorePages())
                            <li class="paginador__item">
                                <a class="paginador__btn" href="{{ $p->nextPageUrl() }}" rel="next" aria-label="Siguiente"><i class="fa-solid fa-chevron-right"></i></a>
                            </li>
                        @else
                            <li class="paginador__item paginador__item--disabled">
                                <span class="paginador__btn" aria-hidden="true"><i class="fa-solid fa-chevron-right"></i></span>
                            </li>
                        @endif
                    </ul>
                </nav>
            @endif
        </div>
    </div>
@endif
