# Paginación estándar del panel — desglose (Telegram #343, 2026-12-21)

Rama `modulo/panel` (existente, "todo lo transversal al dashboard"). Trabajo en worktree aislado `cms-app-panel` para no afectar el servidor demo en marcha sobre `modulo/demo`.

## 0. Inventario (hecho antes de implementar, tal como pidió el usuario)

Controladores con listado ya paginado (numérico centrado, sin contador ni selector, vista `vendor/pagination/dashboard.blade.php`): `CitaController` (15), `PacienteController` (15), `HistoriaController` (15 + 10 por paciente), `Blog\ArticuloController` (15), `Blog\CategoriaBlogController` (20). La afirmación del usuario de que "Citas... no tienen paginación" no se confirma en el código (sí pagina), pero el estilo es el mismo numérico pobre que Pacientes/Historias — se estandariza igual.

Sin paginar hoy, listados por el usuario para incluir: `NotificacionesController` (`->get()` de todas), `BuscadorController` (5 secciones con `->limit(20)->get()`).

Patrón "correcto" citado (Facturación): es **cliente** (JS `crearPaginador()` en `facturacion.js`, reparte filas ya renderizadas, sin ida al servidor), con el marcado en `facturacion/partials/paginador.blade.php` y CSS `.factu-tabla-footer/.factu-pagesize/.factu-pager*` en `facturacion.css`.

**Excluidas (con motivo):**
- FAQ (`FaqController`, `orderBy('orden')`, drag-reorder) — pedido explícito del usuario.
- Servicios, Especialidades/Terapias, Planes y precios (`ServicioController`, `TerapiaController`, `PlanController`, todos `orderBy('orden')->get()`) — mismo patrón de reordenar arrastrando que FAQ, listas pequeñas y acotadas por naturaleza (número de servicios/especialidades/planes de una psicóloga, no crecen sin límite); paginarlas rompería el arrastre.
- Facturación: "Últimos movimientos"/"Ingresos"/"Gastos" del mes — acotadas por diseño (un mes de actividad) y mezclan 2-3 modelos distintos (citas pagadas + ingresos manuales, o gastos) en una sola línea de tiempo; convertirlas a paginación real por servidor exige una unión a nivel de BD de orígenes heterogéneos, que no es "la lista que puede crecer sin límite" que pide el punto 2 del usuario y rompería el filtro instantáneo Todos/Ingresos/Gastos ya existente. Se mantienen en modo cliente, pero migradas al componente compartido (ver punto 2).
- Ayuda, Perfil privado, Configuración general, Email y notificaciones, Redes sociales, WhatsApp (plantillas) — no son listados paginables (formularios o, en WhatsApp, una lista fija de plantillas predefinidas).

**Incluidas:** Citas, Pacientes (listado y papelera), Historias (listado general y por paciente), Blog Artículos, Blog Categorías, Notificaciones, Buscador (una paginación por sección).

## 1. Componente único reutilizable

**Intención:** una sola pieza de marcado/CSS/JS para "Mostrando X–Y de Z" + selector "Mostrar [10/25/50]" + paginador numérico con flechas, sin duplicar el marcado de Facturación en cada vista.

**Alcance real:**
- `App\Support\Paginacion`: lista blanca `[10,25,50]`, por defecto 10, lee `por_pagina` de la request.
- `resources/views/components/paginador.blade.php`: recibe `:p` (LengthAwarePaginator) y `:ajax` (bool, por defecto false). Oculto si `$p->total() === 0`. Con una sola página: contador + selector visibles, sin `<nav>` de números (criterio pedido explícitamente). `aria-label="Paginación"` en el `<nav>`, `aria-current="page"` en la página activa.
- CSS compartido `public/css/dashboard/paginador.css` (clases `.paginador__*`, trasladadas y renombradas desde `.factu-tabla-footer/.factu-pagesize/.factu-pager*` de `facturacion.css`, que se retiran de ahí), incluido globalmente en `dashboard/layout.blade.php`.
- JS compartido `public/js/dashboard/paginador.js`, incluido globalmente: al cambiar `[data-paginador-tamano]`, reconstruye la URL actual (pone `por_pagina`, resetea la página a 1) y, si el contenedor tiene `data-paginador-ajax`, dispara un evento `paginador:cambio` (detalle `{url}`) en vez de navegar; si no, navega con `window.location.href`. Los enlaces de página son `<a href>` reales (con la query string ya conservada por `withQueryString()`), por lo que funcionan sin JS en las vistas no-AJAX.
- Facturación pasa a usar `paginador.blade.php` en modo "cliente" (`:cliente="true"`, sin `:p`) para sus 3 tablas del mes; su JS `crearPaginador()` se traslada tal cual a `paginador.js` (renombrando sus clases a `.paginador__*`) — mismo comportamiento, una sola fuente de marcado/CSS.

**Decisión por falta de especificación:** el parámetro de tamaño se llama `por_pagina` (español, coherente con `desde/hasta/q/modalidad/estado` ya existentes); el de página usa el nombre por defecto de Laravel (`page`) salvo en Buscador, donde cada sección necesita su propio nombre (`pagina_pacientes`, `pagina_citas`, etc., vía el 3er argumento de `paginate()`) porque son 5 paginadores independientes en una misma página.

**Verificación:** test de Feature que renderiza el componente con 0, 1 y varias páginas y comprueba el HTML resultante (contador, presencia/ausencia de `<nav>`, `aria-current`); medición de overflow en 390px.

## 2. Aplicación a cada lista

Citas (con filtros AJAX), Pacientes, Historias, Blog Artículos, Blog Categorías, Notificaciones, Buscador: cada controlador pasa de `paginate(N)` fijo a `paginate(Paginacion::tamano($request))->withQueryString()`; cada vista cambia `{{ $x->links() }}` por `<x-paginador :p="$x" :ajax="..." />`.

Citas: `tabla.blade.php` usa `:ajax="true"`; `citas.js` gana un listener del evento `paginador:cambio` en `wrapper` que llama a `cargar(e.detail.url)` (una línea), y su delegación de clic existente se actualiza a la nueva clase de los enlaces de página.

**Criterio de aceptación (cada lista):** página 2 muestra las filas correctas y conserva filtros/búsqueda/orden; cambiar el tamaño conserva filtros y vuelve a página 1; un `por_pagina` fuera de la lista blanca se ignora (usa 10); con una sola página no aparecen botones de número.

**Verificación:** test de Feature por lista (HTTP real, no captura de pantalla) que cubre los 4 criterios de arriba.

## 3. Responsive, tema y accesibilidad

**Criterio:** sin overflow horizontal en 390px, legible en claro/oscuro, `<nav>` con `aria-label`, página actual con `aria-current="page"`.

**Verificación:** medición con Playwright/Chrome headless de `scrollWidth`/`clientWidth` y contraste en 390px y escritorio, claro y oscuro, sobre una vista representativa (Citas) y el propio componente.

## 4. Documentación

Se añade una entrada en `CLAUDE.md` describiendo el componente `<x-paginador>` y la regla (tamaños 10/25/50, por defecto 10, cuándo usar `:ajax`).

## 5. Cierre

- [x] Punto 0 (inventario): hecho, documentado arriba.
- [x] Punto 1 (componente único): implementado (`paginador.blade.php`/`.css`/`.js`); Facturación migrada a `:cliente="true"`, sin marcado propio.
- [x] Punto 2 (aplicación a cada lista): las 7 listas incluidas migradas; `tests/Feature/Panel/PaginacionTest.php` (12 tests) cubre los 4 criterios de aceptación por lista representativa. Suite completa 164/164 en verde.
- [x] Punto 3 (responsive/tema/accesibilidad): verificado en navegador real (Chrome, entorno aislado con SQLite temporal) a 390px y 1280px, claro y oscuro — 0px de overflow horizontal, `aria-current="page"` en la página activa, `<nav aria-label="Paginación">` presente.
- [x] Punto 4 (documentación): añadida sección "Paginación del panel" en `CLAUDE.md`.
- **Bug encontrado durante la verificación en navegador (no en la suite PHP):** el listener del selector de tamaño se enganchaba una vez al cargar la página (`querySelectorAll(...).forEach(...)`); tras la primera navegación por AJAX en una lista con `:ajax="true"` (el contenedor del paginador se reemplaza), el selector de la página siguiente quedaba sin listener. Corregido en `paginador.js` cambiando a delegación en `document`. Verificado en navegador: reproducido el fallo antes del fix y confirmado resuelto después (clic en página 2 por AJAX → cambiar tamaño a 25 → `Mostrando 1–14 de 14`).
- `semgrep --config=auto` sobre los 8 ficheros PHP tocados (componente + 7 controladores): 0 hallazgos.
