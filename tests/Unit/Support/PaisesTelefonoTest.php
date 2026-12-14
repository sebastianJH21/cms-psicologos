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

    public function test_opciones_detalladas_incluye_codigo_valor_nombre_e_iso_para_cada_pais(): void
    {
        $detalle = PaisesTelefono::opcionesDetalladas();

        $this->assertCount(10, $detalle);

        $colombia = array_values(array_filter($detalle, fn ($op) => $op['valor'] === '+57'))[0];
        $this->assertSame('57', $colombia['codigo']);
        $this->assertSame('Colombia', $colombia['nombre']);
        $this->assertSame('co', $colombia['iso']);
    }

    public function test_opciones_detalladas_tiene_un_iso_distinto_para_cada_pais(): void
    {
        $isos = array_column(PaisesTelefono::opcionesDetalladas(), 'iso');

        $this->assertCount(count($isos), array_unique($isos));
        foreach ($isos as $iso) {
            $this->assertMatchesRegularExpression('/^[a-z]{2}$/', $iso);
        }
    }
}
