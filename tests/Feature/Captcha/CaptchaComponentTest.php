<?php

namespace Tests\Feature\Captcha;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CaptchaComponentTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_widget_no_usa_la_clase_de_auto_render_de_turnstile(): void
    {
        config([
            'captcha.enabled' => true,
            'captcha.site_key' => 'test-site-key',
            'captcha.secret_key' => 'test-secret-key',
        ]);

        $html = (string) view('components.captcha')->render();

        $this->assertStringNotContainsString('class="cf-turnstile"', $html);
        $this->assertStringContainsString('captcha-widget', $html);
    }
}
