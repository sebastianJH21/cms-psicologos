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

- [ ] La suite de tests falla con el PHP 8.5 de XAMPP antes de ejecutar ningún test (`Call to undefined function Illuminate\Support\mb_split()` en `Str::studly()`, falta el soporte `mbregex` de esa instalación de `mbstring`). No se ha corregido: no es un problema de `composer.json` ni de la versión de Laravel, y no se sabe si producción usa ese mismo PHP 8.5. El PHP de producción está pendiente de confirmar por el usuario (necesario también para el Paso 2 del plan de actualización).

## npm audit (2026-11-29)

No aplica: no existe `package.json` ni proyecto Node en el repo (el stack JS/CSS de la parte pública es nativo, sin dependencias de npm).
