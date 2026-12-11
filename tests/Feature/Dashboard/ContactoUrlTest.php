<?php

namespace Tests\Feature\Dashboard;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactoUrlTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_pagina_de_temas_muestra_la_url_de_contacto_configurada(): void
    {
        config(['agendercms.contacto_url' => 'https://ejemplo-test.com/contacto']);
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('dashboard.temas.index'));

        $response->assertOk();
        $response->assertSee('https://ejemplo-test.com/contacto', false);
        $response->assertDontSee('victorroblesweb.es/contacto');
    }

    public function test_la_url_de_contacto_cambia_si_cambia_el_valor_de_config(): void
    {
        config(['agendercms.contacto_url' => 'https://otro-valor.test/contacto']);
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('dashboard.temas.index'));

        $response->assertOk();
        $response->assertSee('https://otro-valor.test/contacto', false);
        $response->assertDontSee('https://ejemplo-test.com/contacto');
    }
}
