<?php

namespace Tests\Unit\Support;

use App\Support\PaisesTelefono;
use PHPUnit\Framework\TestCase;

class PaisesTelefonoTest extends TestCase
{
    public function test_opciones_devuelve_prefijos_con_signo_mas(): void
    {
        $opciones = PaisesTelefono::opciones();

        $this->assertArrayHasKey('+57', $opciones);
        $this->assertArrayHasKey('+34', $opciones);
    }

    public function test_es_valido_reconoce_prefijos_conocidos(): void
    {
        $this->assertTrue(PaisesTelefono::esValido('+57'));
        $this->assertTrue(PaisesTelefono::esValido('34'));
        $this->assertFalse(PaisesTelefono::esValido('+999'));
        $this->assertFalse(PaisesTelefono::esValido(null));
    }

    public function test_detectar_prefijo_prioriza_el_codigo_mas_largo(): void
    {
        $this->assertSame('593', PaisesTelefono::detectarPrefijo('593991234567'));
        $this->assertSame('57', PaisesTelefono::detectarPrefijo('57600112233'));
        $this->assertSame('1', PaisesTelefono::detectarPrefijo('15551234567'));
        $this->assertNull(PaisesTelefono::detectarPrefijo('9991234567'));
    }
}
