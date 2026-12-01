<?php

namespace Tests\Feature\Seguridad;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route as RouteFacade;
use Tests\TestCase;

class PanelRutasProtegidasTest extends TestCase
{
    use RefreshDatabase;

    /** Valores que satisfacen los `where()` de ciertos parámetros de ruta. */
    private const VALORES_PARAMETRO = [
        'seccion' => 'hero',
    ];

    /** @return list<array{string, string}> pares [metodo, uri] */
    private function rutasDelPanel(): array
    {
        $llamadas = [];
        foreach (RouteFacade::getRoutes() as $route) {
            if (!str_starts_with($route->uri(), 'panel-psicologa')) {
                continue;
            }

            $uri = '/' . preg_replace_callback('/\{(\w+?)\??\}/', function (array $m) {
                return self::VALORES_PARAMETRO[$m[1]] ?? '1';
            }, $route->uri());

            foreach ($route->methods() as $metodo) {
                if (in_array($metodo, ['HEAD', 'OPTIONS'], true)) {
                    continue;
                }
                $llamadas[] = [$metodo, $uri];
            }
        }

        $this->assertNotEmpty($llamadas, 'No se ha encontrado ninguna ruta bajo /panel-psicologa.');

        return $llamadas;
    }

    public function test_ninguna_ruta_del_panel_es_accesible_sin_sesion(): void
    {
        foreach ($this->rutasDelPanel() as [$metodo, $uri]) {
            $response = $this->call($metodo, $uri);

            $response->assertRedirect('/acceso-psicologa');
            $this->assertGuest();
        }
    }
}
