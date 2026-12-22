(() => {
    const cfg = window.CalendarioConfig;

    const MESES = ['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
    const DIAS_CABECERA = ['Lun','Mar','Mié','Jue','Vie','Sáb','Dom'];
    // Vista Semana empieza en domingo (ver inicioSemana), así que necesita su propio orden.
    const DIAS_CABECERA_DOM = ['Dom','Lun','Mar','Mié','Jue','Vie','Sáb'];
    // Debe coincidir con el alto de hora usado en calendario.css (.cal-dia-grid__cuerpo)
    const HOUR_HEIGHT_REM = 6;

    // ─── Persistencia en localStorage ───────────────────────────────────────────
    const LS_VISTA = 'agendercms_cal_vista';
    const guardarVista = (v) => { try { localStorage.setItem(LS_VISTA, v); } catch (_) {} };
    const cargarVistaPersistida = () => {
        try { return localStorage.getItem(LS_VISTA) || 'month'; } catch (_) { return 'month'; }
    };

    // ─── Estado ─────────────────────────────────────────────────────────────────
    const hoy = new Date();
    let vistaActual = cargarVistaPersistida();
    let añoActual = hoy.getFullYear();
    let mesActual = hoy.getMonth();       // 0-11
    let fechaDia = new Date(hoy);         // para vista día
    let eventosPorGuid = {};

    // ─── DOM refs ────────────────────────────────────────────────────────────────
    const root = document.getElementById('calendario-root');
    const toolbarEl = document.querySelector('.cal-toolbar');
    const tituloPeriodo = document.getElementById('cal-titulo-periodo');
    const selectMes = document.getElementById('cal-select-mes');
    const btnPrev = document.getElementById('cal-prev');
    const btnNext = document.getElementById('cal-next');

    // Modal 2: Nueva cita
    const modalNueva = document.getElementById('cal-nueva-modal');
    const modalNuevaBackdrop = document.getElementById('cal-nueva-backdrop');
    const modalNuevaClose = document.getElementById('cal-nueva-close');
    const modalNuevaCancelar = document.getElementById('cal-nueva-cancelar');
    const modalNuevaGuardar = document.getElementById('cal-nueva-guardar');

    // Modal 3: Detalle de cita
    const modalCitaDetalle = document.getElementById('cal-cita-detalle-modal');
    const modalCitaBackdrop = document.getElementById('cal-cita-detalle-backdrop');
    const modalCitaClose = document.getElementById('cal-cita-detalle-close');
    const modalCitaCancelar = document.getElementById('cal-cita-detalle-cancelar');
    const modalCitaGuardar = document.getElementById('cal-cita-detalle-guardar');
    const linkDetalle = document.getElementById('cal-link-detalle');
    const selectEstadoDetalle = document.getElementById('cal-d-estado-select');
    const errorDetalle = document.getElementById('cal-d-error');
    const okDetalle = document.getElementById('cal-d-ok');

    // Modal 4: Detalle de evento extra
    const modalEvDet = document.getElementById('cal-evento-detalle-modal');
    const modalEvDetBackdrop = document.getElementById('cal-evento-detalle-backdrop');
    const modalEvDetClose = document.getElementById('cal-evento-detalle-close');
    const modalEvDetBorrar = document.getElementById('cal-evd-borrar');
    const modalEvDetAceptar = document.getElementById('cal-evd-aceptar');
    const errorEvDetalle = document.getElementById('cal-evd-error');

    const btnNueva = document.getElementById('btn-nueva-cita');

    let detalleGuidActual = null;
    let estadoOriginal = null;
    let eventoIdActual = null;
    let eventoDetalleActual = null;

    // ─── Helpers fecha ───────────────────────────────────────────────────────────
    const pad = (n) => String(n).padStart(2, '0');

    const toMinutos = (hhmm) => {
        const [h, m] = hhmm.split(':').map(Number);
        return h * 60 + m;
    };

    // Semana empieza en domingo. Única fuente de este cálculo: la usan la cabecera,
    // la petición de eventos y la vista Semana, para que nunca puedan desincronizarse.
    const inicioSemana = (fecha) => {
        const d = new Date(fecha);
        d.setHours(0, 0, 0, 0);
        d.setDate(d.getDate() - d.getDay());
        return d;
    };
    const finSemana = (fecha) => {
        const d = inicioSemana(fecha);
        d.setDate(d.getDate() + 6);
        return d;
    };

    const toDatetimeLocal = (date) => {
        const d = date instanceof Date ? date : new Date(date);
        return `${d.getFullYear()}-${pad(d.getMonth()+1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
    };

    const addMinutes = (dtLocal, mins) => {
        const d = new Date(dtLocal);
        d.setMinutes(d.getMinutes() + mins);
        return toDatetimeLocal(d);
    };

    const duracionActual = () => {
        const modalidad = document.getElementById('cal-modalidad').value;
        return modalidad === 'online' ? cfg.duracionOnline : cfg.duracionPresencial;
    };

    const datetimeLocalToSQL = (val) => {
        if (!val) return '';
        const d = new Date(val);
        return `${d.getFullYear()}-${pad(d.getMonth()+1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}:00`;
    };

    const formatDisplay = (dateStr, startStr, endStr, endDateStr) => {
        const d = new Date(dateStr);
        const dia = d.toLocaleDateString('es-ES', { weekday:'long', day:'numeric', month:'long', year:'numeric' });
        if (endDateStr && endDateStr !== dateStr) {
            const dFin = new Date(endDateStr);
            const diaFin = dFin.toLocaleDateString('es-ES', { weekday:'long', day:'numeric', month:'long', year:'numeric' });
            return `${dia}, ${startStr} – ${diaFin}, ${endStr}`;
        }
        return `${dia}, ${startStr} – ${endStr}`;
    };

    // ─── Fetch ───────────────────────────────────────────────────────────────────
    const fetchJSON = async (url, opts = {}) => {
        const resp = await fetch(url, {
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': cfg.csrfToken,
                'Accept': 'application/json',
                ...(opts.headers || {}),
            },
            ...opts,
        });
        const data = await resp.json().catch(() => ({}));
        return { ok: resp.ok, data };
    };

    const cargarEventos = async (start, end) => {
        const url = new URL(cfg.eventosUrl);
        url.searchParams.set('start', start);
        url.searchParams.set('end', end);
        const { ok, data } = await fetchJSON(url.toString(), { method: 'GET' });
        if (!ok) return [];
        eventosPorGuid = {};
        data.forEach((e) => { eventosPorGuid[e.guid] = e; });
        return data;
    };

    // ─── Festivos (bloqueados por defecto, independientes de citas/eventos) ──────
    let festivosPorFecha = {};
    const cargarFestivos = async (start, end) => {
        const url = new URL(cfg.festivosUrl);
        url.searchParams.set('start', start);
        url.searchParams.set('end', end);
        const { ok, data } = await fetchJSON(url.toString(), { method: 'GET' });
        festivosPorFecha = {};
        if (ok) data.forEach((f) => { festivosPorFecha[f.fecha] = f; });
    };

    // Festivo habilitado: aro verde discreto en el número (se deja igual que antes).
    // Festivo bloqueado: sin marca visible en el número; la casilla que lo contiene
    // (celda de Mes, franja de Semana/Día) se pinta aparte, en el mismo gris que las
    // casillas deshabilitadas (ver aplicarFestivoCasilla).
    const pintarFestivoEnDia = (numEl, fechaStr) => {
        const f = festivosPorFecha[fechaStr];
        if (!f) return;
        if (f.habilitado) {
            numEl.classList.add('cal-mes-grid__num--festivo-abierto');
            numEl.title = `${f.nombre} (atiendes este día)`;
            numEl.setAttribute('aria-label', numEl.title);
        }
    };

    const aplicarFestivoCasilla = (el, fechaStr, claseBloqueo) => {
        const f = festivosPorFecha[fechaStr];
        if (!f || f.habilitado) return;
        el.classList.add(claseBloqueo);
        const etiqueta = `${f.nombre} (bloqueado)`;
        el.title = el.title ? `${el.title} — ${etiqueta}` : etiqueta;
        el.setAttribute('aria-label', el.title);
    };

    // expandirOcurrencias() viene de calendario-ocurrencias.js (cargado antes que este fichero).
    const expandirOcurrencias = window.expandirOcurrencias;

    // ─── Actualizar título y selector de mes ─────────────────────────────────────
    const actualizarToolbar = () => {
        // En móvil (ver calendario.css) el selector de mes ya basta para "month"; en
        // "day"/"week" la fecha o el rango solo se ve en este título, así que no se oculta.
        if (toolbarEl) toolbarEl.dataset.vista = vistaActual;

        if (vistaActual === 'month') {
            tituloPeriodo.textContent = `${MESES[mesActual]} ${añoActual}`;
        } else if (vistaActual === 'week') {
            const domingo = inicioSemana(fechaDia);
            const sabado = finSemana(fechaDia);
            const opts = { day: 'numeric', month: 'short' };
            tituloPeriodo.textContent = `${domingo.toLocaleDateString('es-ES', opts)} – ${sabado.toLocaleDateString('es-ES', opts)} ${sabado.getFullYear()}`;
        } else {
            tituloPeriodo.textContent = fechaDia.toLocaleDateString('es-ES', { weekday:'long', day:'numeric', month:'long', year:'numeric' });
            if (vistaActual === 'day' && periodoIncluyeHoy()) {
                tituloPeriodo.appendChild(document.createTextNode(' '));
                const badge = document.createElement('span');
                badge.className = 'badge cal-dia-hoy-badge';
                badge.textContent = 'Hoy';
                tituloPeriodo.appendChild(badge);
            }
            if (vistaActual === 'day') {
                const f = festivosPorFecha[fechaStrDe(fechaDia)];
                if (f && f.habilitado) {
                    tituloPeriodo.appendChild(document.createTextNode(' '));
                    const badge = document.createElement('span');
                    badge.className = 'badge cal-dia-festivo-badge cal-dia-festivo-badge--abierto';
                    badge.textContent = `${f.nombre} (atiendes)`;
                    tituloPeriodo.appendChild(badge);
                }
            }
        }

        selectMes.value = vistaActual === 'month' ? mesActual : fechaDia.getMonth();
    };

    // ─── Vista MES (grid propio) ─────────────────────────────────────────────────
    const renderMes = (eventos) => {
        while (root.firstChild) root.removeChild(root.firstChild);
        root.className = 'cal-mes-grid';

        // Cabecera días
        const cabecera = document.createElement('div');
        cabecera.className = 'cal-mes-grid__cabecera';
        DIAS_CABECERA.forEach((d) => {
            const cel = document.createElement('div');
            cel.className = 'cal-mes-grid__cab-dia';
            cel.textContent = d;
            cabecera.appendChild(cel);
        });
        root.appendChild(cabecera);

        // Agrupar eventos por fecha
        const eventosPorFecha = {};
        eventos.forEach((ev) => {
            if (!eventosPorFecha[ev.date]) eventosPorFecha[ev.date] = [];
            eventosPorFecha[ev.date].push(ev);
        });

        // Celdas del mes
        const primerDia = new Date(añoActual, mesActual, 1);
        const ultimoDia = new Date(añoActual, mesActual + 1, 0);
        const inicioGrid = (primerDia.getDay() + 6) % 7; // lunes = 0
        const totalCeldas = Math.ceil((inicioGrid + ultimoDia.getDate()) / 7) * 7;

        const cuerpo = document.createElement('div');
        cuerpo.className = 'cal-mes-grid__cuerpo';

        for (let i = 0; i < totalCeldas; i++) {
            const cel = document.createElement('div');
            cel.className = 'cal-mes-grid__celda';

            const dayNum = i - inicioGrid + 1;
            if (dayNum < 1 || dayNum > ultimoDia.getDate()) {
                cel.classList.add('cal-mes-grid__celda--fuera');
            } else {
                const fechaStr = `${añoActual}-${pad(mesActual + 1)}-${pad(dayNum)}`;
                cel.classList.add('cal-mes-grid__celda--activa');
                cel.title = `Ver día ${dayNum}`;

                const numEl = document.createElement('span');
                numEl.className = 'cal-mes-grid__num';
                numEl.textContent = dayNum;

                const esHoy = hoy.getFullYear() === añoActual && hoy.getMonth() === mesActual && hoy.getDate() === dayNum;
                if (esHoy) numEl.classList.add('cal-mes-grid__num--hoy');
                pintarFestivoEnDia(numEl, fechaStr);
                aplicarFestivoCasilla(cel, fechaStr, 'cal-mes-grid__celda--festivo');
                cel.appendChild(numEl);

                const evs = eventosPorFecha[fechaStr] || [];
                evs.slice(0, 3).forEach((ev) => {
                    const chip = crearChipEvento(ev);
                    cel.appendChild(chip);
                });
                if (evs.length > 3) {
                    const mas = document.createElement('span');
                    mas.className = 'cal-mes-grid__mas';
                    mas.textContent = `+${evs.length - 3} más`;
                    cel.appendChild(mas);
                }

                // Click en la celda (fuera del chip) → abre vista día para esa fecha
                cel.addEventListener('click', (e) => {
                    if (e.target.closest('.cal-mes-chip')) return;
                    fechaDia = new Date(añoActual, mesActual, dayNum);
                    cambiarVista('day');
                });
            }

            cuerpo.appendChild(cel);
        }

        root.appendChild(cuerpo);
    };

    // ─── Fondo del chip: vivo y saturado, texto siempre blanco ────────────────────
    // Decisión de diseño (2026-12-18, a petición del usuario): el texto es SIEMPRE
    // blanco, sin excepciones. El fondo se queda en el color elegido al crear la
    // cita/evento tal cual (vivo) si ya cumple WCAG AA (contraste >= 4.5:1 con
    // blanco); si no, se OSCURECE (nunca se aclara con blanco, que apaga el color)
    // en pasos pequeños hasta cumplir o hasta un máximo del 40%. La paleta fija de
    // estados de cita ya viene en CalendarioController con hex que cumplen sin
    // ajuste; este cálculo cubre los colores libres de los eventos manuales. Las
    // rayas se calculan sobre el fondo ya resuelto, más sutiles en tonos ámbar/
    // amarillo (que se perciben más claros a igual luminancia) para no ensuciarlos.
    const CHIP_CONTRASTE_MIN = 4.5;
    const CHIP_AJUSTE_PASO = 0.01;
    const CHIP_AJUSTE_MAX = 0.4;
    const hexARgb = (hex) => {
        const h = hex.replace('#', '');
        return [0, 2, 4].map((i) => parseInt(h.slice(i, i + 2), 16));
    };
    const rgbAHex = (rgb) => '#' + rgb.map((c) => Math.max(0, Math.min(255, Math.round(c))).toString(16).padStart(2, '0')).join('');
    const luminanciaRelativa = ([r, g, b]) => {
        const [R, G, B] = [r, g, b].map((c) => {
            const s = c / 255;
            return s <= 0.03928 ? s / 12.92 : Math.pow((s + 0.055) / 1.055, 2.4);
        });
        return 0.2126 * R + 0.7152 * G + 0.0722 * B;
    };
    const contraste = (rgb1, rgb2) => {
        const l1 = luminanciaRelativa(rgb1) + 0.05;
        const l2 = luminanciaRelativa(rgb2) + 0.05;
        return Math.max(l1, l2) / Math.min(l1, l2);
    };
    const BLANCO = [255, 255, 255];
    // Solo oscurece (mezcla con negro en la fracción |t|); nunca aclara con blanco.
    const mezclarColor = (rgb, t) => rgb.map((c) => c * (1 + t));
    const hueDe = ([r, g, b]) => {
        const [R, G, B] = [r / 255, g / 255, b / 255];
        const max = Math.max(R, G, B);
        const min = Math.min(R, G, B);
        if (max === min) return 0;
        const d = max - min;
        let h;
        if (max === R) h = (G - B) / d + (G < B ? 6 : 0);
        else if (max === G) h = (B - R) / d + 2;
        else h = (R - G) / d + 4;
        return h * 60;
    };
    const resolverColorChip = (hex) => {
        const rgb = hexARgb(hex);
        for (let mag = 0; mag <= CHIP_AJUSTE_MAX + 1e-9; mag += CHIP_AJUSTE_PASO) {
            const fondo = mezclarColor(rgb, -mag);
            if (contraste(fondo, BLANCO) >= CHIP_CONTRASTE_MIN) return { fondo };
        }
        return { fondo: mezclarColor(rgb, -CHIP_AJUSTE_MAX) };
    };
    const aplicarColorChip = (el, hex) => {
        const { fondo } = resolverColorChip(hex);
        const hue = hueDe(fondo);
        const esAmbar = hue >= 20 && hue <= 65;
        const raya = mezclarColor(fondo, esAmbar ? -0.2 : -0.35);
        el.style.setProperty('--chip-bg', rgbAHex(fondo));
        el.style.setProperty('--chip-text', '#fff');
        el.style.setProperty('--chip-stripe', rgbAHex(raya));
    };

    // Regla visual única compartida por Mes/Día/Semana: fondo aclarado del color
    // elegido al crear la cita/evento, con rayas diagonales más oscuras del mismo
    // tono (ver calendario.css). crearChipEvento() la aplica en Mes; crearEventoDia()
    // (abajo) la aplica en la rejilla de horas de Día y Semana.
    const crearChipEvento = (ev) => {
        const chip = document.createElement('button');
        chip.type = 'button';
        chip.className = 'cal-mes-chip';
        aplicarColorChip(chip, ev.color);
        chip.textContent = ev.title;
        chip.addEventListener('click', (e) => {
            e.preventDefault();
            abrirDetalle(eventosPorGuid[ev.guid] || ev);
        });
        return chip;
    };

    // ─── Scroll a la hora actual (día/semana) ────────────────────────────────────
    const periodoIncluyeHoy = () => {
        const h = new Date();
        h.setHours(0, 0, 0, 0);
        if (vistaActual === 'day') {
            const f = new Date(fechaDia);
            f.setHours(0, 0, 0, 0);
            return f.getTime() === h.getTime();
        }
        if (vistaActual === 'week') {
            const domingo = inicioSemana(fechaDia);
            const sabado = finSemana(fechaDia);
            sabado.setHours(23, 59, 59, 999);
            return h >= domingo && h <= sabado;
        }
        return false;
    };

    // ─── Vista DÍA (grid propio de horas) ────────────────────────────────────────
    const calcularColumnas = (eventos) => {
        const lista = eventos.map((ev) => {
            const inicio = toMinutos(ev.start);
            return { ev, inicio, fin: Math.max(toMinutos(ev.end), inicio + 1) };
        }).sort((a, b) => a.inicio - b.inicio || a.fin - b.fin);

        // Agrupa en "racimos" de eventos solapados en cadena y reparte columnas dentro
        // de cada uno (barrido clásico para vistas tipo Día con eventos simultáneos).
        let racimo = [];
        let finRacimo = -1;
        const racimos = [];
        lista.forEach((item) => {
            if (racimo.length && item.inicio >= finRacimo) {
                racimos.push(racimo);
                racimo = [];
                finRacimo = -1;
            }
            racimo.push(item);
            finRacimo = Math.max(finRacimo, item.fin);
        });
        if (racimo.length) racimos.push(racimo);

        racimos.forEach((grupo) => {
            const finColumnas = [];
            grupo.forEach((item) => {
                let col = finColumnas.findIndex((fin) => fin <= item.inicio);
                if (col === -1) { col = finColumnas.length; finColumnas.push(item.fin); }
                else { finColumnas[col] = item.fin; }
                item.col = col;
            });
            grupo.forEach((item) => { item.numColumnas = finColumnas.length; });
        });

        return lista;
    };

    // sobreBloque: la cita se dibuja encima de un evento de día completo que ocupa
    // el mismo día (ver pintarEventos) — un poco más estrecha para que se note que
    // hay un bloque de color detrás.
    const crearEventoDia = (item, sobreBloque = false) => {
        const { ev, inicio, fin, col, numColumnas } = item;
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'cal-dia-evento';
        aplicarColorChip(btn, ev.color);
        btn.style.top = `${(inicio / 60) * HOUR_HEIGHT_REM}rem`;
        btn.style.height = `${(Math.max(fin - inicio, 25) / 60) * HOUR_HEIGHT_REM}rem`;
        const inset = sobreBloque ? 0.5 : 0;
        btn.style.left = `calc(${col} * (100% / ${numColumnas}) + ${inset}rem)`;
        btn.style.width = `calc((100% / ${numColumnas}) - 0.3rem - ${inset * 2}rem)`;

        const hora = document.createElement('span');
        hora.className = 'cal-dia-evento__hora';
        hora.textContent = `${ev.start}–${ev.end}`;
        const titulo = document.createElement('span');
        titulo.className = 'cal-dia-evento__titulo';
        titulo.textContent = ev.title;
        btn.appendChild(hora);
        btn.appendChild(titulo);

        btn.addEventListener('click', () => abrirDetalle(eventosPorGuid[ev.guid] || ev));
        return btn;
    };

    // Ocurrencia que ocupa el día completo (p. ej. día intermedio de un evento de
    // varios días).
    const esTodoElDia = (ev) => ev.start === '00:00' && ev.end === '23:59';
    // Solo un evento extra (nunca una cita) de día completo se trata como "bloque" de
    // fondo: se dibuja a todo lo ancho, de 00:00 a 23:59, y las citas/eventos con hora
    // de ese día se dibujan encima (crearEventoDia con sobreBloque).
    const esBloqueDiaCompleto = (ev) => ev.tipo === 'evento' && esTodoElDia(ev);

    const pintarEventos = (eventos, contenedor) => {
        const bloques = eventos.filter(esBloqueDiaCompleto);
        const normales = eventos.filter((ev) => !esBloqueDiaCompleto(ev));
        const sobreBloque = bloques.length > 0;

        calcularColumnas(bloques).forEach((item) => contenedor.appendChild(crearEventoDia(item)));
        calcularColumnas(normales).forEach((item) => contenedor.appendChild(crearEventoDia(item, sobreBloque)));
    };

    const crearLineaAhora = () => {
        const ahora = new Date();
        const linea = document.createElement('div');
        linea.className = 'cal-dia-grid__ahora';
        linea.style.top = `${((ahora.getHours() * 60 + ahora.getMinutes()) / 60) * HOUR_HEIGHT_REM}rem`;
        const punto = document.createElement('span');
        punto.className = 'cal-dia-grid__ahora-punto';
        linea.appendChild(punto);
        return linea;
    };

    const renderDia = (eventos) => {
        while (root.firstChild) root.removeChild(root.firstChild);
        root.className = 'cal-dia-grid';

        const scroll = document.createElement('div');
        scroll.className = 'cal-dia-grid__scroll';

        const cuerpo = document.createElement('div');
        cuerpo.className = 'cal-dia-grid__cuerpo';
        cuerpo.style.height = `${24 * HOUR_HEIGHT_REM}rem`;
        aplicarFestivoCasilla(cuerpo, fechaStrDe(fechaDia), 'cal-dia-grid__cuerpo--festivo');

        for (let h = 0; h < 24; h++) {
            const etiqueta = document.createElement('span');
            etiqueta.className = 'cal-dia-grid__hora-label';
            etiqueta.style.top = `${h * HOUR_HEIGHT_REM}rem`;
            etiqueta.textContent = `${pad(h)}:00`;
            cuerpo.appendChild(etiqueta);
        }

        const capaEventos = document.createElement('div');
        capaEventos.className = 'cal-dia-grid__eventos';
        pintarEventos(eventos, capaEventos);

        if (periodoIncluyeHoy()) {
            capaEventos.appendChild(crearLineaAhora());
        }

        cuerpo.appendChild(capaEventos);
        scroll.appendChild(cuerpo);
        root.appendChild(scroll);
    };

    // Hora por defecto a la que abrir la rejilla cuando el día/semana mostrado no
    // incluye la hora actual (horario de trabajo habitual).
    const HORA_TRABAJO_DEFECTO = 8;

    const scrollToCurrentHour = () => {
        if (vistaActual !== 'day' && vistaActual !== 'week') return;
        const [hora, minutos] = periodoIncluyeHoy()
            ? [new Date().getHours(), new Date().getMinutes()]
            : [HORA_TRABAJO_DEFECTO, 0];
        requestAnimationFrame(() => {
            const scrollEl = root.querySelector('.cal-dia-grid__scroll');
            if (!scrollEl) return;
            const fraccion = (hora * 60 + minutos) / (24 * 60);
            scrollEl.scrollTop = Math.max(0, scrollEl.scrollHeight * fraccion - scrollEl.clientHeight / 2);
        });
    };

    // ─── Vista SEMANA (grid propio, mismo criterio que renderDia) ────────────────
    const crearHuecoGutter = (texto = '') => {
        const hueco = document.createElement('span');
        hueco.className = 'cal-semana-grid__gutter';
        if (texto) hueco.textContent = texto;
        return hueco;
    };

    const fechaStrDe = (d) => `${d.getFullYear()}-${pad(d.getMonth()+1)}-${pad(d.getDate())}`;

    const renderSemana = (eventos) => {
        while (root.firstChild) root.removeChild(root.firstChild);
        root.className = 'cal-semana-grid';

        const domingo = inicioSemana(fechaDia);
        const dias = Array.from({ length: 7 }, (_, i) => {
            const d = new Date(domingo);
            d.setDate(d.getDate() + i);
            return d;
        });
        const hoyStr = fechaStrDe(hoy);

        const porDia = {};
        dias.forEach((d) => { porDia[fechaStrDe(d)] = []; });
        eventos.forEach((ev) => {
            if (porDia[ev.date]) porDia[ev.date].push(ev);
        });

        // Cabecera: día de la semana + número (resaltado "hoy" igual que en Mes)
        const cabecera = document.createElement('div');
        cabecera.className = 'cal-semana-grid__fila';
        cabecera.appendChild(crearHuecoGutter());
        dias.forEach((d) => {
            const cab = document.createElement('div');
            cab.className = 'cal-semana-grid__dia-cab';
            const nombre = document.createElement('span');
            nombre.className = 'cal-semana-grid__dia-nombre';
            nombre.textContent = DIAS_CABECERA_DOM[d.getDay()];
            const num = document.createElement('span');
            num.className = 'cal-mes-grid__num';
            if (fechaStrDe(d) === hoyStr) num.classList.add('cal-mes-grid__num--hoy');
            num.textContent = d.getDate();
            pintarFestivoEnDia(num, fechaStrDe(d));
            cab.appendChild(nombre);
            cab.appendChild(num);
            cabecera.appendChild(cab);
        });
        root.appendChild(cabecera);

        // Rejilla de horas: misma cabecera de horas que Día, una columna por día
        const scroll = document.createElement('div');
        scroll.className = 'cal-dia-grid__scroll';

        const cuerpo = document.createElement('div');
        cuerpo.className = 'cal-dia-grid__cuerpo';
        cuerpo.style.height = `${24 * HOUR_HEIGHT_REM}rem`;

        for (let h = 0; h < 24; h++) {
            const etiqueta = document.createElement('span');
            etiqueta.className = 'cal-dia-grid__hora-label';
            etiqueta.style.top = `${h * HOUR_HEIGHT_REM}rem`;
            etiqueta.textContent = `${pad(h)}:00`;
            cuerpo.appendChild(etiqueta);
        }

        const columnas = document.createElement('div');
        columnas.className = 'cal-semana-grid__columnas';
        dias.forEach((d) => {
            const col = document.createElement('div');
            col.className = 'cal-semana-grid__col';
            const fechaStrCol = fechaStrDe(d);
            aplicarFestivoCasilla(col, fechaStrCol, 'cal-semana-grid__col--festivo');
            pintarEventos(porDia[fechaStrCol], col);
            if (fechaStrCol === hoyStr) col.appendChild(crearLineaAhora());
            columnas.appendChild(col);
        });

        cuerpo.appendChild(columnas);
        scroll.appendChild(cuerpo);
        root.appendChild(scroll);
    };

    // ─── Renderizar según vista ────────────────────────────────────────────────────
    const renderizar = async () => {
        let start, end;

        if (vistaActual === 'month') {
            start = `${añoActual}-${pad(mesActual + 1)}-01`;
            const ultimo = new Date(añoActual, mesActual + 1, 0).getDate();
            end = `${añoActual}-${pad(mesActual + 1)}-${pad(ultimo)}`;
        } else if (vistaActual === 'week') {
            const domingo = inicioSemana(fechaDia);
            const sabado = finSemana(fechaDia);
            start = `${domingo.getFullYear()}-${pad(domingo.getMonth()+1)}-${pad(domingo.getDate())}`;
            end = `${sabado.getFullYear()}-${pad(sabado.getMonth()+1)}-${pad(sabado.getDate())}`;
        } else {
            const f = fechaDia;
            start = end = `${f.getFullYear()}-${pad(f.getMonth()+1)}-${pad(f.getDate())}`;
        }

        actualizarToolbar();
        const eventos = await cargarEventos(start, end);
        await cargarFestivos(start, end);
        actualizarToolbar(); // repinta el badge de festivo del día con los datos ya cargados
        // Se recorta a las ocurrencias del rango visible: un evento de varios días puede
        // empezar antes (o acabar después) de lo pedido, y la vista solo pinta ese rango.
        const ocurrencias = expandirOcurrencias(eventos).filter((o) => o.date >= start && o.date <= end);
        // Cada ocurrencia de un evento de varios días tiene su propio guid (ver
        // calendario-ocurrencias.js); aquí lo enlazamos al evento original para el click.
        ocurrencias.forEach((o) => {
            if (o.guidOriginal && eventosPorGuid[o.guidOriginal]) {
                eventosPorGuid[o.guid] = eventosPorGuid[o.guidOriginal];
            }
        });

        if (vistaActual === 'month') {
            renderMes(ocurrencias);
        } else if (vistaActual === 'day') {
            renderDia(ocurrencias);
            scrollToCurrentHour();
        } else if (vistaActual === 'week') {
            renderSemana(ocurrencias);
            scrollToCurrentHour();
        }
    };

    // ─── Navegación ───────────────────────────────────────────────────────────────
    const navegar = (dir) => {
        if (vistaActual === 'month') {
            mesActual += dir;
            if (mesActual < 0) { mesActual = 11; añoActual--; }
            if (mesActual > 11) { mesActual = 0; añoActual++; }
        } else if (vistaActual === 'week') {
            fechaDia.setDate(fechaDia.getDate() + dir * 7);
        } else {
            fechaDia.setDate(fechaDia.getDate() + dir);
        }
        renderizar();
    };

    const cambiarVista = (nuevaVista) => {
        vistaActual = nuevaVista;
        guardarVista(nuevaVista);
        if (nuevaVista === 'month') {
            añoActual = fechaDia.getFullYear();
            mesActual = fechaDia.getMonth();
        }
        document.querySelectorAll('.cal-vista-btn').forEach((btn) => {
            btn.classList.toggle('cal-vista-btn--active', btn.dataset.vista === nuevaVista);
        });
        renderizar();
    };

    // ═══════════════════════════════════════════════════════════════════════════
    // MODAL 2: NUEVA CITA
    // ═══════════════════════════════════════════════════════════════════════════
    const abrirNuevaCita = () => {
        limpiarErrores();
        const calNombre = document.getElementById('cal-nombre');
        const calTelefono = document.getElementById('cal-telefono');
        if (calNombre) { calNombre.value = ''; calNombre.readOnly = false; calNombre.classList.remove('form-input--locked'); }
        if (calTelefono) { calTelefono.value = ''; calTelefono.readOnly = false; calTelefono.classList.remove('form-input--locked'); }
        document.getElementById('cal-modalidad').value = 'presencial';
        document.getElementById('cal-estado').value = 'confirmada';
        document.getElementById('cal-motivo').value = '';
        const fieldPid = document.getElementById('cal-paciente-id');
        if (fieldPid) fieldPid.value = '';
        const sel = document.getElementById('cal-paciente-seleccionado');
        if (sel) { sel.hidden = true; while (sel.firstChild) sel.removeChild(sel.firstChild); }
        const dropdown = document.getElementById('cal-paciente-dropdown');
        if (dropdown) { dropdown.hidden = true; while (dropdown.firstChild) dropdown.removeChild(dropdown.firstChild); }

        const ahora = new Date();
        ahora.setSeconds(0, 0);
        ahora.setMinutes(Math.ceil(ahora.getMinutes() / 30) * 30);
        document.getElementById('cal-fecha-inicio').value = toDatetimeLocal(ahora);
        document.getElementById('cal-fecha-fin').value = addMinutes(toDatetimeLocal(ahora), duracionActual());
        calLockFecha();

        if (modalNueva) modalNueva.hidden = false;
        document.getElementById('cal-nombre').focus();
    };

    const cerrarNuevaCita = () => {
        if (modalNueva) modalNueva.hidden = true;
        limpiarErrores();
    };

    // ═══════════════════════════════════════════════════════════════════════════
    // MODAL 3: DETALLE DE CITA
    // ═══════════════════════════════════════════════════════════════════════════
    const abrirDetalleCita = (ev) => {
        if (errorDetalle) errorDetalle.hidden = true;
        if (okDetalle) okDetalle.classList.remove('is-visible');

        detalleGuidActual = ev.guid;

        const setTxt = (id, txt) => { const el = document.getElementById(id); if (el) el.textContent = txt || '—'; };
        setTxt('cal-d-nombre', ev.title);
        setTxt('cal-d-fecha', formatDisplay(ev.date, ev.start, ev.end, ev.endDate));
        setTxt('cal-d-modalidad', ev.modalidad || ev.location || '');

        const telDigits = (ev.telefono || '').replace(/[^+\d]/g, '');
        const ddTel = document.getElementById('cal-d-telefono');
        if (ddTel) {
            while (ddTel.firstChild) ddTel.removeChild(ddTel.firstChild);
            if (ev.telefono) {
                const aTel = document.createElement('a');
                aTel.href = 'tel:' + telDigits;
                aTel.className = 'cal-detalle__tel';
                aTel.textContent = ev.telefono;
                ddTel.appendChild(aTel);
            } else {
                ddTel.textContent = '—';
            }
        }

        const waRow = document.getElementById('cal-d-whatsapp-row');
        const waLink = document.getElementById('cal-d-whatsapp');
        const waTexto = document.getElementById('cal-d-whatsapp-texto');
        if (waRow && waLink) {
            if (ev.whatsapp) {
                const texto = ev.whatsapp_texto || 'WhatsApp';
                waLink.href = ev.whatsapp;
                if (waTexto) waTexto.textContent = texto;
                // aria-label/title no se ven, pero deben seguir diciendo "por WhatsApp" aunque el texto cambie por evento.
                waLink.setAttribute('aria-label', texto + ' por WhatsApp');
                waLink.setAttribute('title', texto + ' por WhatsApp');
                waRow.hidden = false;
            } else {
                waRow.hidden = true;
            }
        }

        if (selectEstadoDetalle) {
            selectEstadoDetalle.disabled = false;
            const valorClave = ev.estado_key || '';
            if (valorClave && [...selectEstadoDetalle.options].some((o) => o.value === valorClave)) {
                selectEstadoDetalle.value = valorClave;
            } else {
                const opt = [...selectEstadoDetalle.options].find((o) => o.text === ev.estado);
                if (opt) selectEstadoDetalle.value = opt.value;
            }
            estadoOriginal = selectEstadoDetalle.value;
        }

        const motivoRow = document.getElementById('cal-d-motivo-row');
        if (ev.motivo) {
            setTxt('cal-d-motivo', ev.motivo);
            if (motivoRow) motivoRow.hidden = false;
        } else if (motivoRow) {
            motivoRow.hidden = true;
        }

        if (linkDetalle) {
            if (ev.url) {
                linkDetalle.href = ev.url;
                linkDetalle.hidden = false;
            } else {
                linkDetalle.hidden = true;
            }
        }

        if (modalCitaDetalle) modalCitaDetalle.hidden = false;
    };

    const cerrarDetalleCita = () => {
        if (modalCitaDetalle) modalCitaDetalle.hidden = true;
        if (okDetalle) okDetalle.classList.remove('is-visible');
        if (errorDetalle) errorDetalle.hidden = true;
    };

    const guardarEstadoDetalle = async () => {
        if (!detalleGuidActual || !selectEstadoDetalle) return;
        if (errorDetalle) errorDetalle.hidden = true;
        if (okDetalle) okDetalle.classList.remove('is-visible');

        const nuevoEstado = selectEstadoDetalle.value;
        if (nuevoEstado === estadoOriginal) {
            if (okDetalle) {
                okDetalle.firstChild.nodeValue = ' Sin cambios';
                okDetalle.classList.add('is-visible');
            }
            return;
        }

        modalCitaGuardar.disabled = true;
        const url = `${cfg.actualizarBase}/${detalleGuidActual}`;
        const { ok, data } = await fetchJSON(url, {
            method: 'PATCH',
            body: JSON.stringify({ estado: nuevoEstado }),
        });
        modalCitaGuardar.disabled = false;

        if (!ok) {
            const msgs = Object.values(data.errors || {}).flat().join(' ');
            if (errorDetalle) {
                errorDetalle.textContent = msgs || 'Error al actualizar el estado.';
                errorDetalle.hidden = false;
            }
            return;
        }

        if (okDetalle) {
            okDetalle.firstChild.nodeValue = ' Estado actualizado';
            okDetalle.classList.add('is-visible');
        }
        estadoOriginal = nuevoEstado;
        renderizar();
    };

    // ═══════════════════════════════════════════════════════════════════════════
    // MODAL 4: DETALLE DE EVENTO EXTRA
    // ═══════════════════════════════════════════════════════════════════════════
    const abrirDetalleEvento = (ev) => {
        if (errorEvDetalle) errorEvDetalle.hidden = true;
        eventoIdActual = ev.evento_id || (ev.guid || '').replace(/^evt-/, '');
        eventoDetalleActual = ev;

        const setTxt = (id, txt) => { const el = document.getElementById(id); if (el) el.textContent = txt || '—'; };
        setTxt('cal-evd-titulo', ev.title);
        setTxt('cal-evd-fecha', formatDisplay(ev.date, ev.start, ev.end, ev.endDate));

        const ubicacionRow = document.getElementById('cal-evd-ubicacion-row');
        if (ev.location) {
            setTxt('cal-evd-ubicacion', ev.location);
            if (ubicacionRow) ubicacionRow.hidden = false;
        } else if (ubicacionRow) {
            ubicacionRow.hidden = true;
        }

        const descRow = document.getElementById('cal-evd-desc-row');
        if (ev.motivo || ev.description) {
            setTxt('cal-evd-desc', ev.motivo || ev.description);
            if (descRow) descRow.hidden = false;
        } else if (descRow) {
            descRow.hidden = true;
        }

        if (modalEvDet) modalEvDet.hidden = false;
    };

    const cerrarDetalleEvento = () => {
        if (modalEvDet) modalEvDet.hidden = true;
        if (errorEvDetalle) errorEvDetalle.hidden = true;
    };

    const borrarEvento = async () => {
        if (!eventoIdActual) return;
        const url = `${cfg.eventoExtraBase}/${eventoIdActual}`;
        modalEvDetBorrar.disabled = true;
        const { ok } = await fetchJSON(url, { method: 'DELETE' });
        modalEvDetBorrar.disabled = false;
        if (ok) {
            cerrarDetalleEvento();
            renderizar();
        } else if (errorEvDetalle) {
            errorEvDetalle.textContent = 'No se pudo borrar el evento.';
            errorEvDetalle.hidden = false;
        }
    };

    // Dispatcher: decide qué modal de detalle abrir según tipo
    const abrirDetalle = (ev) => {
        if (ev.tipo === 'evento') {
            abrirDetalleEvento(ev);
        } else {
            abrirDetalleCita(ev);
        }
    };

    const limpiarErrores = () => {
        ['cal-error-nombre','cal-error-telefono','cal-error-fecha','cal-error-solapamiento'].forEach((id) => {
            const el = document.getElementById(id);
            if (el) el.hidden = true;
        });
    };

    const mostrarError = (id, msg) => {
        const el = document.getElementById(id);
        if (!el) return;
        el.textContent = msg;
        el.hidden = false;
    };

    // ─── Guardar nueva cita ───────────────────────────────────────────────────────
    const guardarCita = async () => {
        limpiarErrores();

        const nombre = document.getElementById('cal-nombre').value.trim();
        const telefono = document.getElementById('cal-telefono').value.trim();
        const fechaInicio = document.getElementById('cal-fecha-inicio').value;
        const fechaFin = document.getElementById('cal-fecha-fin').value;
        const modalidad = document.getElementById('cal-modalidad').value;
        const estado = document.getElementById('cal-estado').value;
        const motivo = document.getElementById('cal-motivo').value.trim();
        const pacienteIdEl = document.getElementById('cal-paciente-id');
        const pacienteId = pacienteIdEl ? pacienteIdEl.value : '';

        let valido = true;
        if (!nombre) { mostrarError('cal-error-nombre', 'El nombre es obligatorio.'); valido = false; }
        if (!telefono) { mostrarError('cal-error-telefono', 'El teléfono es obligatorio.'); valido = false; }
        if (!fechaInicio || !fechaFin) { mostrarError('cal-error-fecha', 'Indica la fecha y hora de inicio y fin.'); valido = false; }
        if (!valido) return;

        const payload = {
            nombre_provisional: nombre,
            telefono_provisional: telefono,
            modalidad,
            estado,
            fecha_inicio: datetimeLocalToSQL(fechaInicio),
            fecha_fin: datetimeLocalToSQL(fechaFin),
            motivo,
        };
        if (pacienteId) payload.paciente_id = pacienteId;

        const { ok, data } = await fetchJSON(cfg.crearUrl, {
            method: 'POST',
            body: JSON.stringify(payload),
        });

        if (!ok) {
            const msgs = Object.values(data.errors || {}).flat().join(' ');
            mostrarError('cal-error-solapamiento', msgs || 'Error al guardar la cita.');
            return;
        }

        cerrarNuevaCita();
        renderizar();
    };

    // ═══════════════════════════════════════════════════════════════════════════
    // BUSCADOR AJAX DE PACIENTES (en modal nueva cita)
    // ═══════════════════════════════════════════════════════════════════════════
    const inputNombre = document.getElementById('cal-nombre');
    const inputTelefono = document.getElementById('cal-telefono');
    const fieldPacienteId = document.getElementById('cal-paciente-id');
    const dropdownPaciente = document.getElementById('cal-paciente-dropdown');
    const seleccionadoPaciente = document.getElementById('cal-paciente-seleccionado');
    let pacienteBuscarTimer = null;

    const ocultarDropdown = () => {
        if (!dropdownPaciente) return;
        dropdownPaciente.hidden = true;
        while (dropdownPaciente.firstChild) dropdownPaciente.removeChild(dropdownPaciente.firstChild);
    };

    const marcarPacienteSeleccionado = (p) => {
        if (!seleccionadoPaciente) return;
        while (seleccionadoPaciente.firstChild) seleccionadoPaciente.removeChild(seleccionadoPaciente.firstChild);
        const icon = document.createElement('i');
        icon.className = 'fa-solid fa-circle-check';
        const txt = document.createTextNode(' Paciente vinculado: ' + p.nombre + ' · ' + p.telefono);
        const btnClear = document.createElement('button');
        btnClear.type = 'button';
        btnClear.className = 'cal-paciente-seleccionado__clear';
        btnClear.setAttribute('aria-label', 'Quitar selección');
        const xIcon = document.createElement('i');
        xIcon.className = 'fa-solid fa-xmark';
        btnClear.appendChild(xIcon);
        btnClear.addEventListener('click', () => {
            if (fieldPacienteId) fieldPacienteId.value = '';
            if (inputNombre) inputNombre.value = '';
            desbloquearCamposCalPaciente();
            seleccionadoPaciente.hidden = true;
            while (seleccionadoPaciente.firstChild) seleccionadoPaciente.removeChild(seleccionadoPaciente.firstChild);
        });
        seleccionadoPaciente.appendChild(icon);
        seleccionadoPaciente.appendChild(txt);
        seleccionadoPaciente.appendChild(btnClear);
        seleccionadoPaciente.hidden = false;
    };

    const bloquearCamposCalPaciente = () => {
        if (inputNombre) {
            inputNombre.readOnly = true;
            inputNombre.classList.add('form-input--locked');
        }
        if (inputTelefono) {
            inputTelefono.readOnly = true;
            inputTelefono.classList.add('form-input--locked');
        }
    };

    const desbloquearCamposCalPaciente = () => {
        if (inputNombre) {
            inputNombre.readOnly = false;
            inputNombre.classList.remove('form-input--locked');
        }
        if (inputTelefono) {
            inputTelefono.value = '';
            inputTelefono.readOnly = false;
            inputTelefono.classList.remove('form-input--locked');
        }
    };

    const seleccionarPaciente = (p) => {
        if (fieldPacienteId) fieldPacienteId.value = p.id;
        if (inputNombre) inputNombre.value = p.nombre || '';
        if (inputTelefono) inputTelefono.value = p.telefono || '';
        bloquearCamposCalPaciente();
        ocultarDropdown();
        marcarPacienteSeleccionado(p);
    };

    const renderResultadosPacientes = (resultados) => {
        ocultarDropdown();
        if (!dropdownPaciente) return;
        if (!resultados.length) {
            const empty = document.createElement('div');
            empty.className = 'cal-paciente-dropdown__empty';
            empty.textContent = 'No se encontraron pacientes';
            dropdownPaciente.appendChild(empty);
            dropdownPaciente.hidden = false;
            return;
        }
        resultados.forEach((p) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'cal-paciente-dropdown__item';
            const nombre = document.createElement('span');
            nombre.className = 'cal-paciente-dropdown__item-nombre';
            nombre.textContent = p.nombre;
            const meta = document.createElement('span');
            meta.className = 'cal-paciente-dropdown__item-meta';
            meta.textContent = p.telefono + (p.email ? ' · ' + p.email : '');
            btn.appendChild(nombre);
            btn.appendChild(meta);
            btn.addEventListener('click', () => seleccionarPaciente(p));
            dropdownPaciente.appendChild(btn);
        });
        dropdownPaciente.hidden = false;
    };

    const buscarPacientes = async (q) => {
        if (!cfg.pacientesBuscarUrl) return;
        if (q.length < 2) { ocultarDropdown(); return; }
        try {
            const url = new URL(cfg.pacientesBuscarUrl, window.location.origin);
            url.searchParams.set('q', q);
            const res = await fetch(url.toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            });
            if (!res.ok) return;
            const data = await res.json();
            renderResultadosPacientes(Array.isArray(data) ? data : []);
        } catch { ocultarDropdown(); }
    };

    if (inputNombre) {
        inputNombre.addEventListener('input', () => {
            if (fieldPacienteId && fieldPacienteId.value) {
                fieldPacienteId.value = '';
                desbloquearCamposCalPaciente();
                if (seleccionadoPaciente) {
                    seleccionadoPaciente.hidden = true;
                    while (seleccionadoPaciente.firstChild) seleccionadoPaciente.removeChild(seleccionadoPaciente.firstChild);
                }
            }
            clearTimeout(pacienteBuscarTimer);
            pacienteBuscarTimer = setTimeout(() => buscarPacientes(inputNombre.value.trim()), 300);
        });
    }

    document.addEventListener('click', (e) => {
        if (dropdownPaciente && !dropdownPaciente.hidden) {
            if (!e.target.closest('#cal-paciente-dropdown') && e.target !== inputNombre) {
                ocultarDropdown();
            }
        }
    });

    // ─── Event listeners ──────────────────────────────────────────────────────────
    btnNueva.addEventListener('click', (e) => { e.preventDefault(); abrirNuevaCita(); });

    // Modal 2: Nueva cita
    if (modalNuevaGuardar) modalNuevaGuardar.addEventListener('click', (e) => { e.preventDefault(); guardarCita(); });
    if (modalNuevaClose) modalNuevaClose.addEventListener('click', cerrarNuevaCita);
    if (modalNuevaCancelar) modalNuevaCancelar.addEventListener('click', cerrarNuevaCita);
    if (modalNuevaBackdrop) modalNuevaBackdrop.addEventListener('click', cerrarNuevaCita);

    // Modal 3: Detalle de cita
    if (modalCitaGuardar) modalCitaGuardar.addEventListener('click', (e) => { e.preventDefault(); guardarEstadoDetalle(); });
    if (modalCitaClose) modalCitaClose.addEventListener('click', cerrarDetalleCita);
    if (modalCitaCancelar) modalCitaCancelar.addEventListener('click', cerrarDetalleCita);
    if (modalCitaBackdrop) modalCitaBackdrop.addEventListener('click', cerrarDetalleCita);

    // Modal 4: Detalle de evento
    if (modalEvDetClose) modalEvDetClose.addEventListener('click', cerrarDetalleEvento);
    if (modalEvDetAceptar) modalEvDetAceptar.addEventListener('click', cerrarDetalleEvento);
    if (modalEvDetBorrar) modalEvDetBorrar.addEventListener('click', (e) => { e.preventDefault(); borrarEvento(); });
    document.getElementById('cal-evd-editar')?.addEventListener('click', (e) => {
        e.preventDefault();
        if (!eventoDetalleActual) return;
        cerrarDetalleEvento();
        abrirEvento(eventoDetalleActual);
    });
    if (modalEvDetBackdrop) modalEvDetBackdrop.addEventListener('click', cerrarDetalleEvento);

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        if (modalNueva && !modalNueva.hidden) cerrarNuevaCita();
        if (modalCitaDetalle && !modalCitaDetalle.hidden) cerrarDetalleCita();
        if (modalEvDet && !modalEvDet.hidden) cerrarDetalleEvento();
    });

    btnPrev.addEventListener('click', (e) => { e.preventDefault(); navegar(-1); });
    btnNext.addEventListener('click', (e) => { e.preventDefault(); navegar(1); });

    selectMes.addEventListener('change', () => {
        const nuevoMes = parseInt(selectMes.value, 10);
        mesActual = nuevoMes;
        fechaDia = new Date(añoActual, nuevoMes, 1);
        if (vistaActual !== 'month') {
            vistaActual = 'month';
            document.querySelectorAll('.cal-vista-btn').forEach((btn) => {
                btn.classList.toggle('cal-vista-btn--active', btn.dataset.vista === 'month');
            });
        }
        renderizar();
    });

    document.querySelectorAll('.cal-vista-btn').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            cambiarVista(btn.dataset.vista);
        });
    });

    document.getElementById('cal-fecha-inicio').addEventListener('change', () => {
        const inicio = document.getElementById('cal-fecha-inicio').value;
        if (inicio) {
            document.getElementById('cal-fecha-fin').value = addMinutes(inicio, duracionActual());
        }
    });

    document.getElementById('cal-modalidad').addEventListener('change', () => {
        const inicio = document.getElementById('cal-fecha-inicio').value;
        if (inicio) {
            document.getElementById('cal-fecha-fin').value = addMinutes(inicio, duracionActual());
        }
    });

    // ─── Picker de disponibilidad en modal ─────────────────────────────────────────
    const dispToggle = document.getElementById('cal-disp-toggle');
    const dispPanel = document.getElementById('cal-disp');
    const dispDias = document.getElementById('cal-disp-dias');
    const dispSlots = document.getElementById('cal-disp-slots');
    const dispEmpty = document.getElementById('cal-disp-empty');
    const dispCerrar = document.getElementById('cal-disp-cerrar');
    const calBtnManual = document.getElementById('cal-btn-manual');
    const calHintBloqueada = document.getElementById('cal-hint-fecha-bloqueada');

    const dispLimpiar = (el) => { while (el.firstChild) el.removeChild(el.firstChild); };

    // ─── Lock / unlock campo fecha modal ─────────────────────────────────────
    const calLockFecha = () => {
        const f = document.getElementById('cal-fecha-inicio');
        if (!f) return;
        f.readOnly = true;
        f.classList.add('form-input--locked');
        if (calHintBloqueada) calHintBloqueada.hidden = true;
    };
    const calUnlockFecha = () => {
        const f = document.getElementById('cal-fecha-inicio');
        if (!f) return;
        f.readOnly = false;
        f.classList.remove('form-input--locked');
        if (calHintBloqueada) calHintBloqueada.hidden = true;
        f.focus();
    };

    const calFechaInput = document.getElementById('cal-fecha-inicio');
    if (calFechaInput) {
        calFechaInput.addEventListener('click', () => {
            if (calFechaInput.readOnly && calHintBloqueada) calHintBloqueada.hidden = false;
        });
        calFechaInput.addEventListener('blur', () => {
            if (calHintBloqueada) calHintBloqueada.hidden = true;
        });
    }
    if (calBtnManual) calBtnManual.addEventListener('click', calUnlockFecha);

    const dispCargarSlots = async (fecha) => {
        if (!dispSlots) return;
        dispLimpiar(dispSlots);
        dispSlots.hidden = false;
        const modalidad = document.getElementById('cal-modalidad').value || 'presencial';
        try {
            const url = `/reservas/slots?modalidad=${encodeURIComponent(modalidad)}&fecha=${encodeURIComponent(fecha)}`;
            const res = await fetch(url);
            if (!res.ok) throw new Error();
            const data = await res.json();
            const slots = data.slots || [];
            if (!slots.length) {
                const p = document.createElement('p');
                p.className = 'cita-disponibilidad__empty-slots';
                p.textContent = 'No hay huecos libres para ese día.';
                dispSlots.appendChild(p);
                return;
            }
            slots.forEach((s) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'cita-disponibilidad__slot';
                btn.textContent = s.hora;
                btn.addEventListener('click', () => {
                    const dt = new Date(s.inicio_iso);
                    const valor = toDatetimeLocal(dt);
                    document.getElementById('cal-fecha-inicio').value = valor;
                    document.getElementById('cal-fecha-fin').value = addMinutes(valor, duracionActual());
                    calLockFecha();
                    dispPanel.hidden = true;
                });
                dispSlots.appendChild(btn);
            });
        } catch {}
    };

    const dispCargarDias = async () => {
        if (!dispDias) return;
        dispLimpiar(dispDias);
        dispSlots.hidden = true;
        dispEmpty.hidden = true;
        const modalidad = document.getElementById('cal-modalidad').value || 'presencial';
        try {
            const res = await fetch(`/reservas/dias?modalidad=${encodeURIComponent(modalidad)}`);
            if (!res.ok) throw new Error();
            const data = await res.json();
            const dias = data.dias || [];
            if (!dias.length) {
                dispEmpty.hidden = false;
                return;
            }
            dias.forEach((d) => {
                const b = document.createElement('button');
                b.type = 'button';
                b.className = 'cita-disponibilidad__dia';
                const dObj = new Date(d + 'T00:00:00');
                b.textContent = dObj.toLocaleDateString('es-ES', { weekday: 'short', day: 'numeric', month: 'short' });
                b.addEventListener('click', () => {
                    document.querySelectorAll('#cal-disp-dias .cita-disponibilidad__dia').forEach((x) => x.classList.remove('is-active'));
                    b.classList.add('is-active');
                    dispCargarSlots(d);
                });
                dispDias.appendChild(b);
            });
        } catch {
            dispEmpty.hidden = false;
        }
    };

    if (dispToggle) {
        dispToggle.addEventListener('click', () => {
            calLockFecha();
            dispPanel.hidden = !dispPanel.hidden;
            if (!dispPanel.hidden) dispCargarDias();
        });
        if (dispCerrar) dispCerrar.addEventListener('click', () => { dispPanel.hidden = true; });
        document.getElementById('cal-modalidad').addEventListener('change', () => {
            if (!dispPanel.hidden) dispCargarDias();
        });
    }

    // ─── Modal Eventos Extra ───────────────────────────────────────────────────────
    const evtModal = document.getElementById('cal-evento-modal');
    const btnNuevoEvento = document.getElementById('btn-nuevo-evento');
    const btnEvtClose = document.getElementById('cal-evento-close');
    const btnEvtCancel = document.getElementById('cal-evento-cancelar');
    const btnEvtSave = document.getElementById('cal-evento-guardar');
    const evtBackdrop = document.getElementById('cal-evento-backdrop');

    let eventoEditId = null;

    const abrirEvento = (ev = null) => {
        if (!evtModal) return;
        eventoEditId = ev ? (ev.evento_id || null) : null;
        document.getElementById('cal-evento-modal-titulo').textContent = ev ? 'Editar evento extra' : 'Nuevo evento extra';
        document.getElementById('cal-evento-guardar-texto').textContent = ev ? 'Guardar cambios' : 'Guardar evento';

        if (ev) {
            document.getElementById('cal-ev-titulo').value = ev.title || '';
            document.getElementById('cal-ev-inicio').value = `${ev.date}T${ev.start}`;
            document.getElementById('cal-ev-fin').value = `${ev.endDate}T${ev.end}`;
            document.getElementById('cal-ev-color').value = ev.color || '#9b59b6';
            document.getElementById('cal-ev-ubicacion').value = ev.location || '';
            document.getElementById('cal-ev-desc').value = ev.description || '';
            document.getElementById('cal-ev-bloquea').checked = !!ev.bloquea_disponibilidad;
        } else {
            document.getElementById('cal-ev-titulo').value = '';
            const ahora = new Date();
            ahora.setSeconds(0, 0);
            ahora.setMinutes(Math.ceil(ahora.getMinutes() / 30) * 30);
            const luego = new Date(ahora.getTime() + 60 * 60 * 1000);
            document.getElementById('cal-ev-inicio').value = toDatetimeLocal(ahora);
            document.getElementById('cal-ev-fin').value = toDatetimeLocal(luego);
            document.getElementById('cal-ev-color').value = '#9b59b6';
            document.getElementById('cal-ev-ubicacion').value = '';
            document.getElementById('cal-ev-desc').value = '';
            document.getElementById('cal-ev-bloquea').checked = false;
        }

        document.getElementById('cal-ev-error').hidden = true;
        document.getElementById('cal-ev-error-titulo').hidden = true;
        evtModal.hidden = false;
        document.getElementById('cal-ev-titulo').focus();
    };

    const cerrarEvento = () => { if (evtModal) evtModal.hidden = true; };

    // ─── Modal confirmación de citas afectadas por un bloqueo (componente compartido) ──
    const modalReprogramar = typeof crearModalCitasAfectadas === 'function'
        ? crearModalCitasAfectadas('cal-reprogramar-modal')
        : null;

    const guardarEvento = async (confirmar = false) => {
        const titulo = document.getElementById('cal-ev-titulo').value.trim();
        const inicio = document.getElementById('cal-ev-inicio').value;
        const fin = document.getElementById('cal-ev-fin').value;
        const color = document.getElementById('cal-ev-color').value;
        const ubicacion = document.getElementById('cal-ev-ubicacion').value.trim();
        const desc = document.getElementById('cal-ev-desc').value.trim();
        const bloquea = document.getElementById('cal-ev-bloquea').checked;
        const errEl = document.getElementById('cal-ev-error');
        const errTit = document.getElementById('cal-ev-error-titulo');

        errEl.hidden = true;
        errTit.hidden = true;

        if (!titulo) {
            errTit.textContent = 'El título es obligatorio.';
            errTit.hidden = false;
            return;
        }

        btnEvtSave.disabled = true;
        const url = eventoEditId ? `${cfg.eventoExtraBase}/${eventoEditId}` : cfg.eventoExtraUrl;
        const { ok, data } = await fetchJSON(url, {
            method: eventoEditId ? 'PATCH' : 'POST',
            body: JSON.stringify({
                titulo, descripcion: desc, color, ubicacion,
                fecha_inicio: datetimeLocalToSQL(inicio),
                fecha_fin: datetimeLocalToSQL(fin),
                bloquea_disponibilidad: bloquea,
                confirmar,
            }),
        });
        btnEvtSave.disabled = false;

        if (!ok) {
            const msgs = Object.values(data.errors || {}).flat().join(' ');
            errEl.textContent = msgs || 'No se pudo guardar el evento.';
            errEl.hidden = false;
            return;
        }

        if (data.requiere_confirmacion) {
            modalReprogramar?.mostrar(data, () => guardarEvento(true));
            return;
        }

        cerrarEvento();
        renderizar();
    };

    if (btnNuevoEvento) btnNuevoEvento.addEventListener('click', (e) => { e.preventDefault(); abrirEvento(); });
    if (btnEvtClose) btnEvtClose.addEventListener('click', cerrarEvento);
    if (btnEvtCancel) btnEvtCancel.addEventListener('click', cerrarEvento);
    if (evtBackdrop) evtBackdrop.addEventListener('click', cerrarEvento);
    if (btnEvtSave) btnEvtSave.addEventListener('click', (e) => { e.preventDefault(); guardarEvento(); });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && evtModal && !evtModal.hidden) cerrarEvento();
    });

    // ─── Gestos táctiles (swipe) ──────────────────────────────────────────────────
    let touchStartX = null;
    let touchStartY = null;
    let touchStartTime = 0;
    const SWIPE_UMBRAL = 60;
    const SWIPE_TIEMPO_MAX = 600;

    root.addEventListener('touchstart', (e) => {
        if (e.touches.length !== 1) { touchStartX = null; return; }
        touchStartX = e.touches[0].clientX;
        touchStartY = e.touches[0].clientY;
        touchStartTime = Date.now();
    }, { passive: true });

    root.addEventListener('touchend', (e) => {
        if (touchStartX === null) return;
        const t = e.changedTouches[0];
        const dx = t.clientX - touchStartX;
        const dy = t.clientY - touchStartY;
        const dt = Date.now() - touchStartTime;
        touchStartX = null;
        if (dt > SWIPE_TIEMPO_MAX) return;
        if (Math.abs(dx) < SWIPE_UMBRAL) return;
        if (Math.abs(dx) < Math.abs(dy) * 1.5) return;
        navegar(dx < 0 ? 1 : -1);
    }, { passive: true });

    // ─── Arranque ─────────────────────────────────────────────────────────────────
    // Sincronizar botón activo con la vista persistida
    document.querySelectorAll('.cal-vista-btn').forEach((btn) => {
        btn.classList.toggle('cal-vista-btn--active', btn.dataset.vista === vistaActual);
    });

    renderizar();
})();
