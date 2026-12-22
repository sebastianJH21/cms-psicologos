# Instalación de demostración

Guía rápida para cargar o borrar los datos ficticios de demostración (para presentaciones y venta). **Nunca la uses en una instalación con datos reales de pacientes.**

## Qué hace

- Crea (o actualiza) la cuenta de la psicóloga ("Sebastian Jimenez"), el perfil público, el tema visual, servicios, especialidades, planes y precios, FAQ, blog, pacientes, citas (pasadas y futuras, en todos los estados), historias clínicas, disponibilidad, vacaciones, eventos de calendario e ingresos/gastos de los últimos 12 meses — todo ficticio, con correos `@example.com` y teléfonos con un patrón claramente inventado.
- Marca el sitio público con `noindex` y una franja visible "Sitio de demostración".
- Es idempotente: volver a ejecutarlo sin `--reset` no duplica nada.

## Requisitos

1. La aplicación ya tiene su `.env` configurado y la base de datos migrada (`php artisan migrate --force`).
2. En ese `.env`, pon:
   ```
   APP_DEMO=true
   ```
   Con cualquier otro valor, los comandos de abajo se niegan a ejecutarse (protección para no cargar datos de demostración en una instalación real por error).

## Cargar la demo

### En local

```bash
php artisan demo:cargar
```

Pedirá la contraseña de acceso de la psicóloga de forma interactiva (no se guarda en ningún archivo del proyecto). Para no escribirla a mano cada vez, puedes definirla antes de ejecutar el comando:

```bash
DEMO_PASSWORD="UnaClaveSegura123" php artisan demo:cargar
```

o pasarla como opción: `php artisan demo:cargar --password="UnaClaveSegura123"`.

### Antes de una presentación: regenerar fechas

Las citas, pagos e historias usan fechas relativas al día de la ejecución. Para que el calendario y las gráficas se vean "al día" antes de una demo en vivo:

```bash
php artisan demo:cargar --reset
```

Esto borra el contenido de demostración anterior y lo vuelve a crear con fechas frescas.

### En Hostinger (por SSH)

1. Conéctate por SSH a tu plan de hosting.
2. Entra a la carpeta del proyecto y asegúrate de que `.env` tiene `APP_DEMO=true` y la base de datos ya migrada.
3. Ejecuta:
   ```bash
   php artisan demo:cargar --password="UnaClaveSegura123"
   ```
   (usa la ruta completa a tu PHP si Hostinger lo requiere, por ejemplo `/usr/bin/php8.3 artisan demo:cargar ...`).

## Borrar la demo

```bash
php artisan demo:borrar
```

Pide confirmación antes de borrar. Para scripts automatizados (sin confirmación interactiva):

```bash
php artisan demo:borrar --force
```

Esto borra únicamente el contenido ficticio (pacientes, citas, historias, blog, servicios, facturación, etc.). No borra la cuenta de acceso ni la configuración general del sitio, para no dejarte fuera del panel.

## Ocultar la franja visible sin quitar el `noindex`

Si necesitas una captura de pantalla limpia para una presentación, pero sigues queriendo que el sitio no se indexe en buscadores:

```
APP_DEMO_OCULTAR_FRANJA=true
```

## Entorno local de demo con su propia base de datos (desarrollo en esta máquina)

Para revisar la demo por el túnel (ngrok) sin mezclar tus datos de desarrollo: crea una base de datos separada (p. ej. `cms_app_demo`) y un archivo `.env.demo` (nunca versionado, está en `.gitignore`) igual que tu `.env` pero con `DB_DATABASE` distinto, `APP_DEMO=true`, su propia `DEMO_PASSWORD` y `LARAVEL_STORAGE_PATH` apuntando a una carpeta propia (p. ej. `storage-demo/`) para que las imágenes de la demo tampoco se mezclen con las tuyas.

**Importante:** para arrancar el servidor con ese archivo, usa **PowerShell**, no Git Bash — `source .env.demo` en Git Bash reescribe valores como `SESSION_PATH=/` a una ruta de Windows (`C:/Program Files/Git/`) antes de pasarlos a `php.exe`, lo que rompe la sesión con un error 500 (visto y corregido en esta misma tarea).

**Para arrancar la demo** (PowerShell, en la carpeta del proyecto):
```powershell
Get-Content .env.demo | % { if ($_ -match '^[^#=]+=') { $n,$v = $_ -split '=',2; [Environment]::SetEnvironmentVariable($n, $v.Trim('"'), "Process") } }
php -S 127.0.0.1:8000 vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php
```

**No uses `php artisan serve` para esto en esta máquina.** `artisan serve` lanza el servidor real como un proceso hijo cuyo entorno construye Laravel leyendo el superglobal `$_ENV` (`ServeCommand::start()`); el `php.ini` de Laragon tiene `variables_order=GPCS` (sin la `E`), así que `$_ENV` nunca se rellena con las variables puestas con `SetEnvironmentVariable` y el hijo termina sirviendo siempre `.env` (la base de datos real), aunque `php artisan tinker`/`migrate` en esa misma sesión sí vean la demo correctamente (usan `getenv()`, no `$_ENV`). Arrancando el servidor embebido de PHP directamente (como arriba, sin pasar por `artisan serve`) el proceso recibe el entorno real del sistema operativo y sirve la base de datos correcta. Comprobado tras fusionar `modulo/panel`/`modulo/demo` en `develop` (2026-12-22): con `artisan serve` la demo seguía mostrando los 4 pacientes reales de `cms_app`; con el servidor embebido directo, los 20 de `cms_app_demo`.

**Para volver a tu desarrollo**: cierra esa ventana/proceso y, en una terminal nueva (sin las variables anteriores exportadas), ejecuta:
```
php artisan serve --port=8000
```

El sitio público de la demo siempre muestra la franja "Sitio de demostración", así que con solo abrir el navegador sabes en qué entorno estás.
