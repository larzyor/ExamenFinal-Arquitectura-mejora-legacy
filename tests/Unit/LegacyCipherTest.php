<?php

namespace Tests\Unit;

use App\Support\LegacyCipher;
use PHPUnit\Framework\TestCase;

class LegacyCipherTest extends TestCase
{
    public function test_vector_conocido_del_sistema_legacy(): void
    {
        $this->assertSame('M?6E/;', LegacyCipher::encrypt('0Aa~;n'));
        $this->assertSame('?_:NjyJ^', LegacyCipher::encrypt('Abcd1234'));
    }

    public function test_ida_y_vuelta_de_una_clave_normal(): void
    {
        $this->assertSame('Almacen2026', LegacyCipher::decrypt(LegacyCipher::encrypt('Almacen2026')));
    }

    public function test_matches_ignora_espacios_a_la_derecha_del_campo_char(): void
    {
        $guardada = str_pad(LegacyCipher::encrypt('Abcd1234'), 20);
        $this->assertTrue(LegacyCipher::matches('Abcd1234', $guardada));
        $this->assertFalse(LegacyCipher::matches('abcd1234', $guardada));
        $this->assertFalse(LegacyCipher::matches('Abcd1234', null));
    }
}
