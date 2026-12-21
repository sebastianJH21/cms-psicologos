# Security Backlog

- [x] app/Http/Controllers/Install/WizardController.php:306 — `unlink()` sobre ruta que Semgrep marca como potencialmente influida por entrada externa (path traversal, CWE-22; confianza LOW, impacto MEDIUM) (semgrep, 2026-11-29) (descartado: 2026-11-30 — falso positivo. La ruta es `public_path('storage')`, una constante fija del framework, no un valor de `$request` ni de ningún input externo; se usa solo para recrear el symlink de `storage:link` cuando ya existe roto o copiado de otro entorno. No hay forma de que un usuario influya en ese path.)
- [x] public/vendor/calendarjs/calendar.min.js:972,976 — ReDoS: RegExp construido con variable (semgrep, 2026-12-17) (resuelto: 2026-12-18 — archivo eliminado; vista Semana ya no usa calendarjs/lemonade, ver CLAUDE.md FASE 5)
- [x] public/vendor/calendarjs/calendar.min.js:1003 — ReDoS: RegExp construido con variable (semgrep, 2026-12-17) (resuelto: 2026-12-18 — archivo eliminado; ver nota anterior)
- [x] public/vendor/calendarjs/calendar.min.js:3608 — sanitización incompleta: `.replace('%', '')` solo reemplaza la primera ocurrencia (semgrep, 2026-12-17) (resuelto: 2026-12-18 — archivo eliminado; ver nota anterior)

## composer audit (2026-11-29, resultado real tras Paso 3)

**Nota:** sustituye la comparación manual anterior (hecha sin internet). Con la conexión restablecida, `composer audit` se ejecutó de verdad contra `packagist.org` tras completar el Paso 3 (Laravel 13.44.1, symfony ^8.2.0).

Resultado final: **0 avisos de seguridad** (`composer audit` → "No security vulnerability advisories found").

- [x] composer.lock — laravel/framework, league/commonmark, symfony/http-foundation, symfony/http-kernel, symfony/mailer, symfony/mime, symfony/routing (20 avisos de la rama Laravel 12.x / symfony 7.x) (composer audit, 2026-11-29) (resuelto: 2026-11-29 — actualizado a laravel/framework v13.44.1 y symfony ^8.2.0 en el Paso 3; confirmado por `composer audit` real)
- [x] composer.lock — symfony/yaml (afecta <=7.4.23|<=8.1.11) — severidad sin clasificar — tiempos de parseo exponenciales/cuadráticos en el parser YAML permiten que un solo documento bloquee un proceso (DoS) (PKSA-nktx-f1n1-b4yd / CVE-2026-123792) (composer audit real, 2026-11-29) (resuelto: 2026-11-29 — symfony/yaml solo lo requiere laravel/sail como dependencia de desarrollo con rango `^6.0|^7.0|^8.0`; actualizado a v8.2.0 con `composer update symfony/yaml --with-all-dependencies`, versión compatible dentro del mismo rango, sin tocar contratos públicos; confirmado por `composer audit` real)

## Pendiente de autorización / entorno (2026-11-29)

- [x] La suite de tests falla con el PHP 8.5 de XAMPP antes de ejecutar ningún test (`Call to undefined function Illuminate\Support\mb_split()` en `Str::studly()`, falta el soporte `mbregex` de esa instalación de `mbstring`) (resuelto: 2026-12-21 — el usuario confirmó PHP 8.4 como objetivo de producción. No es una incompatibilidad de `composer.json` ni de Laravel: el PHP 8.5 concreto de `C:\xampp\php\` en esta máquina tiene `mbstring` compilado sin `mbregex`, y ese binario no está en el `PATH` usado para desarrollar — el `php` del `PATH` es el 8.4.26 de Laragon, el que corre la suite siempre en verde. Se añadió `ext-mbstring` a `composer.json` (falla rápido y explícito si falta en cualquier entorno) y `config.platform.php: 8.4.26` (la resolución de dependencias de Composer queda alineada con el objetivo de producción). Documentado en `CLAUDE.md` qué PHP usar para correr la suite en este equipo.)

## composer audit (2026-12-21, tras alinear PHP/Composer)

- [ ] `masterminds/html5` (dependencia transitiva de `dompdf/dompdf`, usado para los PDF de protección de datos) — 2 avisos medium sin CVE (PKSA-cnsr-z4mf-dxg5, PKSA-hwqc-tm2g-7g35, GHSA-pj59-fvjc-74pp y GHSA-6c7p-58mg-f5jv), afectan a todas las versiones publicadas `<=2.11.0` — no existe ninguna versión más reciente ni parcheada en Packagist (confirmado con `composer show masterminds/html5`: `2.11.0` es la única y la más reciente). No se puede corregir actualizando. Triaje: `dompdf` solo lo usa la generación de PDF de protección de datos (`PdfPlantillaRenderer`), una función interna del panel (requiere sesión de la psicóloga), no expuesta a HTML arbitrario de visitantes anónimos — riesgo acotado mientras no haya parche. Se corrigieron en la misma pasada (2026-12-21, `composer update`, sin cambios de contrato): las 45 vulnerabilidades que sí tenían parche compatible dentro de los rangos ya fijados en `composer.json` (symfony/* → v8.2.2, laravel/framework → v13.48.0, guzzlehttp/guzzle → 8.8.1, nesbot/carbon → 3.16.0, league/commonmark → 2.10.15, laravel/pint → v1.33.0); `composer audit` pasó de 45 avisos (11 paquetes) a estos 2.

## npm audit (2026-11-29)

No aplica: no existe `package.json` ni proyecto Node en el repo (el stack JS/CSS de la parte pública es nativo, sin dependencias de npm).
