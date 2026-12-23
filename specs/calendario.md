# Calendario del panel

Rama `modulo/calendario`.

## 1. Selector de mes muestra mes y año (mensaje 374, 2026-12-22)

Petición del usuario por Telegram: el `<select id="cal-select-mes">` de la cabecera
del calendario solo lista nombres de mes ("Diciembre"), sin año, así que no se puede
saber qué año se está viendo mirando el selector.

**Intención de negocio:** la psicóloga debe poder identificar siempre, de un vistazo,
el mes y el año que está viendo en el calendario, y poder saltar a cualquier mes
razonable (pasado o futuro) desde ese mismo selector.

**Alcance real:** el título (`#cal-titulo-periodo`) ya muestra el año en las 3 vistas
(Mes: "Diciembre 2026"; Semana: rango con año; Día: fecha completa con año) — eso no
se toca. El único elemento sin año es el `<select>`. Su `change` tampoco actualizaba
`añoActual` (antes no hacía falta: las opciones no tenían año, así que elegir un mes
se quedaba siempre en el año que ya estaba viendo).

**Decisión de diseño:** un único `<select>` (mismo patrón ya existente, mismo estilo),
con opciones "Mes Año" para año actual −1 hasta año actual +1 (3 años × 12 meses),
value codificado `"{año}-{mesIndice}"`. Cubre "festivos hasta +1 año" y la mayoría de
citas pasadas de un año para acá; las flechas de navegación siguen sin límite para
llegar más lejos. Si el usuario navega (con las flechas) fuera de ese rango de ±1 año,
se añade al vuelo una opción extra para esa fecha exacta, para que el selector nunca
quede desincronizado con lo que se está viendo — shortcut: la opción añadida al vuelo
no se reordena ni se quita al volver al rango normal (caso raro, no afecta el uso
habitual).

**Criterios de aceptación y verificación:**
1. El año se ve en las opciones y en el valor mostrado del selector, en Mes, Semana y
   Día; en 390px el select no desborda ni recorta el texto → `getComputedStyle`/
   `scrollWidth` en navegador real.
2. Cambiar de mes con las flechas, con el selector, o cruzar diciembre↔enero actualiza
   el año en el selector y en el título, en las 3 vistas → navegar con las flechas y
   leer `selectMes.value`/`options[selectMes.selectedIndex].textContent` y el título.
3. El `<select>` lleva mes y año en cada opción (texto "Diciembre 2026"); cubre año
   actual −1 a +1 → inspección de las opciones generadas.
4. La vista recordada (localStorage) sigue funcionando igual que antes (no se toca esa
   lógica); la fecha mostrada sigue siendo "hoy" al cargar, como ya era antes de este
   cambio → no hay regresión que verificar aquí, el código de persistencia no cambia.
5. Textos en español, claro y oscuro → inspección visual/computada en ambos temas.

## Verificación global pedida por el usuario (mensaje 374)

"Verificación en texto, sin imágenes: comprueba el texto visible del selector en los
tres cambios de vista y al cruzar de año, y mide desbordes a 390 px. Suite completa.
Reporte por punto. No fusiones en develop hasta que yo confirme."

### Evidencia (2026-12-22)

Verificado en la demo real (`cms_app_demo`, sin tocar datos salvo el tema del usuario
de demo, restaurado a `light` al terminar), leyendo `select.value` y el texto de la
opción seleccionada con JavaScript en el propio navegador:
- Mes: "Diciembre 2026" → con las flechas, 12 clics "Siguiente" cruzan a "Enero 2027"
  (confirmado también desde vista Día, que cruza de "martes 22 de diciembre de 2026"
  a "domingo 3 de enero de 2027").
- Semana y Día: el selector muestra "Diciembre 2026" igual que en Mes, sincronizado
  con el título.
- Eligiendo una opción directamente ("Junio 2025") el título y el selector cambian
  juntos.
- Navegando 40 meses atrás con "Anterior" (fuera del rango ±1 año) el selector sigue
  sincronizado ("Febrero 2022"), gracias a `asegurarOpcionMes()`: no se desincroniza.
- 390px y 1280px, claro y oscuro: `scrollWidth - clientWidth = 0`; el selector
  ("Diciembre 2026") cabe en su columna sin recortarse (`rect.right` dentro del ancho
  de pantalla en los dos tamaños).
- Suite completa: 176/176 en verde (rama `modulo/calendario`, sin los tests de
  festivos de `modulo/disponibilidad`, aún no fusionada).
