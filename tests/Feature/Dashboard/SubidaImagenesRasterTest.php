<?php

namespace Tests\Feature\Dashboard;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SubidaImagenesRasterTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_logo_rechaza_una_imagen_svg(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $svg = UploadedFile::fake()->createWithContent(
            'logo.svg',
            '<?xml version="1.0"?><svg xmlns="http://www.w3.org/2000/svg"></svg>'
        );

        $response = $this->actingAs($user)->put(route('dashboard.logo.update'), [
            'modo_logo' => 'imagen',
            'logo_image' => $svg,
        ]);

        $response->assertSessionHasErrors('logo_image');
    }

    public function test_el_logo_acepta_una_imagen_png(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $png = UploadedFile::fake()->image('logo.png', 10, 10);

        $response = $this->actingAs($user)->put(route('dashboard.logo.update'), [
            'modo_logo' => 'imagen',
            'logo_image' => $png,
        ]);

        $response->assertSessionDoesntHaveErrors('logo_image');
        $response->assertRedirect();
    }

    public function test_la_subida_de_imagen_del_editor_jodit_rechaza_svg(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $svg = UploadedFile::fake()->createWithContent(
            'inline.svg',
            '<?xml version="1.0"?><svg xmlns="http://www.w3.org/2000/svg"></svg>'
        );

        $response = $this->actingAs($user)->postJson(route('dashboard.blog.upload-imagen'), [
            'files' => [$svg],
        ]);

        $response->assertStatus(422);
    }

    public function test_la_subida_de_imagen_del_editor_jodit_acepta_png(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $png = UploadedFile::fake()->image('inline.png', 10, 10);

        $response = $this->actingAs($user)->postJson(route('dashboard.blog.upload-imagen'), [
            'files' => [$png],
        ]);

        $response->assertOk();
        $response->assertJson(['success' => true]);
    }
}
