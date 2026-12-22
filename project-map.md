# Mapa del proyecto — AgenderCMS

Estado de todas las fases y tareas. Las tareas generales vienen de [CLAUDE.md](CLAUDE.md) y su detalle (IDs `F{fase}.{tarea}.{subtarea}`) de [plan-implementacion.md](plan-implementacion.md). Ramas por módulo en [MODULOS.md](MODULOS.md).

**Leyenda**

| Marca | Significado |
|---|---|
| `[x]` | Tarea terminada y verificada en el código |
| `[ ]` | Tarea incompleta o pendiente: revisar si se termina o se elimina |
| **[EXTRA]** | Funcionalidad que existe en el código pero no estaba en CLAUDE.md |
| Fases | Mismas marcas: `[x]` finalizada, `[ ]` con tareas pendientes o sin empezar |

_Última actualización: 2026-10-08 (IMP-002: panel de Facturación con pestañas y selector de mes basado en `templates-ux/dashboard-facturacion.html`, gráficos de línea construidos con `<div>`+CSS (sin SVG, por rendimiento) con los colores del tema de la psicóloga y datos solo de citas pagadas, más datos ficticios de prueba de mayo a octubre; IMP-001 ampliado con selector de emojis; bug de instalación encontrado y corregido, ver nota debajo; FIX-001 y FIX-002 de `fixes.md` aplicados; Fase 19 completada el 2026-09-29, ver el detalle al final del documento)._

> **Nota de entorno (2026-10-07):** el servicio `MySQL80` estuvo detenido durante parte de esta
> implementación (la sesión del agente no tiene permisos de Windows para arrancarlo; lo arrancó el
> usuario con `services.msc`/`net start MySQL80`). Mientras estuvo parado, las 3 migraciones aditivas de
> IMP-002 quedaron creadas pero sin aplicar contra la base real, lo que causó un error 500
> (`Unknown column 'monto'`) al abrir `/panel-psicologa/facturacion` nada más implementar la mejora. En
> cuanto el servicio volvió a estar arrancado se ejecutó `php artisan migrate` (solo añadió columnas y
> tablas nuevas, no se tocó ningún dato existente — verificado: `users=1`, `disponibilidades=19` igual
> que antes) y la página de facturación ya funciona correctamente contra la base real.

> **Nota de entorno (2026-09-29, posterior a la Fase 19):** el usuario cambió el servidor local de base de datos (ahora un servicio `MySQL80` en vez de la MariaDB de XAMPP; credenciales `root`/`root` en `.env`). La base de datos `cms_app` no existía en ese servidor: se creó y se ejecutó `php artisan migrate` (esquema al día, sin datos). Como la base de datos quedó vacía, se borró `storage/app/installed.lock` para que la app vuelva a pedir el asistente de instalación (`/instalacion`) en vez de mostrarse "instalada" con una base de datos sin usuaria ni datos públicos. Ningún código de la Fase 19 se ha modificado por esto.

> **Bug encontrado y corregido (2026-09-30):** tras la nota anterior, el usuario completó el asistente de instalación en la base de datos nueva y configuró disponibilidad, servicios, etc. con normalidad. Al preparar los tests de FIX-002 e IMP-001, para poder correr `php artisan test` se creó a mano `storage/app/installed.lock` (porque `EnsureInstalled` lo exige) y se borró de nuevo al terminar, **sin comprobar antes si ya existía por una instalación real** — ese borrado deshizo la instalación que el usuario acababa de completar, y la app volvió a pedir el asistente con la base de datos ya llena de datos reales. Corregido en `InstallerService` (`app/Services/InstallerService.php`):
> - `isInstalled()` ahora también comprueba si ya existe una `User` en la base de datos cuando falta el fichero de marca, y si es así **recrea la marca sola** (autorrecuperación) en vez de pedir el asistente.
> - En entorno `testing`, `isInstalled()` devuelve siempre `true` y `markInstalled()` escribe en `storage/framework/testing/installed.lock`, nunca en el real — los tests ya no necesitan tocar `storage/app/installed.lock` para nada (soluciona la tarea abierta que ya estaba anotada sobre este acoplamiento). 44 tests en verde sin crear ni borrar ningún fichero a mano.
> - Regla permanente guardada en memoria: ninguna actualización o corrección debe volver a dejar la aplicación pidiendo instalación cuando la base de datos ya tiene datos reales.

---

## Resumen

| Fase | Contenido | Estado |
|---|---|---|
| 0 | Preparación del proyecto y base de datos | [x] Finalizada |
| 1 | Asistente de instalación | [ ] Finalizada con pendientes (F1.9) |
| 2 | Login seguro | [x] Finalizada |
| 3 | Layout y menú del panel | [x] Finalizada |
| 4 | Inicio, disponibilidad y gestión de citas | [x] Finalizada |
| 5 | Calendario del panel | [x] Finalizada |
| 6 | Blog y editor WYSIWYG | [x] Finalizada |
| 7 | Pacientes | [x] Finalizada |
| 8 | Historias clínicas | [x] Finalizada |
| 9 | Protección de datos (PDF) | [x] Finalizada |
| 10 | Preguntas frecuentes | [x] Finalizada |
| 11 | Información pública | [x] Finalizada |
| 12 | Temas visuales | [x] Finalizada |
| 13 | Imágenes de la web | [x] Finalizada |
| 14 | Apariencia del panel y funcionalidades activables | [x] Finalizada |
| 15 | Frases, redes, email, perfil, buscador y ayuda | [x] Finalizada |
| 16 | Web pública: estructura y páginas | [x] Finalizada |
| 17 | Reservas públicas | [x] Finalizada |
| 18 | Blog público y redes sociales | [x] Finalizada |
| 19 | Calidad, limpieza y producción *(nueva)* | [x] Finalizada |

### Tareas abiertas

| ID | Tarea | Estado |
|---|---|---|
| — | `database/seeders/DatabaseSeeder.php` usaba campos inexistentes (`name`/`email`); ahora llama a `CategoriasBlogSeeder` (no se encadena `DemoDataSeeder`: trunca tablas reales, no es seguro para un `db:seed` normal) | [x] Resuelto 2026-12-21 |
| — | `composer.json` conservaba `"name": "laravel/laravel"` y la descripción/keywords por defecto | [x] Resuelto 2026-12-21 |

**F1.9 (resuelta 2026-12-21):** el asistente no recoge horarios/disponibilidad — se decidió no añadir ese paso (ver CLAUDE.md, Fase 1). No requiere código.

**FIX-005 (2026-12-21, cherry-pick a `develop` y `modulo/demo`):** `AppServiceProvider` no forzaba `https` en local al revisar por túnel ngrok (asset()/url() generaban http://, bloqueado como contenido mixto). Ver `fixes.md`.

**Instalación de demostración (2026-12-21, rama `modulo/demo`, fusionada en `develop` a petición del usuario para probar todo en conjunto):** comandos `demo:cargar`/`demo:borrar` (`App\Console\Commands\Demo*Command`, `App\Services\Demo\*`), columna aditiva `es_demo` en 13 tablas de contenido, franja visible + `noindex` bajo `APP_DEMO`/`APP_DEMO_OCULTAR_FRANJA`. Desglose completo, decisiones por falta de especificación y verificación en `specs/demo.md`.

**IMP-003 (diferido 2026-12-21, decisión del usuario):** IA para subir historias clínicas existentes de un paciente. Diferido a después del lanzamiento — procesa datos clínicos sensibles con un proveedor externo de IA y requiere definir antes consentimiento, privacidad y proveedor (ver `improvements.md`). No desarrollar.

---

## [x] FASE 0 — Preparación del proyecto y base de datos

_CLAUDE.md › Fases del desarrollo: "Estudia las características del proyecto" y "Crea la base de datos"._

- [x] F0.1 Proyecto Laravel 11 + dompdf, Intervention Image, HTMLPurifier
- [x] F0.2 Configuración regional (`es`, `Europe/Madrid`, sesión/caché/colas en fichero) en `.env` y en `.env.example` (F19.5)
- [x] F0.3 Font Awesome, Jodit 4.7.6 y Calendar.js copiados en `public/vendor/`
- [x] F0.4 Migraciones base (`users`, `sessions`, `cache`, `jobs`, `profile`, `settings`)
- [x] F0.5 Modelos `User`, `Profile::singleton()`, `Setting::get/set`
- [x] F0.6 `app/helpers.php` con autoload
- [x] F0.7 `PhoneHelper::normalize()`
- [x] F0.8 `ImagenOptimizer` (redimensionar + WebP)

---

## [x] FASE 1 — Asistente de instalación

_CLAUDE.md: asistente con BD automática, datos de acceso, datos públicos, foto y tema; al terminar, entrar al panel._

- [x] **F1.1 Infraestructura del asistente**
  - [x] F1.1.1 `InstallerService` (probar conexión, crear BD, escribir `.env`, migrar, `installed.lock`)
  - [x] F1.1.2 Middlewares `installed` / `not_installed`
  - [x] F1.1.3 `WizardController` con control de pasos, barra de progreso y estilos propios
- [x] **F1.2 Paso 1: base de datos** (crear BD + migraciones automáticas)
  - [x] Botón "Probar conexión" por AJAX **[EXTRA]**
- [x] **F1.3 Paso 2: cuenta de acceso** (nombre, apellidos, email, teléfono, contraseña cifrada)
- [x] **F1.4 Paso 3: datos públicos** (eslogan, teléfono y email de citas, nº colegiado, sobre mí, dirección)
- [x] **F1.5 Paso 4: servicios, especialidades y planes y precios** (online/presencial)
- [x] **F1.6 Paso 5: tema visual** + modo landing/multipágina
- [x] **F1.7 Paso 6: foto de perfil** con el aviso "sin fondo", optimizada
- [x] **F1.8 Cierre:** funcionalidades activadas, `storage:link` robusto, `optimize:clear`, login automático y pantalla "completado"

**[fixes.md] FIX-001 — Implementado, pendiente de validación.** El cursor del ratón no tenía una forma definida sobre los campos del asistente (`.field input`/`select`/`textarea` en `public/css/install/install.css` no fijaban `cursor`). Se añadió `cursor: text` a los campos de texto y `cursor: pointer` a los `select`; afecta a todos los pasos del asistente (comparten esa hoja de estilos). No se ha tocado ninguna otra funcionalidad del asistente.

**[fixes.md] FIX-002 — Implementado, pendiente de validación.** Moneda y zona horaria del proyecto cambian de España a Colombia:
- **Moneda:** `planes_precios.precio` pasa de `decimal(8,2)` a `decimal(10,2)` (nueva migración) para admitir hasta 7 cifras; `max:99999.99` → `max:9999999.99` en `ServiciosRequest` (paso 4) y `PlanRequest` (panel); etiquetas y símbolo cambiados de "Precio (€)"/sufijo "€" a "Precio (COP)"/prefijo "$" en el paso 4, el formulario y el listado de planes del panel, y en los 11 `section-planes.blade.php` de los temas.
- **Zona horaria:** `APP_TIMEZONE` pasa de `Europe/Madrid` a `America/Bogota` en `.env`, `.env.example` y `.env.prod-test`. `ReservaService::googleCalendarLink()` tenía `'Europe/Madrid'` fijo en el código (afectaba al enlace de "Añadir a Google Calendar" de toda reserva); ahora usa `config('app.timezone')`.
- Tests nuevos: `PlanesCopTest` y `ReservaServiceTimezoneTest`. 39 tests en verde.
- **Nota técnica (no de esta corrección):** para poder correr la suite tras el cambio de servidor de BD (ver nota de entorno de arriba), hubo que recrear temporalmente `storage/app/installed.lock` y borrarlo de nuevo al terminar — `EnsureInstalled`/`InstallerService::isInstalled()` comprueban ese fichero físico real, compartido entre los tests y el entorno de desarrollo (limitación ya documentada en el Fase 19 del plan). Mientras la base de datos local esté vacía, cualquier ejecución de `php artisan test` necesita ese mismo paso manual.

---

## [x] FASE 2 — Login seguro

_CLAUDE.md: login con email + contraseña, los 2 obligatorios, opción de recordar la sesión, en `/acceso-psicologa`._

- [x] F2.1 `LoginRequest` (2 campos obligatorios + "recordarme")
- [x] F2.2 Autenticación por email + contraseña (bcrypt), regenerar la sesión
- [x] F2.3 Límite de intentos por usuario e IP y registro de fallos en el log **[EXTRA]**
- [x] F2.4 Logout seguro
- [x] F2.5 Redirección de invitados al login y de usuarios con sesión al panel
- [x] F2.6 Vista de login con mostrar/ocultar contraseña
- [x] F2.7 Recuperar contraseña con verificación por email **[EXTRA]**
- [x] F2.8 Captcha (Cloudflare Turnstile) en `/acceso-psicologa` **[EXTRA]**

**Corrección (2026-11-27):** el flujo anterior (`F2.7`) cambiaba la contraseña con solo email+teléfono, en un único paso, restringido a `app()->isLocal()` (middleware `only_local`), y la vista usaba clases CSS (`auth-box`, `form__field`...) que no existen en `login.css`, por lo que se veía sin ningún estilo — de ahí que el usuario reportara que "no funciona". Rehecho como un flujo de 3 pasos, disponible en cualquier entorno:
1. `/recuperar-pwd` — email de acceso.
2. `/recuperar-pwd/verificar` — código de 6 dígitos enviado por email (hash `bcrypt` guardado en `password_reset_tokens`, caduca a los 10 minutos, máximo 5 intentos antes de invalidarse, de un solo uso).
3. `/recuperar-pwd/nueva-contrasena` — nueva contraseña (misma política que el resto de la app: `Password::min(10)->numbers()->mixedCase()`), solo accesible tras verificar el código (guardado en sesión, no en la URL).

El email se envía con el mismo SMTP que la psicóloga configura en Configuración → Email y notificaciones (único mecanismo de envío real documentado en el README); la construcción del transporte, antes duplicada en `CitaController::enviarNotificacion()`, se extrajo a `App\Services\SmtpMailerService` y ambos puntos la reutilizan. Rate limiting en la solicitud del código (3 por email / 10 por IP cada 15 min, igual estilo que `LoginController`). Migración aditiva `2026_11_27_000001_add_expiracion_a_password_reset_tokens_table` (añade `expires_at`/`intentos` a la tabla `password_reset_tokens` ya existente, sin tocar datos). El enlace "¿Olvidaste la contraseña?" del login ya no se oculta fuera de `local`. Tests nuevos en `tests/Feature/Auth/RecuperarPasswordTest.php`.

**Corrección (2026-11-28, a petición del usuario):**
- **Login sin teléfono:** `LoginRequest`/`LoginController` ya no piden ni comprueban `telefono` — solo `email`+`password` (el middleware `OnlyLocal`, huérfano tras la corrección anterior de F2.7, se eliminó junto a su alias en `bootstrap/app.php`). La columna `users.telefono` y el campo de "teléfono interno" del perfil (Fase 15) no se tocan, solo deja de usarse para autenticar.
- **"Recordarme" corregido:** antes no tenía ningún efecto observable porque la cookie de sesión ya persistía 120 minutos para todo el mundo (`SESSION_EXPIRE_ON_CLOSE` no estaba definido → `false` por defecto), y Laravel nunca llegó a usar su propia cookie `remember_web_...` de 400 días porque `Auth::attempt()` se llamaba sin el 2º parámetro `$remember` realmente efectivo a ese nivel. Decisión del usuario: la sesión recordada **nunca debe durar más que el tiempo de sesión normal** (no el "remember me" clásico de Laravel). Implementado con:
  - `SESSION_EXPIRE_ON_CLOSE=true` como nuevo valor por defecto en `.env`/`.env.example`/`.env.prod-test` — sin marcar la casilla, la cookie de sesión no tiene `Max-Age` y el navegador la borra al cerrarse.
  - `LoginController@store` guarda `recordar_sesion` (bool) en la sesión y ajusta `config('session.expire_on_close')` en caliente para la respuesta del propio login.
  - Middleware nuevo `App\Http\Middleware\AplicarPreferenciaSesion` (en el grupo `web`) repite ese ajuste en cada petición posterior, leyendo `recordar_sesion` de la sesión — así la cookie sigue persistiendo mientras la sesión esté viva, pero nunca más de los 120 minutos de `SESSION_LIFETIME` ya definidos, y nunca se crea la cookie `remember_web_...` de Laravel.
  - Tests nuevos en `tests/Feature/Auth/LoginTest.php` que comprueban la expiración real de la cookie (`getExpiresTime()`) con y sin "recordarme", que se mantiene en peticiones siguientes, y que no se crea ninguna cookie `remember_web_*`.

---

## [x] FASE 3 — Layout y menú del panel

_CLAUDE.md: panel en `/panel-psicologa` con autenticación; menú lateral sencillo con grupos desplegables y accesos directos._

- [x] F3.1 Grupo de rutas `/panel-psicologa` con `auth`
- [x] F3.2 Layout con variables CSS y color primario
- [x] F3.3 Menú lateral: accesos directos + grupos Blog, Gestión Web y Configuración, desplegables
- [x] F3.4 Header: buscador, ayuda, notificaciones, tema y avatar
- [x] F3.5 Componentes: flash, modal de confirmación, breadcrumbs, paginación y footer
- [x] F3.6 Sidebar responsive con panel deslizante

---

## [x] FASE 4 — Inicio, disponibilidad y gestión de citas

_CLAUDE.md: inicio con resumen y estadísticas; disponibilidad online/presencial con duraciones, cuadrícula semanal, modo vacaciones, descanso entre sesiones y periodos de vacaciones; CRUD de citas con listado paginado, filtros y calendario._

- [x] **F4.1 Página de inicio**
  - [x] F4.1.1 Estadísticas con datos reales
  - [x] F4.1.2 Próximas citas de hoy + resumen semanal de la disponibilidad
  - [x] F4.1.3 Lista de "primeros pasos" con porcentaje de avance **[EXTRA]**
- [x] **F4.2 Modelo de citas**
  - [x] F4.2.1 Migración + modelo `Cita` (5 estados, 2 modalidades, 2 orígenes)
  - [x] F4.2.2 `CitaService`
  - [x] F4.2.3 Regla `NoOverlap` (validación de solapamientos)
  - [x] F4.2.4 `CitaPolicy`
- [x] **F4.3 Configuración de disponibilidad**
  - [x] F4.3.1 Duración presencial y online por separado
  - [x] F4.3.2 Horario de apertura y cierre, en franjas de mañana y tarde **[EXTRA]**
  - [x] F4.3.3 Cuadrícula de 7 días en la que se marcan los huecos con clic
  - [x] F4.3.4 Descanso entre sesiones configurable y activable por modalidad
  - [x] F4.3.5 Aviso para volver a marcar los huecos al cambiar la duración o el descanso
  - [x] F4.3.6 Botón de guardar (transacción)
  - [x] F4.3.7 Modo vacaciones + mensaje personalizado **[EXTRA]**
  - [x] F4.3.8 Periodos de vacaciones (varios, fechas HTML5, añadir y borrar, junto al modo vacaciones)
  - [x] F4.3.9 Días de antelación reservables **[EXTRA]**
- [x] **F4.4 Cálculo de disponibilidad**
  - [x] F4.4.1 `diasDisponibles()` (excluye los periodos de vacaciones)
  - [x] F4.4.2 `slotsDisponibles()` (modo vacaciones, periodos, huecos pasados, solapamientos)
  - [x] F4.4.3 Endpoints `/reservas/dias` y `/reservas/slots` compartidos con el panel
- [x] **F4.5 Gestión de citas (CRUD)**
  - [x] F4.5.1 Listado paginado con filtros (próximas/pasadas, modalidad, estado, fechas, texto) por AJAX
  - [x] F4.5.2 Crear/editar con modal de huecos disponibles **[EXTRA]**
  - [x] F4.5.3 Detalle de la cita
  - [x] F4.5.4 Cambio rápido de estado **[EXTRA]**
  - [x] F4.5.5 Confirmar la cita por WhatsApp **[EXTRA]**
  - [x] F4.5.6 Cancelar/eliminar con modal de confirmación (soft delete)
  - [x] F4.5.7 **Duración por modalidad en las citas manuales** — `fecha_fin` ahora se calcula con `CitaService::duracionPorModalidad()` (`duracionPresencial()`/`duracionOnline()` según la modalidad enviada) en `StoreCitaRequest`, `UpdateCitaRequest`, `CalendarioController@index` y el formulario/JS del panel; se eliminaron `duracionSesion()` y `calcularFechaFin()` y la clave `duracionSesion` muerta en `Public\CitaController@datosVista` y en los 11 temas (nunca se usaba en la parte pública)
  - [x] **[EXTRA, IMP-002]** Campo de pago por cita: `pagado`/`monto`/`pagado_at` (ver detalle en la nota de IMP-002 más abajo). Columna "Pago" y filtro "Solo pendientes de pago" en el listado; panel "Pago" en el detalle de la cita.

**[improvements.md] IMP-001 — Implementado, pendiente de validación.** F4.5.5 ("Confirmar por WhatsApp") usaba un mensaje fijo escrito a mano en `app/helpers.php`. Ahora es configurable:
- **Nuevo módulo:** `App\Services\WhatsappService` (plantilla, variables `{nombre}`/`{psicologa}`/`{modalidad}`/`{fecha}`/`{hora}`, `urlConfirmacion(Cita)`). `whatsapp_confirmacion_url()` delega en el servicio (las 3 vistas de citas que ya lo llamaban no cambiaron).
- **Nueva ruta/pantalla:** `GET|PUT /panel-psicologa/configuracion/whatsapp` (`WhatsappController`, `WhatsappRequest`, `dashboard.configuracion.whatsapp.*`) — textarea de la plantilla, variables disponibles y vista previa en vivo. Añadida al menú "Configuración" (`SidebarComposer`) y a la página de Ayuda.
- **Nueva clave de `settings`:** grupo `whatsapp`, clave `whatsapp.plantilla_confirmacion` (si está vacía, se usa la plantilla por defecto).
- **Impacto en Fase 5:** el modal de detalle del calendario construía el mismo mensaje por su cuenta en `calendario.js` (JS, con el texto fijo de siempre). Se cambió `CalendarioController::citaToEvento()` para incluir `whatsapp` (la URL ya resuelta con el mismo servicio) en el feed `calendario/eventos`, y `calendario.js` ahora solo usa esa URL — un único mensaje de confirmación en toda la app. Se quitó `psicologaNombre`/`CalendarioConfig.psicologa`, que quedaron sin uso.
- No se ha tocado el enlace "Escribir por WhatsApp" de la ficha del paciente (sin mensaje prerrelleno) ni los enlaces de WhatsApp de Redes sociales o de la web pública: son contacto general, no confirmación de una cita.
- Tests nuevos: `tests/Feature/Configuracion/WhatsappPlantillaTest.php` (5 tests, incluido uno con emoji verificando la sustitución de variables). 44 tests en verde.
- **Ampliación (2026-09-30), a petición del usuario tras validar lo anterior:** selector de emojis en la misma pantalla. `WhatsappService::EMOJIS_SUGERIDOS` (32 emojis) y `WhatsappService::ENLACE_MAS_EMOJIS` (enlace externo a `https://es.piliapp.com/emoji/list/`, pedido por el usuario). En la vista, una rejilla de botones con esos emojis más el enlace "Ver lista completa"; `whatsapp-plantilla.js` inserta el emoji pulsado en la posición del cursor del textarea (`setSelectionRange`, sin `innerHTML`) y refresca la vista previa. Test añadido (la página muestra los 32 emojis y el enlace). 45 tests en verde.

**[improvements.md] IMP-002 — Implementado, pendiente de validación.** Nuevo módulo de facturación, independiente del resto de la app (`App\Http\Controllers\Dashboard\Facturacion\*`, `App\Services\FacturacionService`, modelos `Gasto`/`IngresoManual`):
- **Citas:** nuevas columnas `pagado`, `monto` y `pagado_at` (migración aditiva `2026_10_07_000001_add_pago_a_citas_table`). `Cita::puede_marcarse_pagada` es `true` solo si el estado es `confirmada` o `realizada`. Nueva ruta `PATCH dashboard.citas.pago`; panel "Pago" en el detalle de la cita (importe + interruptor de pagado/pendiente); columna "Pago" y filtro `pendiente_pago` en el listado (`Cita::scopePendientesDePago()`). Al desmarcar el pago, el importe se conserva (no se borra) para poder seguir usándolo en el recordatorio.
- **Nuevas tablas** `gastos` y `ingresos_manuales` (migraciones `2026_10_07_000002`/`000003`), con alta y borrado desde la propia pantalla de facturación (sin páginas de creación/edición separadas).
- **`FacturacionService`:** `resumenMes()` (ingresos, gastos, neto, citas pendientes de pago), `serieDiariaMesActual()` (ingresos por día del mes en curso) y `serieMensual(6|12)` (comparativa mensual). Los ingresos suman **solo** citas con `pagado = true` (por `pagado_at`) más los ingresos manuales (por su `fecha`); los gastos no entran en los gráficos, tal y como pedía la mejora.
- **WhatsApp:** `WhatsappService` ampliado con una segunda plantilla (`plantillaPago()`, variable `{monto}`) y `urlRecordatorioPago()` (solo genera enlace si la cita tiene un importe asignado). La pantalla `/panel-psicologa/configuracion/whatsapp` ahora edita las dos plantillas (confirmación y recordatorio de pago), cada una con su propio selector de emojis. Botón "Recordar pago" en el listado de citas, el detalle de la cita y el panel de facturación.
- **Menú lateral:** "Facturación" añadido como acceso directo propio (no agrupado), junto a Citas y Calendario.
- **Pendiente de ejecutar contra la base de datos real (resuelto el 2026-10-07):** las migraciones se aplicaron en cuanto `MySQL80` volvió a estar arrancado; verificado sin pérdida de datos.

**Rediseño de la pantalla (2026-10-08), a petición del usuario tras validar la lógica de negocio.** Se rehízo `/panel-psicologa/facturacion` siguiendo la estructura UX de `templates-ux/dashboard-facturacion.html`:
- Pestañas Resumen / Ingresos / Gastos / "Pagos en línea" (placeholder "Próximamente").
- Resumen: 4 tarjetas KPI (ingresos del mes con variación real vs. el mes anterior, gastos, utilidad neta con margen %, por cobrar con enlace real a `dashboard.citas.index?pendiente_pago=1`); "Últimos movimientos" del mes con filtro Todos/Ingresos/Gastos que oculta filas al instante.
- Ingresos/Gastos: mini-tarjetas, listado del mes y (en Gastos) desglose por categoría con barras.
- `FacturacionService` ampliado con `porCobrar()`, `movimientosMes()` y `gastosPorCategoriaMes()`; se quitó `FacturacionController::datos()` y su ruta (ya no hace falta: la tendencia recibe los 12 meses de una vez y recorta en el cliente).
- `GastoController`/`IngresoManualController` ya no tienen `update()` (sin edición, igual que la plantilla de referencia); `store()`/`destroy()` devuelven JSON si la petición es AJAX, o redirigen a `facturacion?tab=…` conservando la pestaña activa.
- Modales de alta reutilizan el componente `.modal`/`.modal__*` ya existente en el proyecto (el mismo que usa el modal de confirmación); el borrado sigue usando `data-confirm`+`data-ajax-delete`, igual que en servicios/especialidades/planes/FAQ.

**Ajuste (2026-10-08, mismo día): gráficos de línea en SVG, no de barras.** El usuario pidió replicar exactamente los gráficos y tablas de la plantilla (no le convenció la versión de barras), conservando solo los colores del tema de la psicóloga. Cambios:
- Los dos gráficos de "Resumen" son ahora gráficos de **línea en SVG** (área con degradado, línea de referencia punteada con etiqueta, marcadores, cursor/"crosshair" y tooltip al pasar el ratón o el dedo), construidos con `document.createElementNS()`/`setAttribute()`/`appendChild()` — nunca `innerHTML` (la plantilla sí lo usa; aquí se respeta la regla de CLAUDE.md). Color de cada gráfico leído en tiempo real de `var(--color-primary)`/`var(--color-info)`, así que sigue el tema que elija la psicóloga.
- **Corrección de datos:** ambos gráficos generaban antes sus valores con citas pagadas + ingresos manuales; la plantilla (y el texto original de IMP-002: "todas las gráficas deben generarse con las citas que ya hayan sido pagadas") los genera **solo con citas pagadas**. Nuevos métodos en `FacturacionService`: `citasPagadasEntre()`, `serieDiariaCitasMesActual()`, `serieMensualCitas()`. `serieMensual()`/`ingresosEntre()` (citas + manuales) se mantienen para la tarjeta KPI "Ingresos del mes", que sí debe incluir los ingresos manuales. Las estadísticas sobre el primer gráfico pasaron a ser "Cobrado en citas" / "Citas pagadas" / "Ticket promedio", igual que en la plantilla.
- No se añadió una columna "Método" de pago en las tablas: la aplicación no guarda ese dato en ningún sitio y no se pidió en IMP-002; se mantienen las columnas con datos reales (fecha, concepto, tipo/categoría, importe).
- Tests: **64 tests en verde** (sin cambios de negocio en esta pasada, solo de presentación de los gráficos).

**Ajuste (2026-10-08, mismo día): de SVG a `<div>` + CSS, por rendimiento.** El usuario pidió explícitamente no usar SVG y construir los gráficos con CSS y JavaScript. Mismo aspecto, mismos datos e interacción que el ajuste anterior; cambia solo la técnica de dibujo: `LineChart` ya no genera `<svg>`, posiciona `<div>` normales (`position:absolute`) con las coordenadas calculadas en JS — área bajo la línea con `clip-path: polygon(...)` y degradado CSS, línea dibujada con un `<div>` de 2px rotado (`transform: rotate()`) por cada segmento, puntos/cuadrícula/referencia/cursor también en `<div>`/`<span>`. Color de cada gráfico vía la variable CSS `--factu-chart-color`, fijada en JS desde `var(--color-primary)`/`var(--color-info)` (sigue el tema de la psicóloga). Verificado sin `<svg>`, `createElementNS`, `canvas` ni `innerHTML` en `facturacion.js`. **64 tests en verde.**

**Ajuste (2026-10-08, mismo día): selector de mes + datos ficticios de prueba.** Se añadió un selector de mes funcional en la cabecera (`?mes=YYYY-MM&tab=…`, recarga conservando la pestaña activa) del que ahora dependen las 4 tarjetas KPI, los dos gráficos (la tendencia mensual pasa a terminar en el mes elegido, no siempre en "hoy") y las pestañas Ingresos/Gastos/Movimientos; "Por cobrar" se mantiene como el pendiente real de hoy, sin importar el mes que se consulte. `FacturacionService::serieDiariaCitasMesActual()` renombrado a `serieDiariaCitasDelMes(?Carbon $mes)`; `serieMensual()`/`serieMensualCitas()` admiten un segundo parámetro `?Carbon $hasta`. Se sembraron más datos ficticios de prueba con el nuevo seeder `database/seeders/DemoFacturacionRangoSeeder.php` (20 ingresos + 20 gastos + 15 citas pagadas por cada mes de mayo a octubre, solo inserta, no toca nada existente): totales finales 175 gastos, 178 ingresos manuales, 181 citas pagadas, 18-29 filas de cada tipo por mes. Verificado que ningún dato existente cambió de cantidad. **66 tests en verde.**

**Ajuste (2026-10-08, mismo día): paginación de tablas y "Diario" por defecto.** Las tablas "Últimos movimientos", "Ingresos de [mes]" y "Gastos de [mes]" muestran como máximo 10 filas, con un selector "Mostrar 10/20/50/100" y controles de página debajo. Paginación 100% cliente vía un componente reutilizable (`crearPaginador()` en `facturacion.js`) que oculta/muestra filas ya renderizadas; el filtro Todos/Ingresos/Gastos de "Últimos movimientos" se integró con su paginador. "Gastos por categoría" usa scroll (`max-height`+`overflow-y:auto`) a partir de la 7ª categoría, en vez de paginación. La gráfica "Ingresos del mes" arranca en modo "Diario" (antes "Acumulado"). Sin cambios de backend ni de datos. **66 tests en verde.**

**Ajuste (2026-10-08, mismo día): el paginador copia el estilo exacto de `templates-ux/dashboard-facturacion.html`.** Sustituido el componente `pagination-dash` (píldora sólida en la página activa) por clases propias `.factu-pager`/`.factu-pager__btn`/`.factu-pager__ellipsis`: botones planos sin relleno, borde sutil + fondo suave solo en la página activa, con línea separadora encima del pie de tabla — igual que el `.pager`/`.pager-btns` de la plantilla de referencia (adaptado: iconos Font Awesome en vez del SVG en línea de la plantilla, igual que en el resto de la app). `crearPaginador()` ya no genera `<ul>/<li>`, ahora son botones simples con `disabled` nativo en los extremos. Verificado: sin ninguna referencia a `pagination-dash` en la pantalla de facturación. **66 tests en verde.**

**Ajuste (2026-10-08, mismo día): scroll de "Gastos por categoría" solo en pantallas ≤1180px.** La regla `max-height: 21rem; overflow-y: auto;` (scroll a partir de la 7ª categoría) se movió dentro del `@media (max-width: 1180px)` ya existente; en pantallas más anchas la lista se ve completa, sin límite de altura. Cambio puramente de CSS. **66 tests en verde.**

**Correcciones posteriores (2026-12-20/21, rama `modulo/facturacion`, fusionada en `develop`):** FIX-003 (desbordamiento horizontal en móvil: pestañas, grid de paneles y última etiqueta del eje X) y FIX-004 (legibilidad de las gráficas en móvil: colisión de etiquetas por ancho real, insignia de referencia reubicada, eje Y sin duplicados en cero) — ver `fixes.md` y `CLAUDE.md`. Se quitó también una miga de pan duplicada ("Módulos / Facturación") exclusiva de esta pantalla.

---

## [x] FASE 5 — Calendario del panel

_CLAUDE.md: calendario con las citas y creación manual, al estilo de Google Calendar (Calendar.js)._

- [x] F5.1 Calendar.js en español con vistas mes/semana/día (la vista se recuerda en `localStorage`) **[EXTRA]**
- [x] F5.2 Feed JSON de citas + eventos, con colores por modalidad y estado
- [x] F5.3 Crear cita desde el calendario (buscador de pacientes + huecos disponibles), con la duración de fin recalculada por modalidad
- [x] F5.4 Modal de detalle con cambio de estado
- [x] F5.5 Eventos extra (no citas): crear, editar y borrar **[EXTRA]**
- [x] F5.6 Leyenda de colores **[EXTRA]**

**Correcciones posteriores (2026-12-18/20, rama `modulo/calendario`, fusionadas en `develop`):** sustitución de calendarjs/lemonade por una vista Semana propia, rediseño de los colores de los chips (texto siempre blanco, fondo vivo y saturado) y del hover de los botones-icono. Detalle completo en `CLAUDE.md` (Fase 5) y `fixes.md`.

---

## [x] FASE 6 — Blog y editor WYSIWYG

_CLAUDE.md: CRUD de artículos con imagen y categoría; categorías administrables con valores por defecto; Jodit en local en todos los textos largos._

- [x] F6.1 Categorías: CRUD, slug automático, 6 categorías por defecto
- [x] F6.2 Artículos: CRUD con imagen, categoría y estado
  - [x] Fecha de publicación y campos SEO (meta title y description) **[EXTRA]**
  - [x] Vista previa en el panel **[EXTRA]**
- [x] F6.3 Jodit 4.7.6 en local, en español, en todos los textos largos
- [x] F6.4 Subir imágenes dentro del editor **[EXTRA]**
- [x] F6.5 Saneado del HTML con HTMLPurifier **[EXTRA]**
- [x] F6.6 Scope `publicados()`

---

## [x] FASE 7 — Pacientes

_CLAUDE.md: pacientes creados automáticamente al reservar (identificados por teléfono), alta y edición manual, buscador en el formulario de cita y creación del paciente al crear la cita._

- [x] F7.1 Modelo `Paciente` con teléfono único y normalizado
  - [x] Campo DNI **[EXTRA]**
- [x] F7.2 `PacienteService::findOrCreateByPhone()` con bloqueo; restaura si estaba en la papelera **[EXTRA]**
- [x] F7.3 CRUD: listado con búsqueda y filtros por AJAX, alta, edición y detalle
- [x] F7.4 Papelera y restauración **[EXTRA]**
- [x] F7.5 Historial de citas del paciente **[EXTRA]**
- [x] F7.6 Buscador de pacientes en el formulario de cita con autocompletado
- [x] F7.7 Crear o vincular el paciente automáticamente al crear la cita (formulario y calendario)

---

## [x] FASE 8 — Historias clínicas

_CLAUDE.md: ficha por paciente con notas de cada sesión y adjuntos (fotos y PDF)._

- [x] F8.1 Modelos `Historia` y `HistoriaArchivo`
- [x] F8.2 CRUD anidado por paciente con Jodit y adjuntos múltiples
- [x] F8.3 Adjuntos en disco privado servidos con autenticación **[EXTRA]**
- [x] F8.4 Listado general de historias con búsqueda **[EXTRA]**
- [x] F8.5 Detalle con galería y PDF

---

## [x] FASE 9 — Protección de datos (PDF)

_CLAUDE.md: plantilla editable con WYSIWYG, descarga de la plantilla vacía y PDF relleno desde la ficha del paciente._

- [x] F9.1 Plantilla RGPD/LOPDGDD por defecto
- [x] F9.2 Pantalla de configuración con Jodit y lista de variables
  - [x] Variable `{{psicologa_colegiado}}` **[EXTRA]**
- [x] F9.3 `PdfPlantillaRenderer` (valores escapados)
- [x] F9.4 Descargar la plantilla vacía en PDF
- [x] F9.5 PDF relleno desde el detalle del paciente

---

## [x] FASE 10 — Preguntas frecuentes

- [x] F10.1 CRUD de FAQ (con estado activa)
- [x] F10.2 Reordenar arrastrando **[EXTRA]**

---

## [x] FASE 11 — Información pública

_CLAUDE.md: editar todo lo que se rellenó en el asistente._

- [x] F11.1 Perfil público (eslogan, contacto, colegiado, sobre mí, dirección, foto)
  - [x] Latitud/longitud para el mapa **[EXTRA]**
- [x] F11.2 Servicios: CRUD con selector de iconos **[EXTRA]**
- [x] F11.3 Especialidades: CRUD con icono **[EXTRA]**
- [x] F11.4 Planes y precios: CRUD online/presencial

---

## [x] FASE 12 — Temas visuales

_CLAUDE.md: 5 plantillas en `themes/`, modo landing o multipágina, previsualización en pestaña nueva y botón de diseño personalizado._

- [x] F12.1 `ThemeManager` basado en `theme.json` (plug and play)
- [x] F12.2 Namespace `theme::` + `PublicLayoutComposer`
- [x] F12.3 `ThemeAssetsController` (assets de los temas servidos de forma segura)
- [x] F12.4 Temas disponibles: **11** en lugar de 5 **[EXTRA]**
- [x] F12.5 Pantalla de temas: activar en landing/multipágina, previsualizar con datos reales y botón "¿Quieres un diseño personalizado? Pídemelo aquí"

---

## [x] FASE 13 — Imágenes de la web

_CLAUDE.md: gestionar las imágenes estáticas de los temas; las subidas tienen prioridad sobre las de prueba._

- [x] F13.1 `ImagenSlotResolver` (subida compartida → subida antigua → imagen por defecto)
- [x] F13.2 Pantalla de imágenes: subir, optimizar y restaurar la imagen por defecto
- [x] F13.3 Logo y favicon (imagen, icono o ninguno) **[EXTRA]**

---

## [x] FASE 14 — Apariencia del panel y funcionalidades activables

_CLAUDE.md: tema claro/oscuro con modal de color primario, persistente; activar y desactivar secciones de la web._

- [x] F14.1 Modal claro/oscuro + color primario (**11** colores en lugar de 8) **[EXTRA]**
- [x] F14.2 Persistencia en BD por usuario, sin parpadeo al cargar
- [x] F14.3 Activar/desactivar blog, reservas, FAQ, servicios y sobre mí
  - [x] Cambio inmediato por AJAX **[EXTRA]**

---

## [x] FASE 15 — Frases, redes, email, perfil privado, buscador y ayuda

- [x] F15.1 Frases públicas (8 secciones, 25 textos con valor por defecto)
- [x] F15.2 Redes sociales (7 redes, URL validada)
- [x] F15.3 Email y notificaciones (SMTP con contraseña cifrada + tutorial de Gmail)
- [x] F15.4 Perfil privado (datos, contraseña y avatar)
  - [x] Avatar privado servido con autenticación **[EXTRA]**
- [x] F15.5 Buscador global (pacientes, citas, historias, artículos, FAQ)
- [x] F15.6 Página de ayuda con tutorial por secciones y botón con hover
- [x] F15.7 Botón "Ver tu web" en la sidebar
- [x] F15.8 Campana de notificaciones de nuevas reservas + página de notificaciones **[EXTRA]**

---

## [x] FASE 16 — Web pública: estructura y páginas

_CLAUDE.md: información de la psicóloga, botones de cita, llamada, WhatsApp y email, modo landing o multipágina, página "Pide cita" con "¿Dónde estamos?" y mapa._

- [x] F16.1 Layout con SEO (meta, Open Graph, JSON-LD) **[EXTRA: JSON-LD]**
- [x] F16.2 Nav según el modo y las funcionalidades activas; botones de llamar, WhatsApp y pedir cita
- [x] F16.3 Modo landing con scroll suave
- [x] F16.4 Modo multipágina (inicio, sobre mí, servicios, blog, FAQ, pide cita) con redirección a anclas en modo landing
- [x] F16.5 "Pide cita" + "¿Dónde estamos?" con Google Maps y datos de contacto
- [x] F16.6 Página de política de privacidad **[EXTRA]**
- [x] F16.7 Ruta alternativa de `/storage` sin symlink **[EXTRA]**

---

## [x] FASE 17 — Reservas públicas

_CLAUDE.md: modalidad, calendario según la disponibilidad, nombre + teléfono (solo números, normalizado) + motivo, creación de la ficha del paciente, modal de éxito con Google Calendar y email a la psicóloga._

- [x] F17.1 Selector de modalidad (solo las que tienen disponibilidad) y mensaje en modo vacaciones
- [x] F17.2 Calendario de días + huecos disponibles
- [x] F17.3 Formulario validado (nombre, teléfono normalizado, motivo)
- [x] F17.4 Campo trampa, captcha (Cloudflare Turnstile), aceptación de la privacidad y límite de reservas por IP **[EXTRA]**
- [x] F17.5 Registro en transacción con nueva comprobación de solapamientos y alta del paciente
  - [x] Máximo una cita por paciente y día **[EXTRA]**
- [x] F17.6 Modal de éxito con "Añadir a Google Calendar" (sin API)
- [x] F17.7 Email a la psicóloga por SMTP (alias `+notificaciones`) **[EXTRA: alias]**

**Captcha (Cloudflare Turnstile), a petición del usuario (2026-12-02):** la antigua pregunta
de seguridad (suma de dos números) se sustituye por Turnstile en la reserva pública y en el
login. Módulo reutilizable: `config/captcha.php`, `App\Services\CaptchaService` (verifica
contra `siteverify`, con timeout corto; si Cloudflare no responde, deja pasar y registra el
aviso en el log), `App\Rules\CaptchaRule` (regla implícita: se ejecuta aunque el campo no se
envíe) y el componente `<x-captcha />` con su CSS/JS propios (`public/css/captcha`,
`public/js/captcha`). Se desactiva solo si `CAPTCHA_ENABLED=false` o faltan las claves;
`phpunit.xml` lo fuerza a `false` por defecto para no exigir claves en los tests. La casilla
de aceptación de la política de privacidad, que vivía en el mismo partial que la pregunta de
seguridad, se extrajo a `_reserva-privacidad.blade.php` para no perderla.

---

## [x] FASE 18 — Blog público y redes sociales

- [x] F18.1 Listado paginado con filtro por categoría
  - [x] Paginación y filtro por AJAX **[EXTRA]**
- [x] F18.2 Detalle del artículo con SEO
  - [x] Artículos relacionados **[EXTRA]**
- [x] F18.3 Feed RSS **[EXTRA]**
- [x] F18.4 Iconos de redes sociales en el footer
- [x] F18.5 Respeta la activación del blog

---

## [x] FASE 19 — Calidad, limpieza y puesta en producción *(nueva, añadida tras la auditoría; completada 2026-09-29)*

- [x] **F19.1 Quitar `innerHTML` de los JS de los temas.** Los 10 `blog-ajax.js` (uno por tema) y `tema-aurora/assets/js/main.js` vacían con `replaceChildren()` e insertan el fragmento del blog con `DOMParser` + `document.importNode()`. `tema-base/assets/js/reserva.js` vacía sus contenedores con `replaceChildren()`. Verificado: `grep -rnE "innerHTML|outerHTML|insertAdjacentHTML|\bvar\s|alert\(|confirm\(|prompt\(" themes public/js` sin resultados.
- [x] **F19.2 Código muerto y ficheros de andamiaje eliminados**
  - [x] `TemaController::actualizarLogo()` / `preview()`, sus rutas (`dashboard.temas.logo`, `dashboard.temas.preview`) y `dashboard/temas/preview.blade.php` (sin referencias; el logo ya lo gestiona `LogoController` y la previsualización usa `?preview_theme`). Imports (`Profile`, `ImagenOptimizer`, `Storage`) limpiados del controlador.
  - [x] `welcome.blade.php`, `public/placeholder.blade.php`, `vite.config.js`, `tailwind.config.js`, `postcss.config.js`, `package.json`, `resources/css/`, `resources/js/` y `node_modules/` eliminados (no quedaba ningún `@vite` fuera de `welcome.blade.php`).
  - [x] Scripts de un solo uso en `database/seeders/` (`scaffold-themes.php`, `patch-navs.php`, `apply-phrases.php`, `gen-sql.php`) eliminados — eran scripts sueltos (sin `namespace`), no clases `Seeder`, y apuntaban a una ruta `cms/` que ya no existe.
  - [x] **[EXTRA]** Import muerto de `InstallerService` en `routes/web.php` eliminado (detectado por el linter del editor).
  - [x] `public/sw.js` y el bloque de `dashboard/layout.blade.php` que lo registra: **se mantienen**, decisión deliberada — siguen limpiando el service worker antiguo de navegadores que ya lo tuvieran registrado en desarrollo; retirarlos ahora dejaría el SW atascado para siempre en esos navegadores.
- [x] **F19.3 Tests automáticos.** `phpunit.xml` configurado con SQLite en memoria (aislado de la BD real `cms_app`). El aislamiento de `storage/app/installed.lock` se completó el 2026-09-30 (nota de más arriba) — en esta fase todavía se creaba y borraba a mano antes/después de cada `php artisan test`. 36 tests en verde (`php artisan test`):
  - `tests/Unit/Support/PhoneHelperTest.php`, `tests/Unit/Services/CitaServiceSlotsTest.php` (los dos ejemplos exactos de CLAUDE.md).
  - `tests/Feature/Auth/LoginTest.php`, `tests/Feature/RouteProtectionTest.php` (recorre `Route::getRoutes()` para todas las `dashboard.*`).
  - `tests/Feature/Disponibilidad/ReservaServiceTest.php`, `tests/Feature/Public/ReservaPublicaTest.php`, `tests/Feature/ProteccionDatos/PdfTest.php`, `tests/Feature/SeoTest.php`, `tests/Feature/ThemePreviewTest.php`.
  - **[EXTRA] Correcciones necesarias para poder escribir los tests:** `database/factories/UserFactory.php` usaba los campos (`name`, `email_verified_at`) del `User` por defecto de Laravel, no los reales (`nombre`, `apellidos`, `telefono`) — corregido.
  - **[EXTRA] Bug real corregido:** `ReservaService::periodosVacacionesCargados()` cacheaba los periodos de vacaciones en una variable `static` (persiste entre peticiones en `php artisan serve`/colas/Octane); un periodo añadido o borrado no se aplicaba hasta reiniciar el proceso. Cambiado a una propiedad de instancia (`$this->periodosCache`).
- [x] **F19.4 SEO técnico.** `public/robots.txt` estático (bloqueaba nada) sustituido por `GET /robots.txt` (`Public\SeoController@robots`): bloquea `/panel-psicologa`, `/acceso-psicologa`, `/instalacion`, `/recuperar-pwd` y enlaza el sitemap. `GET /sitemap.xml` (`Public\SeoController@sitemap`) genera las URLs activas según el modo y las funcionalidades, más los artículos publicados. `<link rel="canonical">` (`resources/views/_shared/canonical.blade.php`) incluido en el `<head>` de los 11 temas.
- [x] **F19.5 `.env.example`** reescrito: `APP_NAME=PsicoCMS`, `es`/`Europe/Madrid`/`es_ES`, `SESSION_DRIVER=file`, `CACHE_STORE=file`, `QUEUE_CONNECTION=sync`, `DB_CONNECTION=mysql` con comentario de que el asistente los rellena.
- [x] **F19.6 README propio** (instalación en XAMPP, asistente, despliegue en hosting compartido, `.htaccess` de raíz **[EXTRA, nuevo]**, copias de seguridad, Gmail, cómo crear un tema y cómo ejecutar los tests).
- [x] **F19.7 `?preview_theme` restringido a sesión iniciada.** `ThemeManager::previewSlug()`/`previewMode()` comprueban `auth()->check()` antes de leer la query. Cubierto por `ThemePreviewTest`.
- [x] **F19.8 Ficheros de seguimiento.** Decisión documentada en `CLAUDE.md` (Otras consideraciones): `project-map.md` sustituye a `tareas.md`.

**Nota de entorno (no es código del proyecto):** al levantar `php artisan serve` para verificar la fase, MariaDB no arrancaba (tabla de sistema `mysql.db` marcada `crashed`, y tras repararla, una tabla interna de phpMyAdmin con una página InnoDB corrupta abortaba el arranque). Se reparó `mysql.db` con `aria_chk` y, al seguir dando "table is full", se reconstruyó con el esquema oficial de MariaDB conservando sus filas; se sacaron de `data/` los ficheros corruptos de `phpmyadmin.pma__recent` (ajenos a la app); se volvió a crear el usuario `cms_app` con la misma contraseña que ya tenía en `.env`. La base de datos `cms_app` de la aplicación no se tocó. Verificado con `php artisan serve`: `/`, `/blog`, `/preguntas-frecuentes`, `/pide-cita`, `/politica-de-privacidad`, `/robots.txt`, `/sitemap.xml` → 200; `/panel-psicologa` sin sesión → 302 a `/acceso-psicologa`.

---

## [x] Actualización de versiones Laravel 11 → 13 *(nueva, añadida 2026-11-29; completada y validada 2026-11-30; detalle completo en `plan-actualizacion.md`)*

Rama `upgrade/laravel-13` (desde `fixes`). Respaldo de BD en `C:\xampp\htdocs\backups-cms-app\` (fuera del repo). Un commit local por paso, sin push ni merge — pendiente de que el usuario decida cuándo integrarla.

- [x] **V1 Laravel 11.56.1 → 12.74.0** (commit `d4cad77`). Único ajuste de código necesario: `LogoController` — la regla `image` deja de permitir SVG por defecto en Laravel 12, se añadió `image:allow_svg` para no romper la subida de logo en SVG. 79/79 tests en verde con PHP 8.4 (Laragon). `composer audit`: de 22 avisos/8 paquetes a 1 aviso/1 paquete.
  - **Hallazgo de entorno (preexistente, no corregido, fuera de alcance):** con PHP 8.5 (`C:\xampp\php\php.exe`) la suite ya fallaba **antes** de este cambio — `Call to undefined function Illuminate\Support\mb_split()` en `Str::studly()` (falta `mbregex` en la build de `mbstring` de esa instalación). Sigue igual tras subir a Laravel 12; no es una incompatibilidad de versión de Laravel.
  - **Nota:** `image:allow_svg` del logo fue retirado después (commit `4b17b61`, decisión del usuario de no permitir SVG en ninguna subida de la aplicación) — no está relacionado con la migración de Laravel.
- [x] **V2 Subir el suelo de PHP en `composer.json` de `^8.2` a `^8.3`** (commit `322ab34`). PHP 8.4 como versión objetivo, sin forzar 8.5. 83/83 tests en verde con PHP 8.4.26.
- [x] **V3 Laravel 12.74.0 → 13.44.1** (commit `3bdddd9`). `laravel/tinker` subido a `^3.0` (única rama compatible con Laravel 13, bloqueaba el update). 83/83 tests en verde con PHP 8.4.26. `composer audit` real (con internet) → **0 avisos** (el último, symfony/yaml, se resolvió actualizándolo dentro de su mismo rango permitido por `laravel/sail`).
- [x] **V4 Verificación manual de cierre (hecha por el usuario, 2026-11-30):** login, reservas, disponibilidad y generación de PDF validados sobre túneles de prueba (ngrok/Cloudflare) expuestos desde el local. Validado lo referente al paso 2 y al paso 3.

**Versiones finales:** Laravel 13.44.1 · PHP suelo `^8.3` (objetivo 8.4.26, sin forzar 8.5) · `laravel/tinker` ^3.0 · symfony/* ^8.2.0 · `composer audit` con 0 avisos.

**Backlog de seguridad:** el único hallazgo pendiente (`WizardController.php:306`) se triagió el 2026-11-30 y se cerró como falso positivo (ruta constante `public_path('storage')`, no influida por entrada externa) — ver `SECURITY-BACKLOG.md`.

---

## [x] Estandarización de la paginación del panel *(nueva, añadida y completada 2026-12-21; detalle en `specs/panel.md`, rama `modulo/panel`)*

Componente único `<x-paginador>` ("Mostrando X–Y de Z" + selector 10/25/50 + paginador numérico) sustituye al antiguo paginador numérico centrado (`vendor/pagination/dashboard.blade.php`, ya sin uso) en todas las listas que pueden crecer.

- [x] Componente `resources/views/components/paginador.blade.php` + `App\Support\Paginacion` (lista blanca 10/25/50, 10 por defecto) + `paginador.css`/`paginador.js` globales.
- [x] Aplicado con filtros/orden conservados: Citas, Pacientes (listado, papelera, citas e historias por paciente), Historias (general y por paciente), Blog Artículos, Blog Categorías, Notificaciones, Buscador (una página por sección).
- [x] Facturación migrada al mismo componente en modo cliente (`:cliente="true"`, reutiliza `crearPaginadorCliente`); se eliminaron el partial y el CSS/JS propios que tenía antes.
- [x] Excluidas (documentado en `specs/panel.md`): FAQ, Servicios, Especialidades, Planes y precios (reordenables por arrastre); Ayuda, Perfil privado, Configuración general, Email y notificaciones, Redes sociales, WhatsApp (no son listados).
- [x] **Bug encontrado y corregido durante la verificación en navegador real:** el selector de tamaño perdía su listener tras la primera navegación por AJAX (Citas/Pacientes/Historias/Blog Artículos), porque se enganchaba por elemento al cargar la página en vez de por delegación. Corregido en `paginador.js` (delegación en `document`); verificado en navegador antes y después del fix.
- [x] Tests: `tests/Feature/Panel/PaginacionTest.php` (12 pruebas: página 2 con filtros, cambio de tamaño, tamaño fuera de lista blanca, una sola página sin botones, AJAX). Suite completa: **164/164 tests en verde**. `semgrep --config=auto` sobre los controladores tocados: 0 hallazgos.
- [x] Verificado en navegador real (entorno aislado, SQLite temporal, sin tocar la BD de desarrollo ni la demo): 390px y 1280px, claro y oscuro, sin desborde horizontal (`scrollWidth == clientWidth`), `aria-current="page"` en la página activa, `<nav aria-label="Paginación">`.

---

## [x] Festivos de Colombia bloqueados por defecto *(nueva, añadida y completada 2026-12-22; detalle en `specs/disponibilidad.md`, rama `modulo/disponibilidad`)*

Tabla de reglas en `config/festivos.php` (Ley 51 de 1983 y Ley 2578 de 2026) + `App\Support\Festivos` (cálculo, incluida Pascua sin dependencia del hosting) + tabla `festivos` (comando `festivos:generar`, idempotente, ventana hoy..+1 año, programado a diario y en instalación/demo) + interruptor "Atiendo este día" (apagado por defecto).

- [x] Bloqueo en las 3 vías (`CitaBloqueoService::bloqueoEnRango()`, choke-point único ya usado por vacaciones/eventos): formulario público, selector de huecos y formulario de cita del panel, y modal de edición del calendario.
- [x] Pantalla de gestión dentro de Disponibilidad: lista agrupada por mes, interruptor con guardado AJAX instantáneo y confirmación visual, modal de citas afectadas (reutiliza `<x-modal-citas-afectadas>`) al apagar un festivo habilitado con citas futuras.
- [x] Calendario (Mes/Semana/Día): festivos decorados sobre el número del día y en el badge de la barra del día (no entran en el feed de citas/eventos, decisión documentada en `specs/disponibilidad.md` — evita el riesgo de borrado accidental por choque de id con un evento).
- [x] Banner de "conservados pese a ley obsoleta" + insignia en el ítem "Disponibilidad" del menú lateral.
- [x] Demo: `DemoDataService::cargar()` llama a `festivos:generar`.
- [x] **Bug encontrado y corregido durante la verificación:** `Festivo::$casts['fecha']` era `'date'` simple; el `set` de Eloquent usa siempre el formato global de fecha (no el del cast), así que la tabla guardaba `Y-m-d H:i:s` y la segunda ejecución del comando no encontraba las filas ya creadas (`UniqueConstraintViolationException`, rompía la idempotencia). Corregido a `'date:Y-m-d'`.
- [x] Tests: `tests/Unit/Support/FestivosTest.php` (listas 2026/2027 exactas), `tests/Unit/Services/CitaBloqueoServiceTest.php`, `tests/Feature/Disponibilidad/ReservaServiceTest.php` (+2), `tests/Feature/Festivos/FestivosGenerarCommandTest.php` (idempotencia, interruptor, huérfanos), `tests/Feature/Festivos/FestivoToggleTest.php` (confirmación y reprogramación). Suite completa: **193/193 en verde**.
- [x] Verificado en navegador real (entorno aislado MySQL `cms_app_festivostest` + `.env.testing`, borrados al terminar; sin tocar `cms_app`): 390px y 1280px, claro y oscuro, sin desborde horizontal en Disponibilidad y en las 3 vistas del calendario; interruptor AJAX, modal de confirmación y reprogramación de cita probados de extremo a extremo con datos sintéticos.
- [x] También se corrigió, tras arrancar la demo por el túnel, que la tabla `festivos` solo estaba migrada en la BD de desarrollo: migración aditiva + `festivos:generar` aplicados también en `cms_app_demo`.
- [x] Ajuste visual (mensaje 371): el festivo bloqueado ya no lleva círculo rojo rayado ni etiqueta visible; se ve como una casilla deshabilitada más (mismo `--color-surface-soft` que `.cal-mes-grid__celda--fuera`), en Mes (celda), Semana y Día (franja de horas), con el nombre solo en `title`/`aria-label`. El selector de huecos del panel y el calendario público ya trataban los festivos igual que cualquier día sin huecos, así que no necesitaron cambio. Festivo habilitado sin tocar. Verificado con `getComputedStyle` en la demo real, claro/oscuro, 390/1280px — detalle en `specs/disponibilidad.md`.
- [ ] **Pendiente de autorización del usuario:** no se fusiona `modulo/disponibilidad` en `develop` hasta que confirme (instrucción explícita, mensaje 361).
