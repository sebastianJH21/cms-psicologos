# Security Backlog

- [ ] app/Http/Controllers/Install/WizardController.php:306 — `unlink()` sobre ruta que Semgrep marca como potencialmente influida por entrada externa (path traversal, CWE-22; confianza LOW, impacto MEDIUM) (semgrep, 2026-11-29)

## composer audit (2026-11-29)

- [ ] composer.lock — laravel/framework (afecta >=13.0.0,<13.40.0|<12.71.0) — severidad low — Task Output Injection - Concurrency Process (CVE-2026-128083) (composer audit, 2026-11-29)
- [ ] composer.lock — laravel/framework (afecta >=13.0.0,<13.30.0|<12.69.0) — severidad low — XSS en la página de depuración (CVE-2026-102279) (composer audit, 2026-11-29)
- [ ] composer.lock — laravel/framework (afecta <12.61.1|>=13.0.0,<13.12.0) — severidad medium — Temporary Signed URL Path Confusion (PKSA-m5cs-t1y6-qpcs) (composer audit, 2026-11-29)
- [ ] composer.lock — laravel/framework (afecta <12.60.0|>=13.0.0,<=13.9.0) — severidad high — CRLF injection en la regla de validación de email por defecto (PKSA-3r5d-mb8f-1qw9 / CVE-2026-48019) (composer audit, 2026-11-29)
- [ ] composer.lock — league/commonmark (afecta >=1.3.0,<=2.10.1) — severidad medium — DisallowedRawHtml se puede evadir con un tag no permitido al final del HTML crudo (PKSA-m2dq-1fhr-29b1) (composer audit, 2026-11-29)
- [ ] composer.lock — league/commonmark (afecta >=2.0.0,<=2.10.1) — severidad high — denegación de servicio por tiempo cuadrático en tablas GFM (PKSA-m4t9-vsgq-8khn) (composer audit, 2026-11-29)
- [ ] composer.lock — symfony/http-foundation (afecta >=7.2.0,<7.4.23|>=8.0.0,<8.1.11) — severidad sin clasificar — "private_ranges" en trusted proxies confía en direcciones IPv4-mapped/6to4/Teredo/NAT64 (CVE-2026-121619) (composer audit, 2026-11-29)
- [ ] composer.lock — symfony/http-foundation (afecta <=7.4.23|<=8.1.11, rango amplio) — severidad sin clasificar — NoPrivateNetworkHttpClient con subredes propias deja pasar direcciones IPv4-mapped (CVE-2026-133748) (composer audit, 2026-11-29)
- [ ] composer.lock — symfony/http-foundation (afecta <=7.4.23|<=8.1.11, rango amplio) — severidad sin clasificar — URLs generadas pueden apuntar a un host elegido por el cliente (CVE-2026-135802) (composer audit, 2026-11-29)
- [ ] composer.lock — symfony/http-foundation (afecta >=5.4.50,<5.4.56|>=6.4.29,<6.4.50|>=7.3.7,<8.1.11) — severidad sin clasificar — reglas de path delante de PHP se pueden evadir añadiendo el path al nombre del script (CVE-2026-135801) (composer audit, 2026-11-29)
- [ ] composer.lock — symfony/http-foundation (afecta <=7.4.23|<=8.1.11, rango amplio) — severidad sin clasificar — peticiones HEAD evaden la opción `methods` de `security.access_control` (fix incompleto de CVE-2026-45075) (CVE-2026-118514) (composer audit, 2026-11-29)
- [ ] composer.lock — symfony/http-foundation (afecta >=5.4.1,<5.4.54|>=6.0.1,<6.4.46|>=7.0.0,<7.4.19|>=8.0.0,<8.1.7) — severidad high — ReDoS en `HeaderUtils::split()` alcanzable vía cabecera `Cache-Control` (CVE-2026-108082) (composer audit, 2026-11-29)
- [ ] composer.lock — symfony/http-kernel (afecta <=7.4.24|<=8.1.12, rango amplio) — severidad sin clasificar — fragmentos inline permiten que cabeceras `Forwarded` no fiables cambien las URLs de `asset()`/`absolute_url()` (fix incompleto de CVE-2026-123339) (CVE-2026-133743) (composer audit, 2026-11-29)
- [ ] composer.lock — symfony/http-kernel (afecta >=2.8.44|>=3.4.14|...|<=8.1.11, rango amplio) — severidad sin clasificar — fragmentos inline permiten que cabeceras `Forwarded` no fiables fijen host/scheme/port de la petición principal (CVE-2026-123339) (composer audit, 2026-11-29)
- [ ] composer.lock — symfony/mailer (afecta >=7.3.0,<7.4.24|>=8.0.0,<8.1.12) — severidad sin clasificar — `require_tls` se puede evadir con un man-in-the-middle (CVE-2026-133751) (composer audit, 2026-11-29)
- [ ] composer.lock — symfony/mailer (afecta >=7.3.0,<7.4.24|>=8.0.0,<8.1.12) — severidad sin clasificar — el mailer confía en respuestas inyectadas justo después de STARTTLS por un man-in-the-middle (CVE-2026-133755) (composer audit, 2026-11-29)
- [ ] composer.lock — symfony/mime (afecta <=7.4.22|<=8.1.10, rango amplio) — severidad medium — inyección de cabeceras de email vía caracteres no-token en nombres de parámetros MIME (CVE-2026-45070) (composer audit, 2026-11-29)
- [ ] composer.lock — symfony/routing (afecta <=7.4.24|<=8.1.12, rango amplio) — severidad sin clasificar — UrlGenerator sigue pudiendo generar URLs hacia otro host (fix incompleto de CVE-2026-45065) (CVE-2026-133746) (composer audit, 2026-11-29)
- [ ] composer.lock — symfony/routing (afecta <=7.4.24|<=8.1.12, rango amplio) — severidad sin clasificar — placeholders de host permiten enviar URLs generadas a otro host (CVE-2026-133754) (composer audit, 2026-11-29)
- [ ] composer.lock — symfony/routing (afecta >=4.1.0|...|<=8.1.11, rango amplio) — severidad sin clasificar — placeholders de host pueden igualar el inicio del path en los matchers compilados, evadiendo control de acceso basado en path (CVE-2026-118516) (composer audit, 2026-11-29)
- [ ] composer.lock — symfony/yaml (afecta <=7.4.23|<=8.1.11, rango amplio) — severidad sin clasificar — tiempos de parseo exponenciales/cuadráticos en el parser YAML permiten que un solo documento bloquee un proceso (DoS) (CVE-2026-123792) (composer audit, 2026-11-29)

## npm audit (2026-11-29)

No aplica: no existe `package.json` ni proyecto Node en el repo (el stack JS/CSS de la parte pública es nativo, sin dependencias de npm).
