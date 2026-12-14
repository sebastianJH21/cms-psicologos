(() => {
    const normalizar = (texto) => texto.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();

    const iniciar = (wrap) => {
        const btn = wrap.querySelector('.selector-prefijo__btn');
        const panel = wrap.querySelector('.selector-prefijo__panel');
        const buscar = wrap.querySelector('.selector-prefijo__buscar');
        const vacio = wrap.querySelector('.selector-prefijo__vacio');
        const opciones = Array.from(wrap.querySelectorAll('.selector-prefijo__opcion'));
        const hidden = wrap.querySelector('input[type="hidden"]');
        const flagImg = btn.querySelector('.selector-prefijo__bandera');
        const codeSpan = btn.querySelector('.selector-prefijo__codigo');

        let resaltada = -1;

        const visibles = () => opciones.filter((li) => !li.hidden);

        const cerrar = () => {
            panel.hidden = true;
            btn.setAttribute('aria-expanded', 'false');
            resaltada = -1;
        };

        const resaltar = (indice) => {
            const vis = visibles();
            opciones.forEach((li) => li.classList.remove('selector-prefijo__opcion--resaltada'));
            resaltada = indice;
            const actual = vis[indice];
            if (actual) {
                actual.classList.add('selector-prefijo__opcion--resaltada');
                actual.scrollIntoView({ block: 'nearest' });
                buscar.setAttribute('aria-activedescendant', actual.id);
            } else {
                buscar.removeAttribute('aria-activedescendant');
            }
        };

        const filtrar = (texto) => {
            const q = normalizar(texto.trim());
            let algunaVisible = false;
            opciones.forEach((li) => {
                const coincide = q === '' || li.dataset.texto.includes(q);
                li.hidden = !coincide;
                if (coincide) algunaVisible = true;
            });
            vacio.hidden = algunaVisible;
            resaltar(0);
        };

        const abrir = () => {
            if (btn.disabled) return;
            panel.hidden = false;
            btn.setAttribute('aria-expanded', 'true');
            buscar.value = '';
            filtrar('');
            buscar.focus();
        };

        const seleccionar = (li) => {
            hidden.value = li.dataset.valor;
            flagImg.src = li.querySelector('img').src;
            codeSpan.textContent = li.dataset.valor;
            opciones.forEach((o) => o.setAttribute('aria-selected', o === li ? 'true' : 'false'));
            btn.setAttribute('aria-label', 'Prefijo del país: ' + li.querySelector('.selector-prefijo__nombre').textContent + ' ' + li.dataset.valor);
            hidden.dispatchEvent(new Event('change', { bubbles: true }));
            cerrar();
            btn.focus();
        };

        btn.addEventListener('click', () => {
            if (panel.hidden) abrir(); else cerrar();
        });

        buscar.addEventListener('input', () => filtrar(buscar.value));

        buscar.addEventListener('keydown', (evento) => {
            const vis = visibles();
            if (evento.key === 'ArrowDown') {
                evento.preventDefault();
                resaltar(Math.min(resaltada + 1, vis.length - 1));
            } else if (evento.key === 'ArrowUp') {
                evento.preventDefault();
                resaltar(Math.max(resaltada - 1, 0));
            } else if (evento.key === 'Enter') {
                evento.preventDefault();
                const actual = vis[resaltada];
                if (actual) seleccionar(actual);
            } else if (evento.key === 'Escape') {
                evento.preventDefault();
                cerrar();
                btn.focus();
            }
        });

        opciones.forEach((li) => {
            li.addEventListener('click', () => seleccionar(li));
        });

        document.addEventListener('click', (evento) => {
            if (!wrap.contains(evento.target)) cerrar();
        });
    };

    document.querySelectorAll('[data-selector-prefijo]').forEach(iniciar);
})();
