<?php

namespace Tests\Feature\Seguridad;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route as RouteFacade;
use Tests\TestCase;

class AsistenteInstalacionBloqueadoTest extends TestCase
{
    use RefreshDatabase;

    /** @return list<array{string, string}> pares [metodo, uri] */
    private function rutasDelAsistente(): array
    {
        $llamadas = [];
        foreach (RouteFacade::getRoutes() as $route) {
            if (!str_starts_with((string) $route->getName(), 'install.')
                || $route->getName() === 'install.completed') {
                continue;
            }

            $uri = '/' . preg_replace('/\{(\w+?)\??\}/', '1', $route->uri());

            foreach ($route->methods() as $metodo) {
                if (in_array($metodo, ['HEAD', 'OPTIONS'], true)) {
                    continue;
                }
                $llamadas[] = [$metodo, $uri];
            }
        }

        $this->assertNotEmpty($llamadas, 'No se ha encontrado ninguna ruta install.*.');

        return $llamadas;
    }

    public function test_el_asistente_no_es_accesible_con_la_app_ya_instalada(): void
    {
        foreach ($this->rutasDelAsistente() as [$metodo, $uri]) {
            $response = $this->call($metodo, $uri);

            $response->assertRedirect('/');
        }
    }
}
