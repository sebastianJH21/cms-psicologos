# Fixes

Documento de correcciones del desarrollo.

Este archivo contiene errores o comportamientos incorrectos que deben ser
corregidos en el sistema.

## Instrucciones para el agente

- Revisar cada corrección de forma independiente.
- Antes de modificar código, revisar el funcionamiento actual y el contexto
  relacionado con la corrección.
- No modificar funcionalidades que no estén relacionadas con la corrección.
- Mantener la arquitectura y patrones existentes del proyecto, salvo que sea
  necesario modificarlos para solucionar el problema.
- Después de cada corrección, verificar que el comportamiento esperado se cumpla.
- No eliminar funcionalidades existentes sin indicarlo explícitamente.
- Si una corrección requiere una decisión que no está especificada aquí,
  detenerse y solicitar aclaración.
- Marcar una corrección como completada únicamente después de verificarla.
- Modificar únicamente lo necesario para corregir el comportamiento mencionado en cada corrección.

---

## FIX-001 — Error de hover sobre los inputs

**Estado:** Implementado, pendiente de validación  
**Página:** `/instalacion/paso/2`  
**Sección:** Instalación

### Corrección aplicada

`public/css/install/install.css`: `.field input`/`.field select`/`.field textarea` no
tenían `cursor` definido. Se añadió `cursor: text` a `.field input`/`.field textarea`
(texto, email, teléfono, contraseña) y `cursor: pointer` a `.field select`. Afecta a
todos los pasos del asistente (comparten esta misma hoja de estilos), sin tocar
`.theme-card`, `.radio` ni `.upload__zone`, que ya tenían su propio `cursor: pointer`.

### Problema

Cuando se paso sobre los inputs para llenar la información de instalación, el punto desaparece. Esto puedo traer inconformidad del usuario al no saber donde esta el punto y no saber si se debe hacer clic sobre un input o no.

### Comportamiento actual

Al apuntar un input en al sección de instalación el punto del mouse se desaparece, es como situviera algun afeceto que le cambio su forma. Esto sucede en todo los inputs del proceso de instalación sin excepcion.


### Comportamiento esperado

Al pasar el mouser sobre el input deberia cambiar a "defaul" para que se sepa que debe escribir, o si es un select cambiar a "pointer" para entender que debe hacer una selección.

### Condiciones / reglas

- Que no desaparesca el puntero del mouse al pasar sobre un input.
- Que cambie a la forma que mejor se relaciones según el tipo de input sobre el que esta pasando.

---

## FIX-002 — Valor de moneda y time zone

**Estado:** Implementado, pendiente de validación  
**Página:** `/instalacion/paso/4`  
**Sección:** Instalación

### Corrección aplicada

El precio y el horario se usan en varias pantallas además del paso 4 (panel y
web pública), así que la corrección se aplicó en todos los sitios donde
aparecían, para no dejar la moneda o el horario inconsistentes entre pantallas:

- **Moneda (COP) y hasta 7 cifras:**
  - `database/migrations/2026_10_01_034704_widen_precio_column_in_planes_precios_table.php`
    (nueva): `planes_precios.precio` pasa de `decimal(8,2)` (máx. 999999.99,
    6 cifras) a `decimal(10,2)` (hasta 8 cifras). Solo aplica el `ALTER` en
    MySQL; SQLite (tests) no necesita precisión real.
  - `ServiciosRequest` (paso 4) y `PlanRequest` (panel): `max:99999.99` →
    `max:9999999.99`.
  - `install/paso4.blade.php`, `dashboard/configuracion/planes/partials/form.blade.php`:
    etiqueta "Precio (€)" → "Precio (COP)", `step="0.01"` → `step="1"`,
    icono `fa-euro-sign` → `fa-dollar-sign`.
  - `dashboard/configuracion/planes/partials/lista.blade.php` y los 11
    `themes/*/views/partials/section-planes.blade.php`: el símbolo pasa de
    sufijo "123.456€" a prefijo "$123.456" (sin decimales, como se muestra
    el precio en pesos colombianos).
- **Zona horaria (Bogotá):**
  - `.env`, `.env.example`, `.env.prod-test`: `APP_TIMEZONE=Europe/Madrid` →
    `America/Bogota`.
  - `ReservaService::googleCalendarLink()` tenía `'Europe/Madrid'` escrito a
    mano (tres veces); ahora usa `config('app.timezone')`, así que sigue la
    zona horaria configurada sin volver a quedar desactualizado si cambia.
- Tests nuevos: `tests/Feature/Configuracion/PlanesCopTest.php` (admite un
  precio de 7 cifras, rechaza uno negativo) y
  `tests/Unit/Services/ReservaServiceTimezoneTest.php` (el enlace de Google
  Calendar usa la zona horaria configurada). 39 tests en verde.

**No se ha tocado** (fuera del alcance de esta corrección): el nombre de
ciudades en `database/seeders/DemoDataSeeder.php` (datos de prueba) ni el
placeholder "28001 Madrid" del campo de dirección en el perfil público —
ninguno de los dos afecta a la moneda ni al horario, son solo texto de
ejemplo.

### Problema

El valor de moneda esta en Euros, y el horario por defecto esta en madrid españa.

### Comportamiento actual

- En la sección de instalación cuando se va a agregar un tipo de plan aparece la moneda de EUROS, y no me permite poner por ejemplo $120.000 en pesos colombianos, porque tambien tiene un limte de caracteres al parecer.

- En el formato general las horas se estan guardando en el horario de madrid, porque en el .env esta ese formato de time zone.


### Comportamiento esperado

- Que la moneda sea por defecto en COP, y me permita ingresar solores de 6 o 7 cifras.
- El formato de horario debe ser por defecto el de bogota.

### Condiciones / reglas

- Que pueda agregar los valores que necesita el usuario para poner el precio de los servicios en COP
- Que todos los horarios se guarden con el timezone de bogota.

---



## FIX-003 — Desbordamiento horizontal en Facturación (móvil)

**Estado:** Implementado y verificado

**Corrección aplicada:**
- `.factu-tabs` (nav de pestañas): se añadió `overflow-x: auto` — igual que
  `.dispo-tabs`/`.availability-tabs`, que ya lo tenían. Ahora el desborde se
  queda dentro de la propia fila (scroll horizontal), no en la página.
- Segunda causa encontrada al medir la pestaña Gastos: `.factu-grid-2 > .panel`
  y `.factu-charts-grid > .panel` (tarjetas de "Gastos por categoría" y de
  gráficos) no tenían `min-width: 0`; al colapsar a una columna en móvil, el
  grid agrandaba la pista al min-content de la tarjeta (hasta 409px en una
  pantalla de 390px). Se añadió `min-width: 0` a ambos, mismo patrón que
  `.dashboard__content` ya usa en `base.css`.
- Tercera causa, solo visible a 360px en la pestaña Resumen: la última
  etiqueta del eje X del gráfico de líneas (`.factu-lc-xlabel`, posicionada
  por JS en `facturacion.js`) se centra con `translateX(-50%)` sobre el borde
  derecho del gráfico, sobresaliendo ~6px. Se ancló la primera etiqueta a la
  izquierda (`translateX(0)`) y la última a la derecha (`translateX(-100%)`).

**Verificación** (navegador real, sesión autenticada, entorno de prueba
aislado borrado al terminar): a 390px y 360px, claro y oscuro, en las 4
pestañas: `document.documentElement.scrollWidth == clientWidth` y los bordes
derechos de header y tarjetas dentro del ancho de pantalla. Se revisaron
también `.dispo-tabs`, `.availability-tabs` y `.citas-tabs` (páginas
Disponibilidad, Inicio y Citas) — ninguno reproduce el problema. Suite
completa 152/152; semgrep sin hallazgos en los archivos tocados.

**Pendiente (no es lo pedido, no se tocó):** la página de Facturación muestra
dos migas de pan seguidas ("Inicio / Facturación" y "Módulos / Facturación").

### Problema

En móvil (390px), la fila de pestañas de Facturación (`.factu-tabs`) no tiene
overflow propio ni se envuelve, así que su contenido desborda visualmente
fuera de su caja. Al no estar contenido, ese desborde agranda el ancho
desplazable del documento completo, dejando el header y el contenido sin
llegar al borde derecho real de la pantalla.

### Comportamiento actual

- A 390px, medido con el navegador real: `document.documentElement.scrollWidth`
  (421px) > `clientWidth` (390px); `.factu-tabs` tiene `scrollWidth` 404px vs
  `clientWidth` 358px (overflow visible, sin scroll propio).
- Las demás páginas del panel no tienen este problema.

### Comportamiento esperado

- `scrollWidth == clientWidth` en el documento y en `.factu-tabs`, a 390px y
  360px, claro y oscuro.
- El header, las tarjetas y las pestañas quedan dentro del ancho de pantalla
  sin desbordar.
- Las pestañas hacen scroll horizontal dentro de su propio contenedor cuando
  no caben, sin ensanchar la página.

### Condiciones / reglas

- Revisar los demás componentes de pestañas del panel (`.dispo-tabs`,
  `.availability-tabs`, `.citas-tabs`) por el mismo motivo.
- No tocar el doble breadcrumb de la página (reportado aparte como sugerencia).

---

## FIX-004 — Legibilidad de las gráficas de Facturación (móvil)

**Estado:** Implementado y verificado

**Corrección aplicada** (todas en `LineChart`, componente compartido por
"Ingresos del mes" y "Tendencia de ingresos"):
- Etiquetas del eje X: se mide el ancho real de cada una (span oculto con
  la misma clase/fuente) y se aplica un filtro de colisión de izquierda a
  derecha con 8px de margen, conservando siempre la primera y la última;
  reemplaza la muestra fija por cantidad de puntos.
- Insignia de referencia ("Mes anterior: $X" / "Promedio: $X"): se movió a
  una franja superior reservada (`margen.arriba` 28px en vez de 16px
  cuando hay referencia) anclada al borde derecho, en vez de ir pegada al
  borde izquierdo sobre la línea de datos.
- Eje Y: cuando el máximo real de los datos es 0, se muestra solo "$0" en
  vez de una escala de respaldo de 5 líneas que redondeaba a valores
  duplicados.

**Verificación** (navegador real, `getBoundingClientRect`, entorno de
prueba aislado borrado al terminar): 0 solapes entre etiquetas del eje X
entre sí y entre la insignia de referencia y los puntos/segmentos de la
línea, a 360/390/768/1280px, claro/oscuro, con tres datasets (todo en
cero, 6 meses con datos, 12 meses completos) — 24 combinaciones medidas,
todas en 0. Suite completa 152/152; semgrep sin hallazgos.

### Problema

Las gráficas de línea del componente compartido (`LineChart` en
`facturacion.js`, usado por "Ingresos del mes" y "Tendencia de ingresos")
usan una heurística de muestreo por cantidad de puntos para las etiquetas
del eje X, en vez de medir el ancho real del texto, y una insignia
flotante de referencia anclada siempre al borde izquierdo/sobre la línea.

### Comportamiento actual

- Etiquetas del eje X se superponen en móvil ("Jul. 2026"/"Ago. 2026",
  "17/12"/"20/12").
- La insignia "Mes anterior: $0" / "Promedio: $2,1M" se solapa con los
  puntos y la línea de datos.
- Con datos en cero, el eje Y repite "$0, $0" (y a veces "$1") por el
  redondeo de una escala de respaldo arbitraria.

### Comportamiento esperado

- 0 solapes medidos (getBoundingClientRect) entre etiquetas del eje X entre
  sí, y entre la insignia de referencia y los puntos/segmentos de la línea,
  a 360/390/768/1280px, claro/oscuro, con datos en cero, pocos meses y 12
  meses completos.
- Sin duplicados ni valores espurios en el eje Y cuando el rango es 0.
- Aplicado a todas las gráficas que usan el componente `LineChart`.

### Condiciones / reglas

- Técnica elegida: medir el ancho real de cada etiqueta del eje X con el
  propio DOM/fuente del gráfico y aplicar un filtro de colisión de
  izquierda a derecha (conservando siempre la primera y la última);
  mover la insignia de referencia a una franja superior reservada (fuera
  del área de datos) en vez de sobre la línea; en el eje Y, al no haber
  datos reales (máximo ≤ 0) renderizar solo "$0" en vez de una escala de
  respaldo con 5 líneas.

---

## FIX-005 — Sitio sin estilos al revisar por túnel https (ngrok) en local

**Estado:** Implementado y verificado

**Causa raíz** (medida con `curl`, por túnel y por `localhost`, comparando
esquema de los `<link>`/`<script>`, status y `content-type` de cada asset):
`AppServiceProvider::boot()` solo fuerza `https` en la generación de URLs
cuando el entorno no es `local` (`APP_ENV=local` en desarrollo salta esa
lógica por completo). Al revisar la app por un túnel https (ngrok) sobre
`php artisan serve`, la conexión real al servidor local es http (el túnel
la reenvía así); `asset()`/`url()` generaban entonces `http://` aunque el
navegador hubiera llegado por https. El dominio de ngrok es solo-https, así
que cada CSS/JS pedido en `http://` recibía un 307 que el navegador bloquea
como contenido mixto: la página cargaba en HTML plano, sin CSS ni JS.
Confirmado con una ruta de diagnóstico temporal que ngrok sí envía
`X-Forwarded-Proto: https`, pero no hay proxies de confianza configurados
(`trustProxies` no existe en `bootstrap/app.php`) que lo traduzcan.

**Corrección aplicada** (`app/Providers/AppServiceProvider.php`): en el
`elseif` del entorno `local`, si la petición trae `X-Forwarded-Proto:
https`, se fuerza el esquema `https` solo para esa petición
(`URL::forceScheme('https')`), sin tocar `forceRootUrl` ni la rama de
producción (`!environment('local')`), que queda idéntica.

**Verificación** (curl real por túnel y por `localhost`, antes y después):
esquema de los `<link>`/`<script>` de `/acceso-psicologa`, `/panel-psicologa`,
`/` y `/blog` — todos `https` y 200 por el túnel, `http` y 200 sin cambios
por `localhost`. Suite completa en verde en `modulo/demo` (164) y en
`develop` (152) tras el cherry-pick. `semgrep --config=auto` sin hallazgos.

---
