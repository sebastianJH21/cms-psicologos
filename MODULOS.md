# Módulos — AgenderCMS

Mapa de ramas permanentes por módulo funcional (sección 8 del flujo de trabajo). `develop` es la rama de integración; `main` es producción. Las reparaciones que no pertenecen a ningún módulo (ficheros raíz, seeders de un solo uso, `composer.json`, etc.) van directas a `develop`.

| Rama | Alcance (directorios/controladores principales) |
|---|---|
| `modulo/panel` | Layout y navegación del panel (`dashboard/layout.blade.php`, sidebar, header, buscador, ayuda, notificaciones, perfil privado) — todo lo transversal al dashboard que no es de otro módulo |
| `modulo/citas` | Citas (`CitaController`, `CitaService`, reservas públicas) |
| `modulo/disponibilidad` | Disponibilidad y festivos (`DisponibilidadController`, `FestivoController`, `FestivoService`, `App\Support\Festivos`, `CitaBloqueoService`) — separada de `modulo/citas` a petición del usuario (2026-12-22) |
| `modulo/calendario` | Calendario del panel (`CalendarioController`, `EventoController`, vistas Mes/Semana/Día) |
| `modulo/facturacion` | Facturación (`app/Http/Controllers/Dashboard/Facturacion/*`, `FacturacionService`, gráficos) |
| `modulo/configuracion` | Pantallas de Configuración (general, email, WhatsApp, perfil, planes, servicios, terapias, redes sociales, protección de datos) |
| `modulo/temas` | Temas visuales y apariencia (`ThemeManager`, `TemaController`, `themes/`) |
| `modulo/whatsapp` | Plantillas y envío de WhatsApp (`WhatsappService`, `WhatsappController`) |
| `modulo/telefono-prefijo` | Normalización de teléfono y prefijos de país (`PhoneHelper`, `PaisesTelefono`) |
| `modulo/demo` | Instalación de demostración (`demo:cargar`/`demo:borrar`, `App\Services\Demo\*`, franja/noindex de `APP_DEMO`) |

Pacientes, historias clínicas, blog, FAQ, protección de datos (fuera de Configuración) y la parte pública no tienen rama propia todavía: la primera tarea que las toque crea `modulo/<dominio>` desde `develop` siguiendo este mismo patrón y se añade a esta tabla.
