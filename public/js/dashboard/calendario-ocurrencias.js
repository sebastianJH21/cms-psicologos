// Parte un evento de varios días en una ocurrencia por día (mismo guid): el primer día
// conserva su hora de inicio, el último su hora de fin, los intermedios ocupan el día completo.
// Aparte en su propio fichero para poder probarla con Node sin depender del DOM.
(function (global) {
    'use strict';

    const pad = (n) => String(n).padStart(2, '0');

    const expandirOcurrencias = (eventos) => {
        const resultado = [];
        eventos.forEach((ev) => {
            if (!ev.endDate || ev.endDate === ev.date) {
                resultado.push(ev);
                return;
            }
            const fin = new Date(`${ev.endDate}T00:00:00`);
            for (let d = new Date(`${ev.date}T00:00:00`); d <= fin; d.setDate(d.getDate() + 1)) {
                const fechaStr = `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
                resultado.push({
                    ...ev,
                    // guid único por ocurrencia: el calendario usa el guid como id de elemento,
                    // y varias ocurrencias con el mismo guid colapsan en una sola.
                    guid: `${ev.guid}::${fechaStr}`,
                    guidOriginal: ev.guid,
                    date: fechaStr,
                    endDate: fechaStr,
                    start: fechaStr === ev.date ? ev.start : '00:00',
                    end: fechaStr === ev.endDate ? ev.end : '23:59',
                });
            }
        });
        return resultado;
    };

    if (typeof module !== 'undefined' && module.exports) {
        module.exports = { expandirOcurrencias };
    } else {
        global.expandirOcurrencias = expandirOcurrencias;
    }
})(typeof window !== 'undefined' ? window : globalThis);
