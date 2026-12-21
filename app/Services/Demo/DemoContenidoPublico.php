<?php

namespace App\Services\Demo;

use App\Models\Articulo;
use App\Models\CategoriaBlog;
use App\Models\Faq;
use App\Models\PlanPrecio;
use App\Models\Profile;
use App\Models\Servicio;
use App\Models\Setting;
use App\Models\Terapia;
use App\Models\User;
use App\Services\ThemeManager;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Perfil, usuario, ajustes y contenido público (servicios, especialidades,
 * planes, FAQ y blog) de la instalación de demostración.
 */
class DemoContenidoPublico
{
    public function __construct(private ThemeManager $temas)
    {
    }

    public function sembrarUsuarioYPerfil(string $password): void
    {
        $usuario = User::query()->first() ?? new User();
        $usuario->fill([
            'nombre' => 'Sebastian',
            'apellidos' => 'Jimenez',
            'email' => 'sebastian.jimenez@example.com',
            'telefono' => '573000000000',
        ]);
        $usuario->theme_preference = $usuario->theme_preference ?: 'light';
        $usuario->primary_color = $usuario->primary_color ?: '#b86945';
        $usuario->password = $password;
        $usuario->save();

        $perfil = Profile::singleton();
        $perfil->fill([
            'slogan' => 'Acompañamiento psicológico cercano y profesional',
            'telefono_publico' => '573000000000',
            'email_publico' => 'citas@example.com',
            'numero_colegiado' => 'DEMO-0000',
            'sobre_mi' => $this->sobreMiHtml(),
            'direccion' => 'Carrera 43A # 14-27, El Poblado, Medellín, Antioquia, Colombia',
            'lat' => 6.2088,
            'lng' => -75.5679,
        ]);

        if (!$perfil->foto_path || !Storage::disk('public')->exists($perfil->foto_path)) {
            $perfil->foto_path = $this->copiarImagenStock('psicologa.jpg', 'demo/profile/foto.jpg');
        }
        $perfil->save();
    }

    public function sembrarAjustes(): void
    {
        foreach ([
            'features.blog_enabled' => true,
            'features.reservas_enabled' => true,
            'features.faq_enabled' => true,
            'features.servicios_enabled' => true,
            'features.sobre_mi_enabled' => true,
        ] as $clave => $valor) {
            Setting::set($clave, $valor, 'features');
        }

        Setting::set('general.zona_horaria', 'America/Bogota', 'general');
        Setting::set('telefono.prefijo_pais_defecto', '57', 'telefono');

        foreach ([
            'facebook' => 'https://facebook.com/sebastianjimenezpsicologia',
            'instagram' => 'https://instagram.com/sebastianjimenez.psicologia',
            'tiktok' => 'https://tiktok.com/@sebastianjimenez.psico',
            'linkedin' => '',
            'twitter' => '',
            'youtube' => '',
            'whatsapp' => '',
        ] as $red => $url) {
            Setting::set("social.{$red}", $url, 'social');
        }

        Setting::set('branding.logo_icon', 'fa-leaf', 'branding');
        Setting::set('branding.logo_path', null, 'branding');

        $this->temas->activate('tema-warm', 'landing');

        foreach ([
            'disponibilidad.duracion_sesion_presencial_min' => 50,
            'disponibilidad.duracion_sesion_online_min' => 50,
            'disponibilidad.hora_apertura_manana' => '08:00:00',
            'disponibilidad.hora_cierre_manana' => '12:00:00',
            'disponibilidad.hora_apertura_tarde' => '14:00:00',
            'disponibilidad.hora_cierre_tarde' => '18:00:00',
            'disponibilidad.modo_vacaciones' => false,
            'disponibilidad.mensaje_vacaciones' => '',
            'disponibilidad.descanso_activo_presencial' => true,
            'disponibilidad.descanso_min_presencial' => 10,
            'disponibilidad.descanso_activo_online' => true,
            'disponibilidad.descanso_min_online' => 10,
            'disponibilidad.dias_adelante' => 60,
        ] as $clave => $valor) {
            Setting::set($clave, $valor, 'disponibilidad');
        }
    }

    public function sembrarServiciosTerapiasPlanesFaqs(): void
    {
        $servicios = [
            ['Terapia individual', 'Sesiones personalizadas para adultos, presenciales u online.', 'fa-user'],
            ['Terapia de pareja', 'Acompañamiento para mejorar la comunicación y resolver conflictos.', 'fa-people-arrows'],
            ['Terapia familiar', 'Espacio para trabajar dinámicas y conflictos en familia.', 'fa-people-roof'],
            ['Acompañamiento online', 'Atención profesional por videollamada, desde cualquier ciudad de Colombia.', 'fa-laptop'],
            ['Evaluación psicológica', 'Valoración inicial para orientar el proceso terapéutico.', 'fa-clipboard-list'],
            ['Talleres de bienestar', 'Espacios grupales de manejo del estrés y mindfulness.', 'fa-spa'],
        ];
        foreach ($servicios as $i => [$titulo, $descripcion, $icono]) {
            Servicio::create([
                'titulo' => $titulo, 'descripcion' => $descripcion, 'icono' => $icono,
                'orden' => $i, 'activo' => true, 'es_demo' => true,
            ]);
        }

        $terapias = [
            ['Ansiedad y estrés', 'fa-head-side-virus'],
            ['Depresión', 'fa-cloud-rain'],
            ['Autoestima y desarrollo personal', 'fa-star'],
            ['Duelo y pérdida', 'fa-dove'],
            ['Trastornos del sueño', 'fa-moon'],
            ['Habilidades sociales', 'fa-comments'],
        ];
        foreach ($terapias as $i => [$titulo, $icono]) {
            Terapia::create([
                'titulo' => $titulo, 'icono' => $icono,
                'descripcion' => 'Abordaje profesional con técnicas validadas científicamente para mejorar el bienestar emocional del paciente.',
                'orden' => $i, 'activo' => true, 'es_demo' => true,
            ]);
        }

        PlanPrecio::create(['tipo' => 'presencial', 'nombre' => 'Consulta presencial', 'descripcion' => 'Sesión individual en consultorio, El Poblado, Medellín.', 'precio' => 120000, 'duracion_min' => 50, 'orden' => 0, 'es_demo' => true]);
        PlanPrecio::create(['tipo' => 'online', 'nombre' => 'Consulta online', 'descripcion' => 'Sesión individual por videollamada.', 'precio' => 100000, 'duracion_min' => 50, 'orden' => 1, 'es_demo' => true]);

        $faqs = [
            ['¿Cuánto dura una sesión?', 'Las sesiones tienen una duración de 50 minutos, tanto presenciales como online.'],
            ['¿Puedo elegir entre presencial y online?', 'Sí, puedes reservar la modalidad que prefieras según la disponibilidad.'],
            ['¿Cuál es el valor de la consulta?', 'La consulta presencial tiene un valor de $120.000 COP y la online de $100.000 COP.'],
            ['¿Cómo puedo reservar una cita?', 'Puedes hacerlo directamente desde la sección "Pide tu cita" de esta web.'],
            ['¿Cómo se maneja la confidencialidad?', 'Todo lo compartido en consulta está protegido por el secreto profesional.'],
            ['¿Atienden pacientes de otras ciudades?', 'Sí, la modalidad online permite atender pacientes en cualquier ciudad de Colombia.'],
            ['¿Puedo cancelar o reprogramar mi cita?', 'Sí, puedes escribir por WhatsApp para reprogramar con la mayor antelación posible.'],
            ['¿Cuántas sesiones voy a necesitar?', 'Depende de cada proceso; se evalúa junto contigo en las primeras sesiones.'],
        ];
        foreach ($faqs as $i => [$pregunta, $respuesta]) {
            Faq::create(['pregunta' => $pregunta, 'respuesta' => $respuesta, 'orden' => $i, 'activa' => true, 'es_demo' => true]);
        }
    }

    public function sembrarBlog(): void
    {
        $categorias = [];
        foreach (['Ansiedad', 'Autoestima', 'Relaciones de pareja', 'Mindfulness', 'Duelo', 'Bienestar laboral'] as $i => $nombre) {
            $categorias[] = CategoriaBlog::create([
                'nombre' => $nombre, 'slug' => Str::slug($nombre),
                'descripcion' => "Artículos sobre {$nombre}.", 'orden' => $i, 'es_demo' => true,
            ]);
        }

        $articulos = [
            ['Cómo reconocer los primeros síntomas de la ansiedad', 'blog1.jpg'],
            ['Construir una autoestima sana, paso a paso', 'blog2.jpg'],
            ['Comunicación asertiva en la pareja', 'blog3.jpg'],
            ['Mindfulness: una herramienta para el día a día', 'terapia1.jpg'],
            ['Cómo acompañar un proceso de duelo', 'terapia2.jpg'],
            ['Estrés laboral: señales de alerta y qué hacer', 'terapia3.jpg'],
            ['Hábitos sencillos para cuidar tu salud mental', 'casos1.jpg'],
        ];

        foreach ($articulos as $i => [$titulo, $imagen]) {
            $categoria = $categorias[$i % count($categorias)];
            $slug = Str::slug($titulo);
            $ruta = $this->copiarImagenStock($imagen, "demo/articulos/{$slug}.jpg");

            Articulo::create([
                'categoria_id' => $categoria->id,
                'titulo' => $titulo,
                'slug' => $slug,
                'extracto' => "Reflexiones prácticas sobre {$titulo}.",
                'contenido' => "<p>{$titulo}.</p><p>En este artículo compartimos algunas ideas prácticas, basadas en la psicología basada en evidencia, para acompañarte en este tema.</p><p>Si sientes que necesitas apoyo profesional, no dudes en agendar una primera sesión.</p>",
                'imagen_path' => $ruta,
                'estado' => 'publicado',
                'published_at' => now()->subDays(random_int(2, 300)),
                'meta_title' => $titulo,
                'meta_description' => "Lee sobre {$titulo} en el blog.",
                'es_demo' => true,
            ]);
        }
    }

    private function sobreMiHtml(): string
    {
        return '<p>Soy Sebastian Jimenez, psicólogo con un enfoque cálido y basado en evidencia. '
            . 'Acompaño procesos de ansiedad, autoestima, pareja y duelo, de forma presencial en Medellín '
            . 'y online para toda Colombia.</p><p>Mi objetivo es que cada persona encuentre un espacio '
            . 'seguro para comprenderse y avanzar hacia su bienestar.</p>';
    }

    private function copiarImagenStock(string $archivoOrigen, string $destino): string
    {
        $origen = base_path("themes/tema-base/assets/img/{$archivoOrigen}");
        Storage::disk('public')->put($destino, File::get($origen));

        return $destino;
    }
}
