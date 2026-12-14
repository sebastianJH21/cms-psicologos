<?php

namespace Tests\Unit\Support;

use App\Support\PhoneHelper;
use PHPUnit\Framework\TestCase;

class PhoneHelperTest extends TestCase
{
    public function test_quita_espacios_y_separadores(): void
    {
        $this->assertSame('600112233', PhoneHelper::normalize(' 600 11 22 33 '));
        $this->assertSame('600112233', PhoneHelper::normalize('600-11-22-33'));
        $this->assertSame('600112233', PhoneHelper::normalize('(600) 11.22.33'));
    }

    public function test_conserva_el_prefijo_internacional(): void
    {
        $this->assertSame('+34600112233', PhoneHelper::normalize('+34 600 11 22 33'));
    }

    public function test_devuelve_null_si_no_quedan_digitos(): void
    {
        $this->assertNull(PhoneHelper::normalize(''));
        $this->assertNull(PhoneHelper::normalize('   '));
        $this->assertNull(PhoneHelper::normalize(null));
        $this->assertNull(PhoneHelper::normalize('++--'));
    }

    public function test_solo_digitos_quita_el_signo_mas_y_separadores(): void
    {
        $this->assertSame('57600112233', PhoneHelper::soloDigitos('+57 600 11 22 33'));
        $this->assertSame('600112233', PhoneHelper::soloDigitos('600-11-22-33'));
        $this->assertNull(PhoneHelper::soloDigitos(''));
        $this->assertNull(PhoneHelper::soloDigitos(null));
    }

    public function test_combinar_prefijo_concatena_solo_digitos(): void
    {
        $this->assertSame('57600112233', PhoneHelper::combinarPrefijo('+57', '600 11 22 33'));
        $this->assertSame('600112233', PhoneHelper::combinarPrefijo(null, '600112233'));
        $this->assertNull(PhoneHelper::combinarPrefijo('+57', ''));
    }

    public function test_formatear_agrupa_el_numero_con_el_prefijo_detectado(): void
    {
        $this->assertSame('+57 600 112 233', PhoneHelper::formatear('57600112233'));
        $this->assertSame('+34 600 112 233', PhoneHelper::formatear('34600112233'));
        $this->assertSame('—', PhoneHelper::formatear(null));
    }
}
