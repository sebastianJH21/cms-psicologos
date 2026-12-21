(() => {
    const crearBoton = (etiqueta, { activo, deshabilitado, icono, onClick } = {}) => {
        const boton = document.createElement('button');
        boton.type = 'button';
        boton.className = 'paginador__btn' + (activo ? ' is-active' : '');
        boton.disabled = Boolean(deshabilitado);

        if (icono) {
            const i = document.createElement('i');
            i.className = icono;
            i.setAttribute('aria-hidden', 'true');
            boton.appendChild(i);
            boton.setAttribute('aria-label', etiqueta);
        } else {
            boton.textContent = etiqueta;
        }

        if (activo) boton.setAttribute('aria-current', 'page');
        if (onClick && !deshabilitado) boton.addEventListener('click', onClick);

        return boton;
    };

    /* =========================================================
       Modo cliente: filas ya renderizadas por el servidor,
       se reparten en el navegador sin peticiones adicionales
       (usado por Facturación: movimientos/ingresos/gastos del mes).
       ========================================================= */
    const crearPaginadorCliente = (id, tamanoInicial = 10) => {
        const envoltorio = document.querySelector(`[data-tabla-wrapper="${id}"]`);
        const pie = document.querySelector(`[data-paginador-cliente="${id}"]`);
        if (!envoltorio || !pie) return null;

        const filas = Array.from(envoltorio.querySelectorAll('tbody tr'));
        const info = pie.querySelector('[data-paginador-info]');
        const nav = pie.querySelector('[data-paginador-nav]');
        const selectorTamano = pie.querySelector('[data-paginador-tamano]');

        let tamanoPagina = tamanoInicial;
        let paginaActual = 1;
        let predicado = () => true;

        const render = () => {
            const activas = filas.filter(predicado);
            const total = activas.length;
            const totalPaginas = Math.max(1, Math.ceil(total / tamanoPagina));
            paginaActual = Math.min(Math.max(paginaActual, 1), totalPaginas);

            filas.forEach((fila) => { fila.hidden = true; });

            const inicio = (paginaActual - 1) * tamanoPagina;
            activas.slice(inicio, inicio + tamanoPagina).forEach((fila) => { fila.hidden = false; });

            if (info) {
                info.textContent = total === 0
                    ? 'Sin resultados'
                    : `Mostrando ${inicio + 1}–${Math.min(inicio + tamanoPagina, total)} de ${total}`;
            }

            if (!nav) return;
            while (nav.firstChild) nav.removeChild(nav.firstChild);
            if (totalPaginas <= 1) return;

            const lista = document.createElement('ul');
            lista.className = 'paginador__lista';

            lista.appendChild(crearBoton('Anterior', {
                icono: 'fa-solid fa-chevron-left',
                deshabilitado: paginaActual === 1,
                onClick: () => { paginaActual--; render(); },
            }));

            const numeros = [];
            for (let p = 1; p <= totalPaginas; p++) {
                if (p === 1 || p === totalPaginas || Math.abs(p - paginaActual) <= 1) {
                    numeros.push(p);
                } else if (numeros.at(-1) !== '…') {
                    numeros.push('…');
                }
            }

            numeros.forEach((n) => {
                if (n === '…') {
                    const puntos = document.createElement('span');
                    puntos.className = 'paginador__ellipsis';
                    puntos.textContent = '…';
                    lista.appendChild(puntos);
                } else {
                    lista.appendChild(crearBoton(String(n), {
                        activo: n === paginaActual,
                        onClick: () => { paginaActual = n; render(); },
                    }));
                }
            });

            lista.appendChild(crearBoton('Siguiente', {
                icono: 'fa-solid fa-chevron-right',
                deshabilitado: paginaActual === totalPaginas,
                onClick: () => { paginaActual++; render(); },
            }));

            nav.appendChild(lista);
        };

        if (selectorTamano) {
            selectorTamano.value = String(tamanoPagina);
            selectorTamano.addEventListener('change', () => {
                tamanoPagina = parseInt(selectorTamano.value, 10) || 10;
                paginaActual = 1;
                render();
            });
        }

        render();

        return {
            setFiltro(nuevoPredicado) {
                predicado = nuevoPredicado;
                paginaActual = 1;
                render();
            },
        };
    };

    window.crearPaginadorCliente = crearPaginadorCliente;

    /* =========================================================
       Modo servidor: listas paginadas por Eloquent. El selector
       de tamaño reconstruye la URL actual (conserva filtros/orden)
       y navega, o avisa a la página si es una lista con AJAX.
       ========================================================= */
    document.addEventListener('change', (e) => {
        const select = e.target.closest('[data-paginador-tamano]');
        if (!select) return;

        const contenedor = select.closest('[data-paginador]:not([data-paginador-cliente])');
        if (!contenedor) return;

        const url = new URL(window.location.href);
        url.searchParams.set('por_pagina', select.value);

        Array.from(url.searchParams.keys())
            .filter((clave) => clave === 'page' || clave.startsWith('pagina'))
            .forEach((clave) => url.searchParams.delete(clave));

        if (contenedor.hasAttribute('data-paginador-ajax')) {
            contenedor.dispatchEvent(new CustomEvent('paginador:cambio', {
                bubbles: true,
                detail: { url: url.toString() },
            }));
            return;
        }

        window.location.href = url.toString();
    });
})();
