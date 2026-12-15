function crearModalCitasAfectadas(id) {
    const modal = document.getElementById(id);
    if (!modal) return null;

    const lista = document.getElementById(`${id}-lista`);
    const confirmarTexto = document.getElementById(`${id}-confirmar-texto`);
    let accionPendiente = null;

    const cerrar = () => {
        modal.hidden = true;
        modal.setAttribute('aria-hidden', 'true');
        accionPendiente = null;
    };

    const mostrar = (data, onConfirmar) => {
        if (lista) {
            while (lista.firstChild) lista.removeChild(lista.firstChild);
            (data.citas || []).forEach((c) => {
                const li = document.createElement('li');
                li.appendChild(document.createTextNode(`${c.paciente} — ${c.fecha} ${c.hora}`));
                lista.appendChild(li);
            });
        }
        if (confirmarTexto) {
            const total = data.total || 0;
            confirmarTexto.textContent = `Guardar y marcar ${total} ${total === 1 ? 'cita' : 'citas'} para reprogramar`;
        }
        accionPendiente = onConfirmar;
        modal.hidden = false;
        modal.setAttribute('aria-hidden', 'false');
    };

    document.getElementById(`${id}-close`)?.addEventListener('click', cerrar);
    document.getElementById(`${id}-cancelar`)?.addEventListener('click', cerrar);
    document.getElementById(`${id}-backdrop`)?.addEventListener('click', cerrar);
    document.getElementById(`${id}-confirmar`)?.addEventListener('click', async () => {
        const accion = accionPendiente;
        cerrar();
        if (accion) await accion();
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.hidden) cerrar();
    });

    return { mostrar, cerrar };
}
