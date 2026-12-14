@props(['id', 'mensaje' => 'Este bloqueo se solapa con las siguientes citas. Si continúas, quedarán marcadas como "Por reprogramar".'])

<div class="modal" id="{{ $id }}" hidden aria-hidden="true" role="dialog" aria-modal="true">
    <div class="modal__backdrop" id="{{ $id }}-backdrop"></div>
    <div class="modal__dialog" role="document">
        <header class="modal__header">
            <h2 class="modal__title"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Citas afectadas</h2>
            <button type="button" class="modal__close" id="{{ $id }}-close" aria-label="Cerrar">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </header>
        <div class="modal__body">
            <p class="modal__text">{{ $mensaje }}</p>
            <ul class="modal-citas-afectadas__lista" id="{{ $id }}-lista"></ul>
        </div>
        <footer class="modal__footer">
            <button type="button" class="btn btn--ghost" id="{{ $id }}-cancelar">Cancelar</button>
            <button type="button" class="btn btn--primary" id="{{ $id }}-confirmar">
                <i class="fa-solid fa-check" aria-hidden="true"></i>
                <span id="{{ $id }}-confirmar-texto">Guardar y marcar</span>
            </button>
        </footer>
    </div>
</div>
