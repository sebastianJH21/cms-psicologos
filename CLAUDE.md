# Proyecto: AgenderCMS

## Rol del agente:
Desarrollador web con 12 años de experiencia.

---

## Objetivo general:

Crear una aplicación web (CMS) para psicologas, donde puedan:

- Tener una web administrable.
- Elegir entre varios temas visuales.
- Tener blog.
- Gestionar reservas de citas.
- Tener un panel de administración.
- Gestionar pacientes.
- Gestionar historias clinicas.
- Gestionar disponibilidad y calendario.
- Administrar toda la información publica de la web.

El objetivo es cubrir el flujo de trabajo completo de una psicologa independiente.

Todo se podrá administrar desde un panel privado.

---

## Consideraciones generales:

Estas reglas aplican SIEMPRE a todas las fases y funcionalidades:

- Protección de rutas.
- Validación de solapamientos.
- Priorizar secillez, que todo sea intuitivo y facil de entender.
- Priozar buenas practicas y seguridad.
- Mostrar mensajes de confirmación.
- Si no existen datos en una seccion, mostrar un "empty state" agradable.
- Usar Font Awesome (tenemos la fuente en concreto para usar en la carpeta "tema-visual-base/assets/fonts") 
- Todas las acciones del dashboard requieren autenticación.
- Todas las urls del panel deben comenzar por: /panel-psicologa
- Todas las funcionalidades deben ser totalmente funcionales.
- No romper funcionalidades anteriores.
- Mantener la consistencia visual en todo el dashboard.
- Mantener coherencia responsive.
- Priorizar UX.
- Priorizar reutilizacion de componentes.

---

## Arquitectura general:

### Parte publica:

La parte pública incluirá:

- Homepage
- Sobre mí
- Servicios
- Especialidades
- Blog
- Preguntas frecuentes
- Sistema de reserva de citas
- Contacto

### Dashboard privado:

El dashboard permitirá:

- Gestionar citas.
- Gestionar pacientes.
- Gestionar historias.
- Gestionar blog.
- Gestionar preguntas frecuentes.
- Gestionar servicios.
- Gestionar especialidades.
- Gestionar temas visuales.
- Gestionar imagenes.
- Gestionar configuraciones de la web.
- Gestionar disponibilidad.
- Gestionar frases publicas.
- Gestionar notificaciones por email.
- Gestionar redes sociales.
- Gestionar el perfil privado.


---

## Funcionalidades de la aplicación:

### FASE 1:
- Asistente de instalación donde se rellenan en un inicio los datos más importantes de la psicologa:
    - Crear la base de datos automaticamente con los datos de nuestro servidor y nuestra conexión.
    - Nombre y apellidos del / la psicologa.
    - Email, numero de telefono y contraseña (email y contraseña para hacer el login, unico y privado para la psicologa, no habrá multiples usuarios, ni registro, más allá de la instalación inicial; el teléfono queda como dato de contacto privado, no se usa para iniciar sesión — ver nota en FASE 2)
    - Rellenar la información básica de la psicologa, para la web (nombre y apellidos, frase gancho o eslogan, numero de colegiado, numero de telefono para citas, email para citas, servicios principales, sobre mi, tipos de especialidades que sabe o hace, planes y precios (online y presencial), horarios y disponibilidad, direccion y lugar de consulta)
    - Subir foto de la psicologa, preferiblemente sin fondo (indicarlo)
    - Todo estos datos luego serán modificables y ampliables en el dashboard.
    - Seleccion de tema o plantilla visual (habrá 5 para elegir, basate en el que ya tenemos en la carpeta "tema-visual-base", ese será practicamente identico, pero basate en el para crear más).
    - Cuando el asistente termine, llegaremos al dashboard de administración.

- Añadido tras la auditoría del código (ya implementado):
    - Botón "Probar conexión" a la base de datos (AJAX) antes de continuar.
    - Marca de instalación (`storage/app/installed.lock`) y middlewares que bloquean el asistente una vez instalado.
    - Creación robusta de `storage:link` y login automático al terminar.

- Decisión por falta de especificación (2026-12-21, F1.9): el asistente no recoge "horarios y disponibilidad" como paso propio. La pantalla de Disponibilidad (`/panel-psicologa/disponibilidad`, FASE 4) ya cubre esto con más detalle del que cabría en el asistente (duración por modalidad, franjas de mañana/tarde, descanso entre sesiones, modo vacaciones, periodos de vacaciones) y la lista de "primeros pasos" del inicio la señala como pendiente hasta que se configure. Añadir un paso duplicado en el asistente no aporta nada y complica el flujo de instalación; se mantiene como está.

### FASE 2:
- Panel de aministración privado:
    - Login seguro, con Email y contraseña.

    - Será obligatorio introducir los 2 datos y debe existir la opción de persistir el login.

    - Usa el metodo más adecuado para el login y la autenticacion segura pero que no se pase de complejo. Y que la contraseña esté bien cifrada.

    - Login de la psicologa en la url: /acceso-psicologa


- Añadido tras la auditoría del código (ya implementado):
    - Límite de intentos de login por usuario e IP y registro de intentos fallidos.
    - Recuperación de contraseña en `/recuperar-pwd`, disponible en todos los entornos: email → código de 6 dígitos enviado por email (caduca a los 10 minutos, máximo 5 intentos de verificación) → nueva contraseña.

- Corrección (2026-11-28, a petición del usuario): el login ya no pide número de teléfono (solo email + contraseña); el teléfono sigue existiendo como dato de contacto privado editable en el perfil. "Recordarme" ya no usa la cookie `remember_web_...` de Laravel (400 días): sin marcarla, la cookie de sesión se pierde al cerrar el navegador (`SESSION_EXPIRE_ON_CLOSE=true`); marcándola, la cookie persiste, pero nunca más de los 120 minutos de inactividad ya definidos en `SESSION_LIFETIME` — ninguna sesión dura más que el tiempo de sesión normal de la aplicación.

### FASE 3:

- Dashboard en la url: /panel-psicologa (todas las urls de dentro del dashboard irán a partir de esta y todas requieren autenticación de la psicologa, al igual que cualquier acción que hagamos en el backend relacionado con el panel de administración)

- Layout estructura y menú del dashboard.

- El dashboard debe quedar muy simple, y debe tener un menú lateral izquierdo donde se agrupen las cosas de la gestion de la web publica y las configuraciones para no tener mucho lio. Ciertos elementos del menú serán desplegables (igual que en wordpress para agrupar cosas que tienen sentido que estén agrupadas) y las opciones más importantes para la gestíon de la psicologa deben tener su elemento del menú para un acceso mas rápido.



- Añadido tras la auditoría del código (ya implementado):
    - Componentes comunes del panel: mensajes flash, modal de confirmación propio, breadcrumbs, paginación y sidebar responsive.

# FASE 4:
- Dentro del panel se podrá:
    - Pagina de inicio con un resumen de todo y estadisticas básicas (inicialmente con datos de prueba, cuando se completen el resto de fases ya aparecerán datos reales).


    - Configuración de disponibilidad de la profesional (online y presencial):
        - Debemos tener un campo de duracion de las sesiones (en minutos) (un campo para la duracion de la sesiones tanto online como presenciona, uno para cada una)
    
        Teniendo eso en cuenta:
            - Debemos tener un selector de hora de entrada y hora de salida (maxima)
            - Debemos tener una semana de 7 dias con la posibidad de marcar la disponibilidad de horas marcandolas dando click.
            - Y un boton de guardar, para dejar asignada la disponibilidad que luego se usará en la parte publica para que los pacientes puedan reservar cita.
            - En esta sección tambien habrá una palomita o un checkbox deslizante para marcar el "modo vaciones" y asi poder parar el sistema de citas.

        - Funcionalidad descanso entre sesiones tanto presencial como online y que ese tiempo se tenga en cuenta para los huecos de disponibilidad. 

            El descanso entre sesiones debe ser configurable en el dashboard y se puede configurar, activar y desactivar en la sección de disponibilidad del dashboard.
            Cuando hay tiempo de descanso entre sesiones configurado y activado, ese tiempo se "suma" al tiempo disponible de cada uno de los "huecos" disponibles que hay para reservar por parte de los pacientes (y se debe tener en cuenta en el Formulario público de reservas y en las diferentes zonas del dashboard donde se usa la disponibilidad para añadir o modificar citas)
            Si por ejemplo mis citas online duran 50 minutos y configuro 10 minutos de descanso entre sesiones. Ahora mis huecos de disponibilidad para configurar son de 60 minutos. Por tanto los pacientes por ejemplo pueden reservara las 9:00h, a las 10:00h, y así consecutivamente.

            Si mis citas presenciales duran 50 minutos y no tengo descanso entre sesiones. Ahora mis pacientes a nivel presencial pueden reservar a las 9:00h, a las 9:50h y así consecutivamente.
            Y además esto se debe tener en cuenta cuando añado manualmente una cita, o la modifico manualmente.
            Además cuando hago un cambio en mi duranacion de las sesiones o el tiempo de descanso entre sesiones, se debe avisar a la psicóloga de que debe volver a configurar y marcar sus huecos de disponibilidad semanales tanto online como presenciales.

        - Funcionalidad para añadir periodos de vacaciones:
            - Se podrán añadir varios periodos de vacaciones (fecha de inicio y fecha de fin)
            - Los campos de fecha e inicio serán un selector de fecha de html5.
            - Los periodos de vacaciones se podran borrar y añadir (tantos como queramos).
            - En el calendario de reservas publico (en el resto de sitios donde se use la disponibilidad de la psicologa) los dias que coincidan con esos periodos de vacaciones estarán "bloquedos" para que no se pueda reservar cita en esos rangos de fechas. 
            - Todos estos cambios se debe tener en cuenta en el Formulario público de reservas y en las diferentes zonas del dashboard donde se usa la disponibilidad para añadir o modificar citas.
            - Esta funcionalidad irá aparte del "Modo vacaciones" general (que se puede activar o desactivar y ya está indicado)
            - El panel de "Modo vacaciones" y el .panel de "Periodos de vacaciones" estarán uno al lado del otro. 

    - Gestionar todas las citas, podiendo añadir nuevas, editar y eliminarlas. Se podrán visualizar en una seccion con un listado paginado con diferentes filtros y tambien en el calendario.


- Añadido tras la auditoría del código (ya implementado):
    - Lista de "primeros pasos" en el inicio con porcentaje de avance.
    - Horario de disponibilidad en dos franjas (mañana y tarde).
    - Mensaje personalizado del modo vacaciones y días de antelación reservables.
    - Filtros de citas por AJAX (próximas/pasadas, modalidad, estado, fechas y texto), cambio rápido de estado y botón para confirmar la cita por WhatsApp.
    - Selector de huecos disponibles en el formulario de cita.

### FASE 5:
- Dentro del panel de administración:
    - Calendario con las citas del sistema de reservas de citas y posibilidad de añadir manualmente (tipo Google Calendar). Si hay algun plugin o libreria de javascript famosa y recomendable para esto, https://calendarjs.com/ puede ser una buena opción. Adaptalo a nuestro sistema.

- Añadido tras la auditoría del código (ya implementado):
    - Eventos extra en el calendario (no citas) con color, que se pueden crear, editar y borrar.
    - La vista elegida del calendario (mes/semana/día) se recuerda y hay leyenda de colores.

- Corrección (2026-12-18, a petición del usuario): la librería calendarjs/lemonade.js (`public/vendor/calendarjs/`) tenía un bug de fechas sin corregir en ninguna versión publicada (getters locales sobre fechas en UTC; confirmado contra `@calendarjs/ce` y su dependencia `@lemonadejs/schedule` v5.2.0, issue abierto componade/calendarjs#1). Se retiró por completo (ya no se usa en el proyecto, ni el JS ni el CSS vendidos en `public/vendor/calendarjs/`) y se sustituyó por una vista Semana propia, JS nativo (`renderSemana()` en `public/js/dashboard/calendario.js`), con el mismo criterio que la vista Día (franja "Todo el día" para eventos de día completo, columnas para solapes, línea/insignia de "hoy", recuerdo de vista, claro/oscuro y uso táctil en móvil).
- Nota (2026-12-18): las rayas diagonales que antes se veían en la vista Semana (biblioteca calendarjs) venían de su atributo `data-readonly="true"`, que el proyecto marcaba en todas las citas y eventos por igual (no distinguía estado ni bloqueo de disponibilidad) — no era una señal de negocio real. Al quitar esa librería se restauró el aspecto visual con rayas (a petición del usuario), pero con CSS propio en vez de la librería: Mes, Día y Semana comparten ahora una única regla visual, vía `.cal-mes-chip` (Mes y, antes, las franjas "Todo el día") y `.cal-dia-evento` (rejilla de horas de Día y Semana) — rayas diagonales "\" más oscuras que el fondo, esquinas casi rectas (0.2rem) y borde blanco de 1px que separa eventos contiguos y la cita del bloque de día completo que pueda haber detrás.
- Nota (2026-12-18, corregida a petición del usuario): el fondo del chip se queda **vivo y saturado** (el color elegido al crear la cita/evento, tal cual, sin aclarar ni oscurecer) siempre que algún color de texto cumpla WCAG AA (contraste ≥ 4.5:1) sobre él: `calendario.js` (`resolverColorChip()`) prueba blanco por defecto y, si no llega (colores claros tipo ámbar/amarillo), el oscuro `#1f2937`, elegido por el contraste ya calculado — no hay texto de reserva fijo. Solo si NINGÚN texto cumple sobre el color puro se ajusta el fondo lo mínimo posible (oscureciendo o aclarando en pasos de 1%, hasta un 40%, el primero que alcance 4.5:1 con cualquiera de los dos textos), para no perder el aspecto vivo. Con la paleta fija de estados de cita, 9 de los 10 colores no necesitan ningún ajuste (pasan tal cual, con blanco o con oscuro); solo "realizada" (verde `#2f8f5f`) necesita un 7% de oscurecido para llegar a blanco. Las rayas se calculan sobre el fondo ya resuelto y son más sutiles cuando el texto es oscuro (fondo claro), para no ensuciarlo. Un intento anterior (forzar siempre texto blanco oscureciendo el fondo lo que hiciera falta, hasta un 65%) dejaba colores como "confirmada"/"pendiente" presencial con un marrón apagado — se descartó por no cumplir "vivos y saturados".
- Nota (2026-12-18): la leyenda de colores (`index.blade.php`) tenía un color "Pendiente" genérico (`#6b7180`, el de reserva) que no correspondía a ningún color real usado en los chips — se corrigió a dos entradas, "Presencial pendiente" y "Online pendiente", con sus colores reales, igual que ya existía para "confirmada".
- Nota (2026-12-18): `#calendario-root { min-height: 60rem; }` se aplicaba a las tres vistas, pero solo tiene sentido en Mes (para que la rejilla del mes no quede muy baja); en Día y Semana dejaba un hueco en blanco debajo de la rejilla de horas cuando el alto real de `.cal-dia-grid__scroll` (gobernado por su propio `max-height`) quedaba por debajo de 60rem, típicamente en móvil. Se movió el `min-height` a `.cal-mes-grid` exclusivamente.
- Nota (2026-12-18): un reporte posterior del usuario describía los colores "presencial confirmada/pendiente" como marrón apagado y el hueco en blanco de Día/Semana como si siguiera presente. Verificado con un harness aislado en Chrome (CSS/JS reales servidos por `php artisan serve`, eventos sintéticos para los 10 estados, medido en 390px emulado y 1280px): los 9 colores de estado salen vivos con el texto de mayor contraste (confirmado también reproduciendo `resolverColorChip()` en Node) y, en Día/Semana, el fondo de `.panel--calendario` coincide con el borde inferior de `.cal-dia-grid__scroll` sin hueco, en ambos tamaños. El código ya tenía ambas correcciones; la causa más probable del reporte es que `calendario.css`/`calendario.js` no llevaban versión en la URL y el navegador servía la copia cacheada de antes de estos commits. Se añadió `?v={{ filemtime(...) }}` a esos dos `<link>`/`<script>` en `index.blade.php` para que un cambio futuro en estos ficheros fuerce la recarga.
- Corrección (2026-12-20, a petición del usuario): el hover de `.btn--icon` (flechas del calendario y todo botón-icono del panel) usaba `transform: scale(1.1)` sin espacio con el título, tapándolo. Se quitó el scale (commit `af3af40`). A petición posterior, se rediseñó el hover: cuadrado de esquinas redondeadas (0.8rem) con fondo tintado del color primario del tema, en vez del círculo con anillo azul fijo que no gustó. El fondo/icono del hover ya no usa `--color-primary-soft` (fijo en oscuro, ver nota de Fase 14 más abajo) sino `--btn-icon-hover-bg/-fg/-ring`, calculados en PHP (`App\Support\ColorContraste::hoverBtnIcon()`, llamado desde `layout.blade.php` junto a `$primaryColor`) a partir del primario elegido: prueba un tinte de fondo (hasta 24% claro / 34% oscuro, en pasos de 2%) y usa el primero que da ≥3.1:1 de contraste icono-fondo; si ningún tinte llega (sucede con 2 de los 11 colores en claro —turquesa y dorado— y 6 en oscuro —todos los azules/verdes/morados oscuros, por ser ya oscuros sobre una superficie oscura—), en vez de fondo usa un `box-shadow` inset con el icono/color ajustado (aclarado u oscurecido en pasos de 2% hacia blanco/negro) hasta llegar a ese mismo umbral. Verificado para los 11 colores × claro/oscuro con un script PHP/CLI (mismo algoritmo, resultados idénticos a una simulación JS independiente) y en la página real autenticada (4 casos representativos de las 4 combinaciones posibles —tinte/fallback × claro/oscuro— con login real, entorno aislado borrado al terminar): contraste ≥3.1:1 en los 22 casos, 0px de solape con el título en Mes/Semana/Día a 390px y 1280px (geometría no depende del color: fondo/box-shadow/radio no cambian el tamaño de la caja), y el color deriva siempre de `--color-primary`, nunca de un valor fijo. El `:focus-visible` (anillo con `--color-primary`, ya existente) y el estado deshabilitado (`.btn:disabled`, ya existente) no se tocaron.
- Decisión de diseño (2026-12-19, cerrada por el usuario, reemplaza la nota de contraste del 2026-12-18): el texto de citas y eventos es **siempre blanco**, sin excepción ni texto oscuro automático. `resolverColorChip()` ya no aclara con blanco (eso apagaba el color, origen real de la queja de "marrón apagado" en producción); solo oscurece en pasos de 1% hasta un máximo del 40% cuando el color puro no llega a 4.5:1 con blanco. La paleta de `CalendarioController::citaToEvento()` se recalculó para que los 10 estados ya cumplan 4.5:1 con blanco sin necesitar ajuste en tiempo de ejecución (así la leyenda estática y los chips siempre coinciden): `presencial_confirmada #ad6500` (4.53:1), `presencial_pendiente #92710c` (4.58:1, distinto tono ámbar/oliva para diferenciarse de "confirmada"), `presencial_realizada`/`online_realizada #2c8458` (4.62:1), `online_confirmada #2f7ea1` (4.55:1, sin cambio), `online_pendiente #1c73cc` (4.80:1, azul más vivo que "confirmada" para distinguirse), `no_asistio`/`por_reprogramar` sin cambio (ya pasaban). La función `resolverColorChip()` sigue existiendo para los colores libres de los eventos manuales (no sujetos a la paleta fija). Las rayas se oscurecen un 20% en tonos ámbar/amarillo (hue 20°-65°) y un 35% en el resto, para que no se vean sucias sobre fondos cálidos. Verificado en la página real autenticada (`/panel-psicologa/calendario`, no un harness) con un entorno de pruebas aislado: BD y usuario propios (`.env.testing`, `cms_app_caltest`, borrados al terminar), `php artisan serve --env=testing` en el puerto 8010, login normal por el formulario. Medido con datos sintéticos de los 10 estados en Mes/Día/Semana, 390px y 1280px: los 10 colores y el texto blanco coinciden con lo calculado, y el fondo de `.panel--calendario` sigue sin hueco respecto a `.cal-dia-grid__scroll` (diferencia de 1px, redondeo) en ambas vistas y tamaños — el hueco reportado tampoco se reprodujo en la página real.

# FASE 6:
- Dentro del panel de administración:
    - Gestion del Blog. Con su crud y a cada articulo se le puede subir una imagen y se le puede vincular una categoria (que se pueden administrar, aparte de las creadas por defecto (crea las mas adecuadas))

    - Todos los campos de texto grandes en el dashboard deben tener incluido algun editor de texto wysiwyg para hacer agradable la edición (por ejemplo: https://xdsoft.net/jodit/)

    - Copia la libreria dentro del proyecto, descargala del cdn. Esa info de la instalación y el uso general de la herramienta, la puedes conseguir desde aqui: https://xdsoft.net/jodit/docs/docs/getting-started.html

    y en concreto el cdn para descargar la libreria de este editor wysiwig es este:
    https://cdnjs.cloudflare.com/ajax/libs/jodit/4.7.6/es2021/jodit.min.css 
    https://cdnjs.cloudflare.com/ajax/libs/jodit/4.7.6/es2021/jodit.min.js

- Añadido tras la auditoría del código (ya implementado):
    - Estados del artículo (borrador/publicado/archivado), fecha de publicación y campos SEO (meta title y meta description).
    - Subida de imágenes dentro del editor Jodit y saneado del HTML con HTMLPurifier.

# FASE 7:
- Dentro del panel de administración:
    - Gestión de pacientes con los datos que pusieron al pedir cita (consultar la funcionalidad a desarrollar en la parte publica), con la posibilidad de añadir manualmente nuevos pacientes, editar los que hay para ampliar datos e información (mete los necesarios). El objetivo es que los pacientes al pedir cita mediante el sistema de reservas automaticamente se creen en este sistema de gestion, con los datos que ellos introdujeron, lo mas importante e obligatorio es el numero de telefono, ya que se usará como identificador de los mismos (clave primaria), aparte del id que tenga ese paciente en la bbdd. Además, si por ejemplo la psicologa a agendado una cita con el paciente por telefono, email, whatsapp o en persona, podrá añadir este paciente y su cita de forma manual.

    - Al crear una cita manualmente, implementar un buscador de pacientes en el campo del nombre del paciente y al darle click que se rellenen los datos de la cita. Si el paciente al cual le estamos dando cita no existe en la tabla de pacientes, crearlo a la vez que creamos la cita y vincular esa cita con ese paciente.

- Añadido tras la auditoría del código (ya implementado):
    - Campo DNI del paciente, papelera con restauración e historial de citas de cada paciente.

 ### FASE 8:
 - Dentro del panel de administracion:
    - Gestión de historias (seguimiento de sesiones del paciente con posibilidad de escribir y subir fotos o pdfs). El objetivo de esto es que cada paciente, tenga su historia o su ficha, y la psicologa pueda (despues de cada sensión de terapia que tenga con el paciente), escribir en su historia acerca de la sesión de hoy, subir fotos o documentos pdf escaneados con las anotaciones de la terapia de ese dia.

- Añadido tras la auditoría del código (ya implementado):
    - Listado general de historias con búsqueda.
    - Adjuntos de las historias guardados en disco privado y servidos solo con sesión iniciada.

### FASE 9:
- Dentro del panel de administracion:
    - Documentos de política de protección de datos (configuración de plantilla y botón de generar pdf con los datos del paciente):
        - Pagina de configuracion de la plantilla con editor wysywig (boton para descargar plantilla vacia en pdf)
        - En la pagina del detalle del paciente, a parte de poder meter mas info de el, tendremos un botón para descargar el pdf de la proteccion de datos ya relleno con sus datos.

- Añadido tras la auditoría del código (ya implementado):
    - Variable `{{psicologa_colegiado}}` en la plantilla de protección de datos.

### FASE 10:
- Dentro del panel de administracion:
    - Gestión de preguntas frecuentes para los pacientes

- Añadido tras la auditoría del código (ya implementado):
    - Reordenar las preguntas frecuentes arrastrando.

### FASE 11:
- Dentro del panel de administracion:
    - Configuración de toda la información que se muestra publicamente y que anteriormente se rellenó "provisionalmente" en el asistente.


- Añadido tras la auditoría del código (ya implementado):
    - Latitud y longitud de la consulta para el mapa.
    - Selector visual de iconos en servicios y especialidades.

### FASE 12:
- Dentro del panel de administracion:
    - Gestión de temas con 5 plantillas diferentes, simplemente se podrán seleccionar y automaticamente se activará una nueva apariencia en la web. Debe existir un boton que ponga ¿Quieres un diseño personalizado? Pidemelo aquí. Y que lleve aqui: https://victorroblesweb.es/contacto

    - Los temas se podrán seleccionar en formato landing (pagina larga) o multipaginas (diferentes secciones navegables).

    - Al darle click al tema se podrá ver una pequeña previsualización con los datos que ha rellenado la psicologa en el asistente (abrir una pestaña nueva con la previsualización del tema)

    - Los las plantillas de los temas se guardarán en una carpeta de "themes" para facilmente poder modificarlos o añadir nuevos y que sea todo muy plug and play.

        

- Añadido tras la auditoría del código (ya implementado):
    - 11 temas disponibles en lugar de 5.
    - Assets de los temas servidos con una ruta segura (`/theme-assets/{slug}/{path}`).

### FASE 13:
- Dentro del panel de administracion:
    - Gestión de imagenes, se podrán gestionar todas las imagenes estaticas que aparecen en la parte publica de la web. (habrá huecos en los temas visuales que apareceran imagenes de prueba que aparecen por ejemplo en el "tema-visual-base", pero se podrán subir imagenes que a nivel programatico tendrian prioridad para renderizarse en la web)

- Añadido tras la auditoría del código (ya implementado):
    - Sección "Logo" para elegir imagen, icono o ninguno; se usa también como favicon.

### FASE 14: 
- Dentro del panel de administracion:
    - Opción de tema claro y tema oscuro en el panel (al marcar uno de los dos, se quedará persistente, aunque me desloguee, cierre el navegador etc):

        - Cuando le demos click al boton de tema claro/oscuro aparecerá una ventana modal, cono selector de los colores mas relacionados con la psicologia, que haya 8 colores muy aestetic para que el usuario pueda seleccionar (uno será el azul que tenemos en el dashboard), para que actue como color principal del dashboard (que se adapte toda la paleta de colores a ese tema).

        - En la ventana modal de seleccion de tema claro / oscuro del dashboard, se podrá seleccionar si queremos un tema claro o oscuro y el color primario para el dashboard y se guardará y persistirá (se quedará persistente, aunque me desloguee, cierre el navegador etc).

    - Casi todas las opciones de la web serán activables y desactivables (blog, sistema de reservas, faq, etc, porque habrá psicologas que quizas no las quieran)

    
        
- Añadido tras la auditoría del código (ya implementado):
    - 11 colores primarios en lugar de 8.
    - Activar y desactivar funcionalidades al instante (AJAX).

### FASE 15:
- Dentro del panel de administracion:

    - Crear una seccion de configuración de "Frases publicas" donde se puedan configurar todos los strings o frases que aparecen por defecto en los temas visuales para que la psicologa los pueda personalizar.
    
    - Hacer las secciones de configuración de redes sociales donde la psicologa podrá poner todos los enlaces a las diferentes redes sociales para que aparezcan en la parte publica de la web.

    - Hacer la seccion de "Email y notificaciones" (revisa siguientes fases donde explico la necesidad que tenemos, basicamente indicar un email de gmail para enviar un email a ese mismo email con gmail con las nuevas reservas).

    - En el header del dashboard poder darle click al nombre / avatar de la psicologa, para tener una sección donde podemos cambiar los datos privados de la psicologa (nombre de la psicologa, email interno/privado, telefono interno/privado, poder modificar la contraseña y poder subir un avatar).

    - Hacer el buscador general que tenemos en el header del dashboard y que al buscar nos lleve a una página especial donde nos filtre y nos encuentre las conicidencias en citas, pacientes, historias, blog, etc (se creativo y haz algo muy util para el usuario)

    - En el botón Ayuda del header del dasboard, que tenga un hover y que lleve a una sección donde expliques con un tutorial general en texto y de forma sencilla de entender como funciona el dashboard de AgenderCMS completo.

    - Añadir un boton para ir a ver la parte publica de la web en la barra lateral.

- Añadido tras la auditoría del código (ya implementado):
    - Campana de notificaciones en el header con el contador de nuevas reservas y página de notificaciones.
    - Avatar de la psicóloga guardado en privado.

### FASE 16: 
- En la parte publica:

    - Tendremos la información de la psicologa
    - Botones para pedir cita, llamar, contactar por whatsapp o mandar email.
    - Basate en la estructura de "tema-visual-base" (que tiene todas las opciones que una web de este tipo podria llegar a a tener), quedate con las secciones necesarias para nuestro caso.

    - Si la psicologa elije el tema en modo landing, será toda la web en una sola página con scroll suavizado, si no, la web tendrá secciones bien diferenciadas:
        - Inicio con una landing page agradable y con los datos más estrictamente nesarios (basate en el tipo de web de la carpeta "tema-visual-base") - en una url
        - Seccion sobre mi - en otra url
        - Seccion servicios - en otra url
        - Seccion blog - en otra url
        - Seccion preguntas frecuentes - en otra url y quizas incluida 
        - Seccion Pide cita - en otra url (dentro, en un lado tendremos toda la parte de hacer reservas, y en otro lado, con algo menos de importancia, tendremos un ¿Donde estamos?, con la direccion, y un mapa de google maps con ella, además del numero de telefono y datos de contacto)

- Añadido tras la auditoría del código (ya implementado):
    - SEO con Open Graph y JSON-LD en el layout de los temas.
    - Página pública de política de privacidad.
    - Ruta alternativa para `/storage` cuando el hosting no admite symlinks.

### FASE 17:
- En la parte publica:
    - Seccion de reservas de citas:
        - Selector para elegir si la cita es presencial u online (en función de eso, y segun la disponibilidad que la psicologa tenga configurada para sus citas presenciales y su disponiblidad online, el calendario siguiente aparecerá adaptado. Las disponibilidad que la psicologa va a tener online y presenciales son diferentes y podrá configurarlas por separado)
        - Calendario para seleccionar el dia (segun las disponibilidad que tenga la psicologa configurada, ella podrá seleccionar los dias de disponiblidad y horarios semanales)
        - El paciente podrá rellenar su nombre (obligatorio), numero de telefono (obligatorio y validar que solo se puedan poner numeros) y motivo de la consulta (opcional) (en base a esto se le creará su "ficha de paciente" cuya clave primaria e identificador principal será el numero de telefono, sin los espacios por delante y por detrás y espacios entre numeros, es decir el numero todo junto, si el paciente no lo rellená asi, se limpiará programaticamente. Aparte el paciente tendrá su id unico en la bbdd).
        - Ventana modal de consulta agendada correctamente con boton de agendar en su calendario de google calendar por ejemplo (hazlo si hay una forma simple de hacerlo sin necesidad de usar apis).
        - Enviar un email a la psicologa avisando de que tiene una nueva cita (si tiene configuradas las notificaciones por email con un correo de gmail, en la seccion de configuracion tener un formulario con los datos que necesitas y un mini tutorial para explicar a la psicologa como conseguirlos y poder hacer un envio de email sencillo con phpmailer / mailer de laravel a su propio correo)

- Añadido tras la auditoría del código (ya implementado):
    - Anti-spam en la reserva pública: campo trampa, pregunta de seguridad y límite de reservas por IP; aceptación obligatoria de la política de privacidad.
    - Máximo una cita por paciente y día.
    - El email de nueva cita se envía al propio correo con el alias `+notificaciones`.

### FASE 18:
- En la parte publica:
    - Seccion de blog con los articulos paginados y su correspondiente filtrado por categorias (si la psicologa tiene activada esta seccion de blog, se podrá activar o desactivar desde el dashboard, al igual que tendrá un crud de articulos)
    - Botones de redes sociales en el footer (configurables las diferentes redes en el panel de administración)
    - Añadido tras la auditoría del código (ya implementado):
        - Paginación y filtro por categoría del blog por AJAX.
        - Artículos relacionados en el detalle y feed RSS (`/blog/rss.xml`).

### FASE 19:
- Calidad, limpieza y puesta en producción (fase añadida tras la auditoría del código):
    - Eliminar el uso de `innerHTML` en los JavaScript de los temas.
    - Eliminar código muerto y ficheros de andamiaje sin uso (rutas y vistas antiguas de temas, Vite/Tailwind, scripts de un solo uso).
    - Tests automáticos de las funcionalidades críticas (login, protección de rutas, solapamientos, disponibilidad, reservas, PDF).
    - SEO técnico: `robots.txt` que bloquee el panel, `sitemap.xml` y URL canónica.
    - `.env.example` en español y zona horaria `Europe/Madrid`.
    - README propio del proyecto (instalación, despliegue y cómo crear un tema).
    - Limitar la previsualización de temas (`?preview_theme`) a la psicóloga con sesión iniciada.

**Corrección (2026-12-21):** la zona horaria ya no es la `Europe/Madrid` fija que pedía el punto de arriba — FIX-002 la cambió a `America/Bogota` para esta instalación, y ahora es **configurable por instalación** (Configuración → General → Zona horaria, `Setting` `general.zona_horaria`, aplicada en `AppServiceProvider::boot()`), con `America/Bogota` como valor por defecto si no se ha elegido ninguna.

### Módulo de Facturación (no estaba en las fases originales; añadido al panel)

- Corrección (2026-12-20/21, a petición del usuario): en móvil, `.factu-tabs`
  (pestañas Resumen/Ingresos/Gastos/Pagos en línea) no tenía `overflow-x`
  propio ni se envolvía, así que su contenido desbordaba fuera de su caja y
  agrandaba el ancho desplazable de toda la página (header y tarjetas
  quedaban sin llegar al borde derecho real). Se añadió `overflow-x: auto`,
  igual que ya tenían `.dispo-tabs`/`.availability-tabs` — ese es el patrón
  a seguir para cualquier fila de pestañas nueva del panel. Al medir
  aparecieron dos causas más de la misma familia: `.factu-grid-2 > .panel`
  y `.factu-charts-grid > .panel` sin `min-width: 0` (el grid de 1 columna
  en móvil agrandaba la pista al min-content de la tarjeta — mismo patrón
  que ya corrige `.dashboard__content` en `base.css`); y la última etiqueta
  del eje X del gráfico de líneas, centrada con `translateX(-50%)`,
  sobresalía del borde derecho (se ancló con `translateX(0)`/`translateX(-100%)`
  en los extremos). Verificado en navegador real: `scrollWidth == clientWidth`
  en documento y pestañas a 390/360px, claro/oscuro, en las 4 pestañas.
- Decisión de diseño (2026-12-21, a petición del usuario): el componente
  compartido `LineChart` (`facturacion.js`, usado por los gráficos
  "Ingresos del mes" y "Tendencia de ingresos") decide qué etiquetas del eje
  X mostrar **midiendo el ancho real de cada una** (no por una cantidad fija
  de puntos) y aplicando un filtro de colisión de izquierda a derecha,
  conservando siempre la primera y la última — cualquier gráfico nuevo que
  reutilice este componente hereda la regla automáticamente. La insignia
  flotante de valor de referencia (línea punteada de promedio/mes anterior)
  vive en una franja superior reservada (`margen.arriba` se amplía a 28px
  cuando hay referencia) en vez de ir pegada a la línea de datos, para no
  taparla nunca. En el eje Y, si el máximo real de los datos es 0 (todo en
  cero) se muestra solo "$0" en vez de una escala de respaldo de 5 líneas
  que redondeaba a valores duplicados ("$0, $0, $1"). Verificado con
  `getBoundingClientRect` en navegador real (0 solapes entre etiquetas y
  entre la insignia y los puntos/segmentos de la línea) a 360/390/768/1280px,
  claro/oscuro, con datos en cero, 6 meses y 12 meses completos.

### Festivos de Colombia bloqueados por defecto (2026-12-22, a petición del usuario; rama `modulo/disponibilidad`)

Los festivos no se consultan a ninguna API externa: se calculan en el código a partir de la tabla de reglas en `config/festivos.php`, respaldada en dos normas:

- **Ley 51 de 1983 ("Ley Emiliani"):** fija los festivos nacionales y traslada al lunes siguiente los que no caen en lunes (salvo Jueves y Viernes Santo, que siempre caen en esos días de la Semana Santa).
- **Ley 2578 de 2026:** añade el 9 de julio ("Nuestra Señora del Rosario de Chiquinquirá") como festivo nacional trasladable, en vigor desde el 2 de junio de 2026. Tiene una demanda de inconstitucionalidad pendiente; por eso su entrada en `config/festivos.php` lleva `'desde' => 2026` y es la única pensada para quitarse sin tocar el resto si la demanda prospera.

**Para actualizar la tabla cuando cambie la ley:** editar `config/festivos.php` (añadir, quitar o ajustar una entrada: `nombre`, `tipo` `fijo`/`pasa_lunes`/`pascua`, `mes`/`dia` u `offset`, `norma`, `desde` opcional). No hace falta migración ni comando manual: `festivos:generar` (diario a las 03:00 de la zona horaria de la instalación, y también al instalar y al cargar la demo) recalcula la ventana hoy..+1 año, sin pisar el interruptor "Atiendo este día" que ya haya marcado la psicóloga, y solo borra un festivo que desaparezca de la tabla si no tiene ese interruptor activado ni citas; si los tiene, lo conserva y lo avisa (banner en Disponibilidad + insignia en el menú).

El bloqueo usa el mismo choke-point que vacaciones y eventos (`CitaBloqueoService::bloqueoEnRango()`), así que cubre a la vez el formulario público, el selector de huecos/formulario de cita del panel y el calendario, sin lógica duplicada.

### Paginación del panel (2026-12-21, a petición del usuario)

- Toda lista del panel que pueda crecer usa el componente `<x-paginador>`
  (`resources/views/components/paginador.blade.php`), con su CSS y JS
  únicos en `public/css/dashboard/paginador.css` y `public/js/dashboard/paginador.js`
  (cargados globalmente desde `layout.blade.php`). Nunca copiar su marcado
  a una vista nueva.
    - `<x-paginador :p="$paginator" />` — modo servidor normal: pasa un
      `LengthAwarePaginator`. Usa `App\Support\Paginacion::tamano($request)`
      en el controlador (lista blanca 10/25/50, 10 por defecto, parámetro
      `por_pagina`) y `->paginate($tamano)->withQueryString()` para conservar
      filtros/búsqueda/orden.
    - `:ajax="true"` además, cuando la vista ya tiene su propio flujo de
      filtros por AJAX (patrón `wrapper` + `cargar(url)`: Citas, Pacientes,
      Historias, Blog Artículos). El componente marca el contenedor con
      `data-paginador-ajax`; `paginador.js` entonces dispara un
      `CustomEvent('paginador:cambio', {detail:{url}})` en vez de navegar,
      y cada página añade `wrapper.addEventListener('paginador:cambio', (e) => cargar(e.detail.url))`
      junto a su listener de clic existente.
    - `:cliente="true" id="algo"` — modo cliente: para listas ya acotadas y
      heterogéneas que el servidor renderiza completas en una sola tabla
      (Facturación: movimientos/ingresos/gastos del mes). Usa
      `window.crearPaginadorCliente(id)`, que pagina ocultando/mostrando
      `<tr>` ya en el DOM, sin petición al servidor.
  - Con una sola página (`total() > 0` y `!hasPages()`) se muestra el
    contador y el selector de tamaño, pero no los botones de número.
    Con `total() === 0` el componente no renderiza nada (el empty state de
    la propia tabla ya lo comunica).
  - `paginador.js` engancha el `change` del selector de tamaño por
    **delegación en `document`**, no por listener directo: las listas con
    AJAX reemplazan el nodo del paginador en cada página, así que un
    listener atado al elemento original se perdía tras la primera
    navegación por AJAX (bug encontrado y corregido durante esta tarea,
    verificado en navegador real antes y después del fix). Cualquier nuevo
    modo o atributo del componente debe seguir enganchándose por
    delegación, no por `querySelectorAll(...).forEach(...)` al cargar la
    página.
  - Aplicado a: Citas, Pacientes (listado y citas/historias por paciente),
    Historias (general y por paciente), Blog Artículos, Blog Categorías,
    Notificaciones (nuevas/anteriores, cada una con su propio nombre de
    página `pagina_nuevas`/`pagina_vistas`), Buscador (una página por
    sección: `pagina_pacientes`/`pagina_citas`/`pagina_historias`/
    `pagina_articulos`/`pagina_faqs`, con un `por_pagina` global).
  - Excluidas: FAQ, Servicios, Especialidades (Terapias) y Planes y precios
    (se reordenan arrastrando — paginar rompería el drag-and-drop); las
    tablas mensuales de Facturación quedan en modo cliente por ser
    heterogéneas (mezclan `Cita` e `IngresoManual`/`Gasto`) y acotadas a un
    mes, no por una limitación del componente; Ayuda, Perfil privado,
    Configuración general, Email y notificaciones, Redes sociales y
    plantillas de WhatsApp no son listados paginables.


---


## Stack de tecnologia:

- HTML5
- CSS3 (nativo, basate en el codigo de la carpeta "tema-visual-base")
- JavaScript (nativo, sin frameworks)
- Lenguaje de programación backend: PHP
- Framework para PHP: Laravel
- Base de datos MySQL / MariaDB
- Aplicación web monolitica con la arquitectura de Laravel

**PHP para desarrollar y correr la suite (2026-12-21):** objetivo de producción y de Composer (`config.platform.php` en `composer.json`) es **PHP 8.4.26**. En esta máquina de desarrollo hay dos instalaciones de PHP: la de Laragon (`C:\laragon\bin\php\php-8.4.26-...\php.exe`, la que está en el `PATH` y la que usa `php artisan test`/`php artisan serve`) y la de XAMPP (`C:\xampp\php\php.exe`, PHP 8.5, con `mbstring` compilado sin `mbregex` — hace fallar la suite antes de ejecutar ningún test, con o sin cambios de código). Usa siempre el PHP del `PATH` (Laragon); no invoques el `php.exe` de XAMPP para nada de este proyecto. `composer.json` declara `ext-mbstring` en `require` para que esto falle rápido y explícito en cualquier entorno que no lo tenga.

---

## Preferencias generales:
- Todos los textos visibles en la web deben estar en español y el agente tambien debe comunicarse conmigo en Español.
- Usa todoas las imagenes de stock de "tema-visual-base" para tener algo de imagenes en las plantillas. Luego estas imagenes podran editarse o cambiarse en una sección del dashboard.

---

## Preferencias de diseño para la parte publica:

- Basate en el diseño de la carpeta "tema-visual-base"

---

## Preferencias de diseño para la parte privada:

- Crea un diseño de un dashboard visualmente agradable, sencillo de entender y muy intuitivo para una psicologa, que no son usuarios avanzados de informatica (ten en cuenta todas las funcionalidades e inspirate mucho en la carpeta "dashboard-design" que tienes en la raiz del proyecto, dentro de esa carpeta tienes un prototipo de diseño, puede tener fallos, pero la idea y el concepto es muy similar a lo que necesitamos, hay diferentes pantallas diseñadas para inspirarte en ellas e intentar imitarlas y mejorarlas. En el diseño hay ciertos datos que están mal, como el nombre del cms, algunos textos en ingles, etc, ten criterio y ten muy en cuenta las funcionalidades descritas en este documento)

---


## Preferencias de estilos:

- Colores (cada tema visual puede tener diferentes, el "tema-visual-base" ya tiene los suyos y los del panel de administración los tienes en la carpeta "dashboard-design")
- Uso de medidas en rem, usando un font-size base de 10px
- Uso de HTML5 y CSS3 nativo.
- Uso de buenas practicas de maquetación css y si es necesario usa flexbox y css grid layout.
- Que la webapp sea responsive, tanto en la parte publica, como en el dashboard.

---


## Preferencias de código:
- No mezcles el código css entre los diferentes componentes, tengo bien separado para cada tema visual y para el dashboard. Si puedes tenerlo en una carpeta de css, como hago en la carpeta "tema-visual-base", mucho mejor.
- HTML debe ser semantico.
- La parte publica debe estar completamente optimizada para SEO (a nivel codigo y buenas practicas)
- Usa siempre let o const, y no uses nunca var.
- No uses alert, confirm o prompt, todo el feedback debe ser visual en el dom.
- Toda alerta o ventana modal que aparezca debe tener el mismo estilo que la web.
- No uses innerHTML, todo el contenido debe ser insertado con appendChild o previamente creando un elemento con document.createElement
- Cuidado con olvidar prevener el default en los eventos submit o click.
- Prioriza el codigo legible y mantenible.
- Prioriza que el codigo sea sencillo de entender.
- Si el agente duda, que revise las especificaciones del proyecto y si no que pregunte al usuario.


---

## Estructura de archivos:
- carpeta "tema-visual-base" (es una maquetación web de una de las plantillas o temas visuales de la web)
- carpeta "dashboard-design" (contiene unas imagenes con un diseño provisional para el dashboard)
- CLAUDE.md
- carpeta para el proyecto de laravel (usa la estructura de archivos mas adecuada para proyectos de php y laravel)

---

## Fases del desarrollo:

- Estudia las caracteristicas del proyecto
- Crea la base de datos
- Sigue las fases del desarrollo (especificadas en la seccion de funcionalidades de este fichero CLAUDE.md) y para de trabajar despues de cada fase para poder probar lo que has desarrollado, corregir y mejorar algo si es necesario y poder continuar.
- Si crees que se puede optimizar, indicamelo en el plan de implementación.

---

## Otras consideraciones:

- Guarda el plan de implementación en un fichero plan-implementación.md en la raiz del proyecto.
- Guarda las tareas y su estado en un fichero tareas.md en la raiz del proyecto y cada vez que se cumpla una, modificalo para actualizarlas.
- Guarda cada uno de los prompt nuevos que haga en un fichero prompts.md en la raiz del proyecto (todos ordenados uno detras de otro dentro del fichero), cada vez que yo haga un prompt aparte, guardalo ahí.

- Añadido tras la auditoría del código (ya implementado, decisión F19.8): `project-map.md` sustituye a `tareas.md` como fichero de seguimiento del estado de las tareas (mismo propósito, con más detalle por fase e IDs `F{fase}.{tarea}` enlazados con `plan-implementacion.md`). No se mantienen los dos ficheros por separado para no duplicar el estado y arriesgar que diverjan.

---

## Modo implementación:
- Solo código, minimos comentarios, el codigo ya debe ser autoexplicativo.
- No expliques que hace el código en el chat del agente.
- Responde en español si preguntas, pero en prompts usa Ingles / Español libremente.
- Si hay ambigüedad, asume la decisión más simple que no rompa algo.
