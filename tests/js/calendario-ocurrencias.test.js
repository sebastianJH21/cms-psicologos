// Ejecutar con: node --test tests/js/calendario-ocurrencias.test.js
'use strict';

const assert = require('node:assert/strict');
const { test } = require('node:test');
const { expandirOcurrencias } = require('../../public/js/dashboard/calendario-ocurrencias.js');

test('un evento del mismo día no se expande', () => {
    const ev = { guid: 'evt-1', date: '2026-12-14', endDate: '2026-12-14', start: '09:00', end: '10:00' };
    assert.deepEqual(expandirOcurrencias([ev]), [ev]);
});

test('un evento de varios días genera una ocurrencia por cada día del rango, con guid único y enlace al original', () => {
    const ev = { guid: 'evt-2', date: '2026-12-14', endDate: '2026-12-16', start: '09:00', end: '18:00' };
    const resultado = expandirOcurrencias([ev]);

    assert.equal(resultado.length, 3);
    assert.deepEqual(resultado.map((o) => o.date), ['2026-12-14', '2026-12-15', '2026-12-16']);
    const guids = resultado.map((o) => o.guid);
    assert.equal(new Set(guids).size, 3, 'cada ocurrencia debe tener un guid distinto');
    resultado.forEach((o) => assert.equal(o.guidOriginal, 'evt-2'));
});

test('el primer día conserva la hora de inicio y termina al final del día', () => {
    const ev = { guid: 'evt-3', date: '2026-12-14', endDate: '2026-12-16', start: '09:00', end: '18:00' };
    const [primero] = expandirOcurrencias([ev]);
    assert.equal(primero.start, '09:00');
    assert.equal(primero.end, '23:59');
});

test('el último día empieza al inicio del día y conserva la hora de fin', () => {
    const ev = { guid: 'evt-4', date: '2026-12-14', endDate: '2026-12-16', start: '09:00', end: '18:00' };
    const resultado = expandirOcurrencias([ev]);
    const ultimo = resultado[resultado.length - 1];
    assert.equal(ultimo.start, '00:00');
    assert.equal(ultimo.end, '18:00');
});

test('los días intermedios ocupan el día completo', () => {
    const ev = { guid: 'evt-5', date: '2026-12-14', endDate: '2026-12-16', start: '09:00', end: '18:00' };
    const [, intermedio] = expandirOcurrencias([ev]);
    assert.equal(intermedio.start, '00:00');
    assert.equal(intermedio.end, '23:59');
});

test('una lista mixta de citas (un día) y eventos (varios días) expande solo lo que corresponde', () => {
    const cita = { guid: '42', date: '2026-12-14', endDate: '2026-12-14', start: '09:00', end: '09:50' };
    const evento = { guid: 'evt-6', date: '2026-12-14', endDate: '2026-12-15', start: '08:00', end: '09:00' };
    const resultado = expandirOcurrencias([cita, evento]);
    assert.equal(resultado.length, 3);
    assert.equal(resultado.filter((o) => o.guid === '42').length, 1);
    assert.equal(resultado.filter((o) => o.guidOriginal === 'evt-6').length, 2);
});
