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
