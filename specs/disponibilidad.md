# Disponibilidad — Festivos de Colombia

**Estado: completado y verificado 2026-12-22. Pendiente de autorización del usuario para fusionar
`modulo/disponibilidad` en `develop` (instrucción explícita, mensaje 361).**

Rama `modulo/disponibilidad`. Petición del usuario por Telegram, 2026-12-22 (dos mensajes:
la funcionalidad completa + los puntos de verificación obligatorios).

## 1. Tabla de reglas (sin APIs externas)

**Intención:** calcular los festivos de Colombia en código, a partir de una tabla de reglas
versionada, sin depender de un servicio externo.

- `config/festivos.php`: array de reglas con `nombre`, `tipo` (`fijo` | `pasa_lunes` | `pascua`),
  `mes`/`dia` (fijo y pasa_lunes) u `offset` desde Pascua (pascua), `pasa_lunes` (bool, solo en
  tipo `pascua`: distingue Jueves/Viernes Santo —no se trasladan— de Ascensión/Corpus/Sagrado
  Corazón —sí—), `norma` (texto de la ley que respalda la entrada) y `desde` (año opcional).
  **Decisión por falta de especificación:** el enunciado describe 3 "tipos" pero las reglas
  dadas tienen 4 combinaciones de comportamiento (fijo sin traslado, pasa_lunes con traslado,
  pascua sin traslado, pascua con traslado). Se resuelve con el tipo `pascua` + un flag interno
  `pasa_lunes` que solo se usa dentro de ese tipo — es la opción más simple que no duplica tipos
  ni cambia el enunciado de los 3 "tipo" pedidos.
- `App\Support\Festivos`: `pascua(int $año): Carbon` (usa `easter_date()` si la extensión
  `calendar` está disponible; si no, algoritmo de Meeus/Jones/Butcher en PHP puro — no debe ser
  requisito del hosting), `calcularParaAnio(int $año): array` (aplica la tabla de reglas) y
  `entreFechas(Carbon $desde, Carbon $hasta): array`.
- **Criterio de aceptación (verificación obligatoria):** test unitario que compara
  `calcularParaAnio(2026)` y `calcularParaAnio(2027)` contra las dos listas exactas de 19 fechas
  dadas por el usuario.

## 2. Tabla `festivos` y generación

- Migración `festivos`: `fecha` (date, unique), `nombre`, `habilitado` (bool, default false),
  timestamps. **Decisión por falta de especificación:** sin `es_demo` — a diferencia de
  `periodos_vacaciones`, un festivo no es contenido de demostración sino una verdad calendárica
  igual en cualquier entorno; `demo:borrar`/`--reset` no tiene nada que "resetear" aquí, así que
  no se añade la columna (más simple, no rompe nada, documentado en `CLAUDE.md`).
- Modelo `Festivo`.
- Comando `festivos:generar` (idempotente):
  1. Calcula las reglas para la ventana `[hoy, hoy + 1 año]`.
  2. `updateOrCreate(['fecha' => ...], ['nombre' => ...])` por cada una — crea si falta, actualiza
     solo el nombre si ya existe (nunca toca `habilitado`, el valor que eligió la psicóloga).
  3. Festivos ya guardados en la ventana cuya fecha ya no está en la tabla de reglas (ley
     cambiada): se borran solo si `habilitado = false` y no tienen ninguna cita activa
     (pendiente/confirmada) ese día; si no, se conservan — quedan disponibles para el aviso del
     punto 5.
  4. No toca nada fuera de la ventana ni festivos pasados.
- Se programa con `Schedule::command('festivos:generar')->dailyAt('03:00')->timezone(...)` en
  `routes/console.php`, con la zona horaria de la instalación (`config('app.timezone')`, ya
  actualizada por `AppServiceProvider::boot()` antes de evaluar el scheduler).
- Se ejecuta también al terminar el asistente de instalación (`WizardController::process` paso
  final) y dentro de `DemoDataService::cargar()`.
- **Verificación:** test de comando — ejecutarlo dos veces seguidas no duplica filas; una entrada
  con `habilitado = true` o con una cita activa no se borra si su regla desaparece de la config
  de prueba; respeta la ventana hoy..+1 año.

## 3. Bloqueo en las 3 vías de reserva

- `CitaBloqueoService::bloqueoEnRango()` gana un tercer tipo de bloqueo: un `Festivo` con
  `habilitado = false` cuyo día se solape con el rango pedido → `['tipo' => 'festivo', 'id' => ...]`.
  Mismo método que ya usan vacaciones y eventos — automáticamente cubre los 3 puntos de entrada
  que ya lo llaman: `ReservaService::registrar()` (reserva pública), `NoBloqueoAgenda` (regla de
  validación que usan `StoreCitaRequest`/`UpdateCitaRequest` del panel y
  `CalendarioController::crear/actualizar`).
- `ReservaService::slotsDisponibles()`/`diasDisponibles()` (compartidos por la reserva pública y
  por el selector de huecos del panel/calendario, que llaman a los mismos endpoints
  `/reservas/dias` y `/reservas/slots`) ganan el mismo filtro que ya tienen para vacaciones:
  `enFestivoBloqueado(Carbon $dia): bool`, con caché de instancia igual que
  `periodosVacacionesCargados()`.
- `NoBloqueoAgenda`: nuevo mensaje en español para `tipo === 'festivo'`.
- **Nota:** el enunciado menciona "arrastrar y soltar en el calendario" — el calendario no tiene
  arrastrar-y-soltar con el ratón; la única forma de mover una cita desde ahí es el modal de
  detalle, que ya pasa por `CalendarioController::actualizar()` (mismo `NoBloqueoAgenda`). Cubierto
  sin JS nuevo.
- **Verificación:** tests de feature para las 3 vías (reserva pública, `StoreCitaRequest` del
  panel, `CalendarioController::crear`/`actualizar`) contra un festivo bloqueado y uno habilitado.

## 4. Interruptor "Atiendo este día" y pantalla de gestión

- `FestivoController::toggle(Festivo $festivo)` (PATCH), mismo patrón de confirmación que
  `PeriodoVacacionesController::store()`: si al apagar un festivo habilitado hay citas futuras
  activas ese día y no viene `confirmar=true`, responde `requiere_confirmacion` + lista (reutiliza
  `CitaBloqueoService::citasParaMarcar()`); si se confirma, las marca `por_reprogramar` con
  `bloqueo_tipo = 'festivo'`. Al encender un festivo, `reconciliarBloqueo('festivo', $id)` (mismas
  citas que estaban "por_reprogramar" por ese festivo vuelven a `pendiente` si nada más las cubre).
- **Decisión por falta de especificación (dónde va la pantalla):** nueva `<section class="panel">`
  dentro de la misma página `disponibilidad/edit.blade.php` (no una pestaña ni una ruta nueva) —
  esa página ya es una sola pantalla larga de secciones apiladas (Configuración general, Franjas
  horarias, Descanso, Modo vacaciones + Periodos de vacaciones); el único "tabs" que existe ahí
  es interno (Presencial/Online de los huecos). Añadir una sección más sigue el patrón exacto de
  la página actual sin crear una ruta ni un ítem de menú nuevos.
- Lista agrupada por mes, solo `hoy..+1 año` (`Festivo::whereBetween('fecha', [...])`), con fecha,
  día de la semana, nombre e interruptor que guarda al instante por AJAX con mensaje de
  confirmación (patrón ya usado: `fetchJSON` + flash). Estado vacío si no hay festivos en rango
  (no debería pasar nunca con el comando programado, pero se cubre). Responsive, claro/oscuro,
  reutiliza `dispo-panel`/`.panel` existentes — sin paginación (como mucho ~19 filas agrupadas,
  la paginación del panel está reservada a listas que pueden crecer sin límite).
- Banner informativo en la misma sección cuando hay festivos "conservados pese a ley obsoleta"
  (ver punto 5), con el motivo (tiene el interruptor encendido / tiene citas).
- **Verificación:** medir con Playwright a 390px/1280px, claro/oscuro: sin desborde horizontal,
  interruptor AJAX funcionando, modal de confirmación con la lista de citas.

## 5. Aviso de festivos conservados

**Decisión por falta de especificación** (el enunciado pide "una nota en la pantalla de festivos
y una notificación" sin decir dónde vive esa segunda notificación, y el sistema de notificaciones
existente —campana del header— está íntegramente dedicado a "nuevas reservas públicas", acoplado
a `Cita`; generalizarlo a notificaciones de cualquier tipo es una ampliación de alcance que nadie
pidió). Se resuelve así, sin tabla nueva ni servicio de notificaciones genérico:

- Banner en la pantalla de Festivos (punto 4) — la "nota".
- Insignia (punto rojo + contador, mismo `.topbar__badge` que ya existe en la campana) sobre el
  ítem "Disponibilidad" del menú lateral — la "notificación": visible en cualquier pantalla del
  panel sin tener que entrar a Disponibilidad para enterarse.
- Ambas leen el mismo cálculo en vivo (sin persistir nada): festivos con fecha en la ventana
  `hoy..+1 año` cuya fecha no está en la tabla de reglas actual **y** que se conservaron (porque
  tenían `habilitado = true` o una cita activa ese día).

## 6. Calendario del panel (Mes/Semana/Día)

**Decisión por falta de especificación** (el enunciado pide "nombre y estilo de bloqueado visible"
y "etiqueta discreta" para los habilitados, sin diseño exacto). Para no mezclar festivos con el
mecanismo de citas/eventos (que son clicables y abren un modal con botón de borrar — un festivo
no se borra desde ahí, y reusar ese modal arriesgaría borrar un evento real con el mismo id por
coincidencia), los festivos NO entran en el feed de citas/eventos ni en `pintarEventos()`:
- `CalendarioController::eventos()` añade una clave nueva en la respuesta con los festivos del
  rango visible (fecha + nombre + habilitado). **Cambio de forma de la respuesta:** de array plano
  a `{citas_eventos: [...], festivos: [...]}` — único punto que lee `cargarEventos()` en
  `calendario.js`, se actualiza ahí.
- En Mes y en la cabecera de Semana, junto al número del día (`.cal-mes-grid__num`, ya compartido
  por las dos vistas) se añade un `<span>` no interactivo con el nombre del festivo: estilo
  "bloqueado" (fondo atenuado, ya existente para el número de "hoy" como referencia de patrón) si
  `habilitado = false`, estilo discreto (solo texto, sin fondo) si `habilitado = true`.
- En Día, mismo patrón que la insignia "Hoy" ya existente junto al título del periodo
  (`actualizarToolbar()`): se añade una insignia con el nombre del festivo cuando el día mostrado
  es festivo.
- **Verificación:** Playwright con festivos sintéticos (uno bloqueado, uno habilitado) en las 3
  vistas, 390px/1280px, claro/oscuro: el nombre es visible, no se solapa con las citas del día,
  no abre ningún modal al hacer clic.

## 7. Demo

`DemoDataService::cargar()` llama a `Artisan::call('festivos:generar')` (idempotente, no afecta al
conteo de contenido de demo).

## 8. Documentación

`CLAUDE.md`: Ley 51 de 1983 (Emiliani) y Ley 2578 de 2026 (Chiquinquirá, con la nota de la demanda
de inconstitucionalidad pendiente), y el procedimiento para actualizar `config/festivos.php`
cuando cambie la ley (añadir/editar una entrada, correr `festivos:generar`, los festivos ya
guardados con `habilitado = true` o con citas no se tocan).

## Verificación global pedida por el usuario (mensaje 361)

Todo en texto, sin capturas: tabla de reglas contra 2026/2027, idempotencia y respeto de
interruptores del comando, ventana hoy..+1 año, bloqueo en cada vía, el interruptor, el aviso de
citas afectadas, medidas de desborde a 390px, suite completa. Reporte punto por punto. **Sin
fusionar a `develop` hasta que el usuario confirme.**

### Evidencia (2026-12-22)

- **Tabla de reglas 2026/2027:** `php artisan test tests/Unit/Support/FestivosTest.php` → 4/4,
  coincide exactamente con las dos listas de 19 fechas del mensaje 360.
- **Idempotencia y respeto del interruptor:** `tests/Feature/Festivos/FestivosGenerarCommandTest.php`
  (6 pruebas) + comprobación manual con `php artisan festivos:generar` ejecutado dos veces seguidas
  contra la BD de desarrollo (`0 creados, 19 actualizados` la segunda vez, sin duplicar). Bug real
  encontrado y corregido: el cast `'date'` de `Festivo::fecha` guardaba con hora (`Y-m-d H:i:s`),
  rompiendo la búsqueda por fecha en la segunda ejecución → `'date:Y-m-d'`.
- **Ventana hoy..+1 año:** mismo test; con fecha del sistema 2026-12-22 genera 19 filas (el resto
  de 2026 más casi todo 2027), verificado contra `Festivos::entreFechas()`.
- **Bloqueo en cada vía:** `tests/Unit/Services/CitaBloqueoServiceTest.php` (choke-point
  `CitaBloqueoService::bloqueoEnRango()`, compartido por las 3 vías) + 2 pruebas nuevas en
  `ReservaServiceTest.php` (formulario público / selector de huecos).
- **El interruptor:** `tests/Feature/Festivos/FestivoToggleTest.php` (3 pruebas: confirmación con
  citas, encender sin afectar citas, requiere sesión) + probado de extremo a extremo en navegador
  real (ver abajo).
- **Aviso de citas afectadas:** modal `festivo-reprogramar-modal` probado en navegador real: lista la
  cita, al confirmar la marca `por_reprogramar` con `bloqueo_tipo=festivo`.
- **Desbordes a 390px:** navegador real (Chrome headless, entorno aislado `cms_app_festivostest` +
  `.env.testing`, borrados al terminar), `scrollWidth == clientWidth` en documento y en el panel de
  Festivos y en Mes/Semana/Día del calendario, a 390px y 1280px, claro y oscuro.
- **Suite completa:** `php artisan test` → **193/193 en verde**.
