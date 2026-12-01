# Diagnóstico y plan de actualización de versiones

Fecha del diagnóstico: 2026-11-29
Alcance: solo diagnóstico, ningún archivo del proyecto fue modificado.

---

## 1. Versiones actuales detectadas

| Componente | Versión instalada | Fuente |
|---|---|---|
| PHP (CLI usado por `composer`/`artisan` en esta máquina) | 8.4.26 (Laragon, primero en el PATH) | `php -v` |
| PHP (módulo cargado por Apache de XAMPP) | 8.5.11 | `php8apache2_4.dll` en `C:/xampp/php/`, confirmado con `C:\xampp\php\php.exe -v` |
| Laravel Framework | v11.56.1 | `php artisan --version` / `composer.lock` |
| Composer | 2.10.3 | `composer --version` |
| Suelo exigido en `composer.json` | `"php": "^8.2"`, `"laravel/framework": "^11.31"` | `composer.json` |

**Nota de entorno (no es un hallazgo de seguridad, pero conviene saberlo):** en esta máquina el `php` del PATH (Laragon 8.4.26) no es el mismo binario que usa Apache para servir la web (XAMPP 8.5.11). `composer`/`artisan` corren bajo 8.4.26 pero las peticiones HTTP reales las procesa 8.5.11. No afecta a este diagnóstico porque ambas versiones siguen activas, pero si se fija una versión mínima de PHP para producción, conviene verificar contra el PHP que realmente sirve las peticiones (XAMPP), no solo el del PATH.

---

## 2. Fin de soporte (EOL) de lo instalado

### PHP

| Versión | Fin de soporte activo (bugs) | Fin de parches de seguridad | Estado a 2026-11-29 |
|---|---|---|---|
| 8.1 | 2023-11-25 | **2025-12-31** | **Sin soporte desde hace ~11 meses** |
| 8.2 (suelo mínimo del proyecto) | 2024-12-08 | **2026-12-31** | Activo, pero **se queda sin parches en ~1 mes** |
| 8.3 | 2025-11-23 | 2027-12-31 | Solo parches de seguridad |
| 8.4 (CLI local) | 2026-11-21 | 2028-12-31 | Acaba de entrar en fase "solo seguridad" |
| 8.5 (Apache/XAMPP local) | activo | 2029-12-31 | Soporte completo |

El proyecto permite instalarse con PHP 8.2 (`^8.2`), que deja de recibir parches de seguridad el **31/12/2026**. Si el hosting de producción usa 8.2, hay que moverlo.

### Laravel

| Versión | Fin de correcciones de bugs | Fin de parches de seguridad | Estado a 2026-11-29 |
|---|---|---|---|
| 11 (instalada: v11.56.1) | 2025-09-03 | **2026-03-12** | **Sin soporte desde hace ~8,5 meses** |
| 12 | 2026-08-13 | 2027-02-24 | Solo parches de seguridad |
| 13 (requiere PHP ≥ 8.3) | ~Q3 2027 | 2028-03-17 | Versión estable actual, con soporte completo |

**Hallazgo principal: la aplicación corre sobre Laravel 11, una versión que dejó de recibir parches de seguridad el 12/03/2026 (hace más de 8 meses).**

---

## 3. `composer outdated` (dependencias directas) — confirmado con internet (2026-11-29, segunda pasada)

| Paquete | Instalada | Última disponible | Tipo de salto |
|---|---|---|---|
| `laravel/framework` | v11.56.1 | **v13.44.1** | 2 versiones mayores |
| `intervention/image` | 3.11.8 | 4.4.2 | 1 versión mayor (fuera de alcance, ver Alcance abajo) |
| `laravel/tinker` | 2.11.1 | 3.2.0 | 1 versión mayor |
| `laravel/pail` | 1.2.7 | 1.3.0 | menor (dev) |
| `laravel/pint` | 1.30.4 | 1.32.3 | parche (dev, fuera de alcance) |
| `laravel/sail` | 1.67.0 | 1.71.0 | menor (dev) |
| `nunomaduro/collision` | 8.9.5 | 8.9.6 | parche (dev) |
| `phpunit/phpunit` | 11.5.56 | 13.4.8 | 2 versiones mayores (dev, fuera de alcance) |
| `barryvdh/laravel-dompdf`, `mews/purifier` | al día con su rango actual | — | sin cambios relevantes |

**Destino confirmado: `laravel/framework` v13.44.1 (última 13.x publicada), no v13.30.1.** Verificado con `composer show -a laravel/framework` contra `repo.packagist.org` con conexión a internet real (antes solo se tenía la caché local).

---

## 4. `composer audit` — vulnerabilidades activas en lo instalado — confirmado con internet (2026-11-29)

`composer audit` confirmó **22 avisos de seguridad en 8 paquetes** afectando a la versión instalada actualmente (coincidencias exactas de rango afectado, no solo advertencias por versión antigua):

| Paquete | Avisos |
|---|---|
| `laravel/framework` (v11.56.1) | 5 |
| `symfony/http-foundation` (v7.4.18) | 6 |
| `symfony/http-kernel` (v7.4.18) | 2 |
| `symfony/mailer` (v7.4.17) | 2 |
| `symfony/mime` (v7.4.18) | 1 |
| `symfony/routing` (v7.4.18) | 3 |
| `symfony/yaml` (v7.4.17) | 1 |
| `league/commonmark` (2.10.0, transitiva) | 2 |

Incluye CVE-2026-128083 (Task Output Injection en Concurrency), CVE-2026-102279 (XSS en la página de debug), CVE-2026-133746/133748/133751/133754/133755/133743/123339/118514/118516/108082/121619/135801/135802/45070/123792 (symfony/*) y avisos sin CVE (confusión de rutas en URLs firmadas temporales de Laravel, CRLF en la regla de email). Todos los `symfony/*` vienen fijados por el rango que exige `laravel/framework ^11.31`.

No se encontraron paquetes marcados como `abandoned`.

**Tras el Paso 1 (Laravel 12.74.0):** `composer audit` baja a **1 aviso en 1 paquete** (ver registro de ejecución, sección 7). El resto se resuelve subiendo a Laravel 13.

---

## 5. Ruta de actualización propuesta

Dado que hay dos saltos mayores de Laravel (11 → 12 → 13) y un cambio de suelo de PHP, la ruta más segura es **incremental, una versión mayor a la vez**, con pruebas entre cada paso (regla de "no romper funcionalidades anteriores" del proyecto):

1. **Preparación**
   - Confirmar con conexión a internet real el resultado de `composer outdated` / `composer audit` (la caché local pudo quedar desactualizada).
   - Crear rama dedicada y backup de base de datos antes de tocar nada (no son cambios reversibles con facilidad una vez en producción).
   - Revisar `vendor/bin/phpunit` / suite de tests actual como red de seguridad antes de empezar.

2. **Paso 1 — Laravel 11 → 12**
   - Subir `"laravel/framework": "^12.0"` y revisar el [upgrade guide oficial 11→12](https://laravel.com/docs/12.x/upgrade).
   - Ejecutar `composer update laravel/framework barryvdh/laravel-dompdf intervention/image laravel/tinker mews/purifier --with-all-dependencies`.
   - Correr toda la suite de tests (`vendor/bin/phpunit`) y probar manualmente login, reservas, disponibilidad y generación de PDF (zonas más sensibles del proyecto).

3. **Paso 2 — PHP: subir el suelo de `composer.json` de `^8.2` a `^8.3`** (Laravel 13 lo exigirá en el paso 4; hacerlo ya evita quedarse en PHP 8.2 cuando pierda soporte el 31/12/2026). Verificar que el hosting de producción ya tenga PHP 8.3+ disponible antes de este cambio — es un cambio de contrato de entorno, no solo de código.

4. **Paso 3 — Laravel 12 → 13**
   - Revisar el [upgrade guide oficial 12→13](https://laravel.com/docs/13.x/upgrade).
   - Repetir `composer update` + suite de tests + pruebas manuales.
   - Esto arrastra `symfony/*` a versiones ≥7.4.23/24, cerrando los 8 CVEs listados arriba.

5. **Paso 4 — dependencias de desarrollo**
   - `laravel/pint` a la última (cambio de parche, sin riesgo).
   - `phpunit/phpunit` 11 → 13 solo si Laravel 13 lo requiere o si se quiere mantener la suite de tests al día; revisar breaking changes de PHPUnit antes (puede requerir ajustes en assertions/sintaxis de tests).

6. **Paso 5 — intervention/image 3 → 4** (salto mayor, usado para procesar imágenes subidas en el panel). Revisar su changelog de breaking changes y probar manualmente subida/recorte de imágenes (logo, foto de la psicóloga, imágenes del blog) antes de dar el cambio por cerrado.

7. **Cierre**: volver a correr `composer audit` para confirmar 0 advisories, y actualizar `project-map.md`/`plan-implementacion.md` si este trabajo se ejecuta como tarea formal.

---

## 6. Decisiones del usuario (2026-11-29) — resueltas

- Migración autorizada en 3 pasos (Laravel 11→12, suelo PHP ^8.2→^8.3, Laravel 12→13), un commit local por paso, **sin push** de este trabajo.
- `pint`, `phpunit` e `intervention/image` quedan fuera de alcance de esta migración.
- El PHP de producción lo confirma el usuario; no se hace ningún cambio que dependa de él hasta entonces.
- Decisiones técnicas: a criterio del agente, sin preguntar salvo reglas de negocio o algo que caiga en Autorización.

---

## 7. Registro de ejecución

**Preparación (2026-11-29):**
- Internet confirmado (`composer show -a laravel/framework` contra `repo.packagist.org`); secciones 3 y 4 actualizadas con datos reales.
- Respaldo de `cms_app` (mysqldump, Laragon MySQL 8.4.3 — el `mysqldump.exe` de XAMPP no soporta el plugin `caching_sha2_password` del servidor real) en `C:\xampp\htdocs\backups-cms-app\cms_app-pre-laravel-upgrade-20261129-120445.sql` (fuera del repo, nunca se commitea — contiene datos de pacientes).
- Rama `upgrade/laravel-13` creada desde `fixes` (después de subir a `origin/fixes`, a petición del usuario, el trabajo pendiente de recuperación de contraseña/login — commit `db3cf84`, no relacionado con esta migración).
- **Línea base de tests:**
  - PHP 8.4.26 (Laragon, CLI por defecto): **79/79 passed**.
  - PHP 8.5.11 (`C:\xampp\php\php.exe`): **falla antes de ejecutar ningún test** — `Call to undefined function Illuminate\Support\mb_split()` en `Str::studly()` (usado por `Manager::createDriver()` para resolver *cualquier* driver de caché/sesión/cola, incluido `"file"`). Es un problema de esa instalación de PHP 8.5 (falta el soporte `mbregex` de `mbstring`, no una incompatibilidad de versión de Laravel) y **ya existía antes de tocar nada**. No se ha intentado arreglar: está fuera del alcance de esta tarea (no es el `composer.json`) y no se sabe si producción usa ese mismo PHP 8.5.

**Paso 1 — Laravel 11.56.1 → 12.74.0 (commit `d4cad77`, rama `upgrade/laravel-13`):**
- `composer.json`: `laravel/framework` a `^12.0`; `composer update laravel/framework --with-all-dependencies` (acotado, sin tocar pint/phpunit/intervention-image).
- Guía oficial 11→12 revisada por completo. De los cambios documentados, solo uno aplicaba a este código:
  - **`image` ya no permite SVG por defecto** → `LogoController::update()` sigue aceptando logo en SVG explícitamente con `image:allow_svg` (antes funcionaba, se habría roto sin este ajuste).
  - El resto no aplica: el disco `local` ya usa `storage_path('app/private')` explícitamente (coincide con el nuevo default), sin usos de `HasUuids`, `DatabaseTokenRepository`, `mergeIfMissing`, `Schema::getTables/getTableListing` ni `Concurrency::run` en la app, y no hay nombres de ruta duplicados (el aparente `historias.index` repetido es en realidad `historias.index` y `pacientes.historias.index`, distintos).
- Tests: **79/79 passed con PHP 8.4**. Con PHP 8.5 sigue el mismo fallo de línea base (sin relación con Laravel 12; `Str::studly()` usa `mb_split()` igual en esta versión).
- `composer audit`: de 22 avisos/8 paquetes a **1 aviso/1 paquete** (CVE-2026-128083, Concurrency, corregido en Laravel ≥13.40/≥12.71 — se resuelve en el Paso 3).

**Paso 2 — Suelo de PHP `^8.2` → `^8.3` (commit `322ab34`, rama `upgrade/laravel-13`):**
- Producción aún no decidida (Hostinger o Latinoamérica Hosting); por decisión del usuario no se espera ese dato. `composer.json`: `"php": "^8.2"` → `"^8.3"` (exigido por Laravel 13). PHP 8.4 queda como versión objetivo; **no se fuerza PHP 8.5** (decisión del usuario).
- `composer update --lock` para sincronizar el hash de `composer.lock` con el nuevo suelo (sin cambiar paquetes instalados).
- Tests: **83/83 passed con PHP 8.4.26** (CLI resuelto en PATH, confirmado con `php -v` antes de correr la suite).

**Paso 3 — Laravel 12.74.0 → 13.44.1 (commit `3bdddd9`, rama `upgrade/laravel-13`):**
- Conexión a internet confirmada de nuevo (el fallo de DNS de la sesión anterior era un hijack del router local sobre `repo.packagist.org`/`packagist.org`; el usuario cambió el DNS de su conexión a 1.1.1.1/8.8.8.8 y quedó resuelto, sin tocar el `hosts` de la máquina).
- `composer.json`: `laravel/framework` a `^13.0`. `composer update laravel/framework --with-all-dependencies` chocó porque `laravel/tinker` (fijado en `^2.9`) no soporta `illuminate/contracts ^13`; `laravel/tinker` no está en la lista de paquetes fuera de alcance (solo pint/phpunit/intervention-image lo están), así que se subió también a `^3.0` (única rama de tinker compatible con Laravel 13) y se repitió `composer update laravel/framework laravel/tinker --with-all-dependencies`.
- Resultado: `laravel/framework` v13.44.1, `laravel/tinker` v3.2.0, `symfony/*` a `^8.2.0`.
- Guía oficial 12→13 revisada por completo (35 ítems). Ninguno aplica a este código:
  - El rename `VerifyCsrfToken` → `PreventRequestForgery` es transparente (la app no referencia el nombre de la clase en ningún sitio; confirmado por grep).
  - Los cambios de `config/session.php`/`config/cache.php` (serialización, prefijos) solo afectan si se sincroniza el stub del esqueleto nuevo; este proyecto nunca sincronizó esos archivos, siguen con su configuración propia de antes.
  - El resto (scopes anidados, `upsert` con `uniqueBy` vacío, eventos de cola, contratos de cache/queue personalizados, etc.) no se usa en este código.
- Tests: **83/83 passed con PHP 8.4.26**.
- `composer audit` real (con internet, ya no comparación manual): bajó de 1 aviso (symfony/yaml, CVE-2026-123792) a **0 avisos**. `symfony/yaml` solo lo requería `laravel/sail` (dev) con rango `^6.0|^7.0|^8.0`; se actualizó a v8.2.0 con `composer update symfony/yaml --with-all-dependencies` (versión compatible dentro del mismo rango, sin tocar nada fuera de esa dependencia). `SECURITY-BACKLOG.md` actualizado con el resultado real, sustituyendo la comparación manual anterior.
- No se toca el problema de `mb_split()`/PHP 8.5 de XAMPP (decisión explícita del usuario, pendiente de confirmar el PHP real de producción).

**Migración de Laravel completa (11.56.1 → 13.44.1). Detenido tras el Paso 3 a la espera de que el usuario pruebe manualmente antes de cualquier paso adicional (pint/phpunit/intervention-image quedan fuera de esta tarea).**

**Paso 4 — Validación manual y cierre (2026-11-30):**
- El usuario validó el Paso 2 y el Paso 3: login, reservas, disponibilidad y generación de PDF probados exponiendo el local con túneles (Cloudflare/ngrok) para accederlo desde fuera de la máquina.
- Triage del único ítem de `SECURITY-BACKLOG.md` (`WizardController.php:306`, `unlink()`): revisado el código — la ruta es `public_path('storage')`, constante del framework, no proviene de `$request` ni de ningún input externo; se usa solo para recrear el symlink de `storage:link` cuando ya existe roto o copiado de otro entorno. **Falso positivo**, descartado en el backlog con el motivo.
- `project-map.md` actualizado: la sección de la migración queda `[x]` completa, con los commits de cada paso y las versiones finales.
- Sin cambios de código de la aplicación en este paso. Sin merge, sin push, sin despliegue — la rama `upgrade/laravel-13` sigue local, a la espera de que el usuario decida cuándo integrarla.

**Versiones finales: Laravel 13.44.1 · PHP suelo `^8.3` (objetivo 8.4, sin forzar 8.5) · `laravel/tinker` ^3.0 · symfony/* ^8.2.0 · `composer audit` 0 avisos.**
