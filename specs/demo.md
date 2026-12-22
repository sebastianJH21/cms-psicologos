# Datos de demostración — desglose (Telegram #329, 2026-12-21)

**Estado: implementado y verificado (2026-12-21).** 164 tests en verde (12 nuevos en `tests/Feature/Demo/`), `semgrep --config=auto` sin hallazgos en los archivos tocados. Pendiente de confirmación del usuario para fusionar `modulo/demo` en `develop`.

Rama `modulo/demo` (nueva, creada desde `develop` según `MODULOS.md`). Objetivo de negocio: instalación de demostración de AgenderCMS, ambiente colombiano, para presentaciones y venta.

## 1. Contenido público y del panel "vivos y completos"

**Intención:** que un visitante o comprador vea el sitio público y el panel sin huecos ni datos de ejemplo genéricos en inglés.

**Alcance real:**
- Perfil de la psicóloga (`Profile`, `User`): nombre **Sebastian Jimenez** (pedido explícito), resto ficticio, colombiano.
- Un tema visual activado (de los 11 ya existentes) con su color; las imágenes de los slots (`hero`, `sobre-mi`, `servicios-bg`, `blog-bg`) ya las trae cada tema de fábrica (origen `tema-visual-base`) vía `ImagenSlotResolver` — no hace falta subir overrides.
- Servicios, especialidades (terapias), FAQ, frases públicas (`FrasesController::DEFAULTS` ya son genéricas y sirven tal cual — se confirma, no se tocan), redes sociales, dirección+lat/lng para el mapa, política de privacidad (ya es una página fija, sin datos que rellenar).
- Blog: categorías + 6-8 artículos con imagen (copiada de los stocks ya existentes en `themes/tema-base/assets/img/`).
- Precios fijos pedidos: presencial $120.000 COP, online $100.000 COP (duraciones/descanso: decisión técnica, coherente con lo demás).
- Disponibilidad semanal, periodos de vacaciones y eventos de calendario (algunos bloqueando disponibilidad) y una cita "Por reprogramar" de ejemplo.
- Pacientes ficticios (15-25), citas en todos los estados (pasadas y futuras), historias clínicas con sesiones de ejemplo, documento de protección de datos (la plantilla por defecto ya es genérica y ya está sembrada por una migración existente — se confirma, no se toca) y plantillas de WhatsApp (ya son genéricas por defecto — se confirma, no se tocan).
- Facturación: ingresos de citas pagadas + manuales, y gastos, de los últimos 12 meses.
- Notificaciones del panel: se derivan solo de citas con `origen='publica'` (`NotificacionesController`) — sembrar algunas citas demo con ese origen basta, sin tabla propia.
- Fechas relativas a `now()` en cada ejecución.

**Criterio de aceptación:** cada ruta pública relevante y cada pantalla del panel devuelven 200 con contenido (sin "empty state") tras ejecutar la carga.

**Decisión por falta de especificación:** no se crean adjuntos (`HistoriaArchivo`) para las historias clínicas — el pedido dice "sesiones de ejemplo en tono genérico", no adjuntos, y fabricar archivos binarios falsos añade riesgo sin pedido explícito. Tampoco se configura SMTP real (no hay credenciales que inventar de forma segura); queda documentado como no incluido.

**Verificación:** `php artisan demo:cargar` sobre BD limpia + aserciones HTTP (sin imágenes) de que las vistas públicas/panel no están vacías, y que el calendario/facturación tienen datos.

## 2. Seguro y ficticio

- Emails `@example.com`, teléfonos colombianos con patrón evidentemente inventado (`300000000X`), nº de colegiado `DEMO-0000`.
- Con `APP_DEMO=true`: meta `noindex,nofollow` siempre, y franja visible "Sitio de demostración" salvo que `APP_DEMO_OCULTAR_FRANJA=true` la oculte (pedido explícito: "ocúltala con una variable de entorno" — se interpreta que oculta solo la franja, no el noindex, por concordancia de género "ocúltala" con "la franja").

**Verificación:** grep de que ningún dato generado usa dominios/teléfonos reales; prueba HTTP de que `noindex` aparece con `APP_DEMO=true` y la franja aparece/desaparece según `APP_DEMO_OCULTAR_FRANJA`.

## 3. Script de carga

- `php artisan demo:cargar [--reset] [--password=]`: solo corre si `config('app.demo') === true` (leído de `APP_DEMO`, literal `true`); con cualquier otro valor se niega sin tocar nada.
- Idempotente: columna `es_demo` (nueva, aditiva) en las tablas de contenido demo; una segunda ejecución sin `--reset` no duplica (detecta contenido ya sembrado y lo deja intacto, pero sigue sincronizando usuario/perfil/settings, que ya son upsert por naturaleza).
- `--reset`: borra el contenido marcado `es_demo` y lo recrea con fechas relativas a la fecha de ejecución — es la opción "antes de una presentación".
- `php artisan demo:borrar [--force]`: borra todo el contenido marcado `es_demo`. Decisión por falta de especificación: no borra el usuario/perfil/settings (dejaría el sitio sin poder entrar); sí pide confirmación salvo `--force`.
- Contraseña: `--password=`, si no `env('DEMO_PASSWORD')`, si no prompt interactivo oculto; nunca se escribe en el repositorio.
- Nunca se llama desde el asistente de instalación (comando aparte, uso manual por SSH).
- Compatible con local y Hostinger por SSH: sin dependencias de entorno de desarrollo (no usa rutas de Windows ni nada ligado a XAMPP/Laragon).

**Verificación:** ejecutar sin `APP_DEMO=true` → falla sin tocar BD; ejecutar dos veces seguidas → mismos recuentos; `--reset` → fechas relativas a "ahora" cambian; `demo:borrar --force` → tablas demo vacías.

## 4. Documentación

- `DEPLOY.md` (nuevo, en español sencillo): cómo cargar la demo en local y en Hostinger por SSH, y cómo borrarla.

## 5. Verificación general y no fusión

- Suite completa (`php artisan test`) en verde.
- No se fusiona `modulo/demo` en `develop` hasta que el usuario confirme que la probó.
