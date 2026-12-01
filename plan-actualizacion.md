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

## 3. `composer outdated` (dependencias directas)

| Paquete | Instalada | Última disponible | Tipo de salto |
|---|---|---|---|
| `laravel/framework` | v11.56.1 | v13.30.1 | 2 versiones mayores |
| `intervention/image` | 3.11.8 | 4.3.2 | 1 versión mayor |
| `laravel/tinker` | v2.11.1 | v3.0.2 | 1 versión mayor |
| `phpunit/phpunit` | 11.5.56 | 13.3.2 | 2 versiones mayores (dev) |
| `laravel/pint` | v1.30.4 | v1.30.5 | parche (dev) |
| `barryvdh/laravel-dompdf`, `mews/purifier` | al día con su rango actual | — | sin cambios relevantes |

> Nota: `repo.packagist.org` no fue alcanzable desde esta máquina (sin red saliente en este entorno), por lo que `composer outdated`/`audit` usaron la **caché local de Composer**. Antes de decidir versiones definitivas de destino, repetir estos dos comandos con conexión a internet para confirmar que no haya versiones más nuevas publicadas después de la fecha de esa caché.

---

## 4. `composer audit` — vulnerabilidades activas en lo instalado

`composer audit` confirmó **8 paquetes con CVEs que afectan a la versión instalada actualmente** (no son solo advertencias por versión antigua, son coincidencias exactas de rango afectado):

- **laravel/framework** (v11.56.1): CVE-2026-48019 (inyección CRLF en la regla de validación de email por defecto) y otros avisos sin CVE asignado (confusión de rutas en URLs firmadas temporales).
- **symfony/http-foundation** (v7.4.18, dependencia de Laravel): CVE-2026-121619, CVE-2026-133748, CVE-2026-135802, CVE-2026-135801, CVE-2026-118514, CVE-2026-108082.
- **symfony/http-kernel** (v7.4.18): CVE-2026-133743, CVE-2026-123339 (cabeceras `Forwarded` no confiables pueden alterar URLs generadas).
- **symfony/mailer** (v7.4.17): CVE-2026-133751, CVE-2026-133755 (bypass de TLS obligatorio / inyección de respuestas tras STARTTLS).
- **symfony/mime** (v7.4.18): CVE-2026-45070 (inyección de cabeceras de email).
- **symfony/routing** (v7.4.18): CVE-2026-133746, CVE-2026-133754, CVE-2026-118516 (URLs generadas apuntando a otro host; bypass de control de acceso por ruta).
- **symfony/yaml** (v7.4.17): CVE-2026-123792 (DoS por tiempos de parseo exponenciales).
- **league/commonmark** (2.10.0, transitiva): 2 avisos sin CVE (bypass de saneado de HTML crudo, DoS en tablas GFM).

Todos los paquetes `symfony/*` vienen fijados por el rango de versiones que exige `laravel/framework ^11.31`; **no se pueden actualizar sueltos sin romper el `composer.json`** — la vía de corrección es subir la versión de Laravel, que arrastra consigo las versiones de Symfony ya parcheadas.

No se encontraron paquetes marcados como `abandoned`.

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

## 6. Decisiones que requieren tu aprobación (no ejecutadas)

Nada de lo anterior se ha aplicado. Antes de ejecutar cualquier paso necesito que confirmes:

- Si quieres que ejecute la migración completa (Laravel 11→12→13 + PHP 8.2→8.3) o solo algunos pasos.
- Qué versión de PHP tiene realmente el hosting de producción (el diagnóstico de PATH/Apache en esta máquina local no aplica a producción).
- Si prefieres que lo haga por fases separadas (una PR/commit por paso) dado el riesgo de romper funcionalidades ya probadas.
