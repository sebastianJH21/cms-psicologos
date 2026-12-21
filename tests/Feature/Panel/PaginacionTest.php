<?php

namespace Tests\Feature\Panel;

use App\Models\Articulo;
use App\Models\CategoriaBlog;
use App\Models\Cita;
use App\Models\Faq;
use App\Models\Historia;
use App\Models\Paciente;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaginacionTest extends TestCase
{
    use RefreshDatabase;

    private function paciente(array $extra = []): Paciente
    {
        static $n = 0;
        $n++;

        return Paciente::create(array_merge([
            'nombre' => 'Paciente',
            'apellidos' => 'Número ' . $n,
            'telefono' => '60000000' . str_pad((string) $n, 2, '0', STR_PAD_LEFT),
            'origen' => 'manual',
        ], $extra));
    }

    private function cita(array $extra = []): Cita
    {
        static $n = 0;
        $n++;
        $inicio = Carbon::now()->addDays($n);

        return Cita::create(array_merge([
            'nombre_provisional' => 'Cita ' . $n,
            'telefono_provisional' => '70000000' . str_pad((string) $n, 2, '0', STR_PAD_LEFT),
            'modalidad' => 'presencial',
            'fecha_inicio' => $inicio,
            'fecha_fin' => $inicio->copy()->addMinutes(50),
            'estado' => 'confirmada',
        ], $extra));
    }

    public function test_citas_pagina_2_conserva_el_filtro_de_modalidad(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 12; $i++) {
            $this->cita(['modalidad' => 'online']);
        }
        for ($i = 0; $i < 3; $i++) {
            $this->cita(['modalidad' => 'presencial']);
        }

        $pagina2 = $this->actingAs($user)->get(route('dashboard.citas.index', [
            'modalidad' => 'online',
            'page' => 2,
        ]));

        $pagina2->assertOk();
        $citas = $pagina2->viewData('citas');
        $this->assertSame(12, $citas->total());
        $this->assertSame(2, $citas->currentPage());
        $this->assertTrue($citas->every(fn ($c) => $c->modalidad === 'online'));
    }

    public function test_citas_cambio_de_tamano_conserva_filtros(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 12; $i++) {
            $this->cita(['modalidad' => 'online']);
        }
        for ($i = 0; $i < 3; $i++) {
            $this->cita(['modalidad' => 'presencial']);
        }

        $res = $this->actingAs($user)->get(route('dashboard.citas.index', [
            'modalidad' => 'online',
            'por_pagina' => 25,
        ]));

        $res->assertOk();
        $citas = $res->viewData('citas');
        $this->assertSame(25, $citas->perPage());
        $this->assertSame(12, $citas->total());
        $this->assertTrue($citas->every(fn ($c) => $c->modalidad === 'online'));
    }

    public function test_citas_tamano_fuera_de_lista_blanca_se_ignora(): void
    {
        $user = User::factory()->create();
        $this->cita();

        $res = $this->actingAs($user)->get(route('dashboard.citas.index', ['por_pagina' => 999]));

        $res->assertOk();
        $this->assertSame(10, $res->viewData('citas')->perPage());
    }

    public function test_citas_con_una_sola_pagina_no_muestra_botones_de_numero(): void
    {
        $user = User::factory()->create();
        $this->cita();
        $this->cita();

        $res = $this->actingAs($user)->get(route('dashboard.citas.index'));

        $res->assertOk();
        $res->assertSee('Mostrando 1', false);
        $res->assertSee('paginador__tamano', false);
        $res->assertDontSee('paginador__lista', false);
    }

    public function test_citas_ajax_conserva_filtros_en_la_pagina_2(): void
    {
        $user = User::factory()->create();
        for ($i = 0; $i < 12; $i++) {
            $this->cita(['modalidad' => 'online']);
        }

        $res = $this->actingAs($user)->get(route('dashboard.citas.index', [
            'modalidad' => 'online',
            'page' => 2,
        ]), ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json']);

        $res->assertOk();
        $html = $res->json('html');
        $this->assertStringContainsString('modalidad=online', $html);
        $this->assertStringContainsString('page=1', $html);
    }

    public function test_pacientes_pagina_2_conserva_la_busqueda(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 12; $i++) {
            $this->paciente(['nombre' => 'Coincide']);
        }
        $this->paciente(['nombre' => 'Otro']);

        $res = $this->actingAs($user)->get(route('dashboard.pacientes.index', [
            'q' => 'Coincide',
            'page' => 2,
        ]));

        $res->assertOk();
        $pacientes = $res->viewData('pacientes');
        $this->assertSame(12, $pacientes->total());
        $this->assertTrue($pacientes->every(fn ($p) => $p->nombre === 'Coincide'));
    }

    public function test_pacientes_tamano_fuera_de_lista_blanca_se_ignora(): void
    {
        $user = User::factory()->create();
        $this->paciente();

        $res = $this->actingAs($user)->get(route('dashboard.pacientes.index', ['por_pagina' => 7]));

        $res->assertOk();
        $this->assertSame(10, $res->viewData('pacientes')->perPage());
    }

    public function test_historias_pagina_2_devuelve_las_filas_correctas(): void
    {
        $user = User::factory()->create();
        $paciente = $this->paciente();

        for ($i = 0; $i < 12; $i++) {
            Historia::create([
                'paciente_id' => $paciente->id,
                'fecha_sesion' => Carbon::now()->subDays($i),
                'contenido' => 'Sesión ' . $i,
            ]);
        }

        $res = $this->actingAs($user)->get(route('dashboard.historias.index', ['page' => 2]));

        $res->assertOk();
        $historias = $res->viewData('historias');
        $this->assertSame(12, $historias->total());
        $this->assertSame(2, $historias->currentPage());
    }

    public function test_blog_articulos_tamano_fuera_de_lista_blanca_se_ignora(): void
    {
        $user = User::factory()->create();
        Articulo::create(['titulo' => 'Uno', 'slug' => 'uno', 'contenido' => 'Contenido', 'estado' => 'borrador']);

        $res = $this->actingAs($user)->get(route('dashboard.blog.articulos.index', ['por_pagina' => 999]));

        $res->assertOk();
        $this->assertSame(10, $res->viewData('articulos')->perPage());
    }

    public function test_blog_categorias_pagina_2_devuelve_las_filas_correctas(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 22; $i++) {
            CategoriaBlog::create(['nombre' => 'Categoría ' . $i, 'slug' => 'categoria-' . $i, 'orden' => $i]);
        }

        $res = $this->actingAs($user)->get(route('dashboard.blog.categorias.index', ['page' => 2]));

        $res->assertOk();
        $categorias = $res->viewData('categorias');
        $this->assertSame(22, $categorias->total());
        $this->assertSame(2, $categorias->currentPage());
    }

    public function test_notificaciones_nuevas_se_paginan_y_respetan_el_tamano(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 12; $i++) {
            $this->cita(['origen' => 'publica']);
        }

        $res = $this->actingAs($user)->get(route('dashboard.notificaciones.index', ['por_pagina' => 25]));

        $res->assertOk();
        $nuevas = $res->viewData('nuevas');
        $this->assertSame(12, $nuevas->total());
        $this->assertSame(25, $nuevas->perPage());
    }

    public function test_buscador_pagina_cada_seccion_de_forma_independiente(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 12; $i++) {
            $this->paciente(['nombre' => 'Coincidencia']);
        }
        Faq::create(['pregunta' => '¿Algo distinto?', 'respuesta' => 'Sin relación', 'orden' => 1]);

        $res = $this->actingAs($user)->get(route('dashboard.buscador.index', [
            'q' => 'Coincidencia',
            'pagina_pacientes' => 2,
        ]));

        $res->assertOk();
        $resultados = $res->viewData('resultados');
        $this->assertSame(12, $resultados['pacientes']->total());
        $this->assertSame(2, $resultados['pacientes']->currentPage());
        $this->assertSame(0, $resultados['faqs']->total());
    }
}
