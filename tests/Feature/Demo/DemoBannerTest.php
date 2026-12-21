<?php

namespace Tests\Feature\Demo;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoBannerTest extends TestCase
{
    use RefreshDatabase;

    public function test_sin_app_demo_no_hay_noindex_ni_franja(): void
    {
        config(['app.demo' => false]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertDontSee('noindex', false);
        $response->assertDontSee('Sitio de demostración', false);
    }

    public function test_con_app_demo_hay_noindex_y_franja(): void
    {
        config(['app.demo' => true, 'app.demo_ocultar_franja' => false]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('noindex, nofollow', false);
        $response->assertSee('Sitio de demostración', false);
    }

    public function test_ocultar_franja_mantiene_noindex_sin_mostrar_la_franja(): void
    {
        config(['app.demo' => true, 'app.demo_ocultar_franja' => true]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('noindex, nofollow', false);
        $response->assertDontSee('Sitio de demostración', false);
    }
}
