<?php

namespace Tests\Unit;

use App\Support\LegacyCipher;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Requisito a: compatibilidad con las claves de FBUSERSV4.
 *
 * La fuente de verdad es cifrado.pas, extraído del sistema legacy y entregado con el enunciado.
 * Este test lee ese archivo, saca las dos tablas de sustitución (uencriptasimple2 y
 * udesencriptasimple2) y verifica que LegacyCipher se comporte igual, carácter por carácter,
 * en todo el ASCII imprimible (32..126). Si alguien edita el MAP en PHP, este test lo detecta.
 */
class LegacyCipherContraPascalTest extends TestCase
{
    private const PASCAL = __DIR__.'/../Fixtures/legacy/cifrado.pas';

    /** @return array{0: array<string,string>, 1: array<string,string>} [cifrado, descifrado] */
    private static function tablasPascal(): array
    {
        $fuente = file_get_contents(self::PASCAL);
        [$cifra, $descifra] = explode('function udesencriptasimple2', $fuente, 2);

        return [self::extraer($cifra), self::extraer($descifra)];
    }

    /** Extrae las líneas  if S='x' Then T:='y';  de un bloque Pascal. */
    private static function extraer(string $bloque): array
    {
        preg_match_all("/if S='(.)' Then T:='(.)';/i", $bloque, $m, PREG_SET_ORDER);
        $tabla = [];
        foreach ($m as [, $origen, $destino]) {
            $tabla[$origen] = $destino;
        }

        return $tabla;
    }

    public static function asciiImprimible(): array
    {
        $casos = [];
        for ($c = 32; $c <= 126; $c++) {
            $casos['chr '.$c.' «'.chr($c).'»'] = [chr($c)];
        }

        return $casos;
    }

    public function test_el_fixture_pascal_tiene_las_dos_tablas_completas(): void
    {
        [$cifra, $descifra] = self::tablasPascal();

        // '0'..'~' son 79 caracteres; el legacy sustituye todos.
        $this->assertCount(79, $cifra, 'uencriptasimple2 debe tener 79 sustituciones');
        $this->assertCount(79, $descifra, 'udesencriptasimple2 debe tener 79 sustituciones');
    }

    #[DataProvider('asciiImprimible')]
    public function test_encrypt_es_identico_a_uencriptasimple2(string $caracter): void
    {
        [$cifra] = self::tablasPascal();
        $esperado = $cifra[$caracter] ?? $caracter; // en Pascal T:=S si no hay regla

        $this->assertSame($esperado, LegacyCipher::encrypt($caracter));
    }

    #[DataProvider('asciiImprimible')]
    public function test_decrypt_es_identico_a_udesencriptasimple2(string $caracter): void
    {
        [, $descifra] = self::tablasPascal();
        $esperado = $descifra[$caracter] ?? $caracter;

        $this->assertSame($esperado, LegacyCipher::decrypt($caracter));
    }

    public function test_una_clave_completa_se_cifra_como_encriptasimple2(): void
    {
        [$cifra] = self::tablasPascal();
        $clave = 'Almacen#2026 ñ';
        $esperado = implode('', array_map(fn ($c) => $cifra[$c] ?? $c, mb_str_split($clave)));

        $this->assertSame($esperado, LegacyCipher::encrypt($clave));
    }

    public function test_caracteres_fuera_de_la_tabla_no_cambian(): void
    {
        foreach ([' ', '!', '#', '$', '&', '(', ')', '*', '+', ',', '-', '.', '/', 'ñ', 'Ñ', 'á'] as $c) {
            $this->assertSame($c, LegacyCipher::encrypt($c), "«{$c}» no debe cifrarse");
        }
    }

    public function test_cadena_vacia(): void
    {
        $this->assertSame('', LegacyCipher::encrypt(''));
        $this->assertFalse(LegacyCipher::matches('', null));
    }

    public function test_matches_respeta_mayusculas_y_el_largo_maximo_de_clave(): void
    {
        $guardada = LegacyCipher::encrypt('Market2026');            // CLAVE es VARCHAR(18)
        $this->assertTrue(LegacyCipher::matches('Market2026', $guardada));
        $this->assertFalse(LegacyCipher::matches('market2026', $guardada));
        $this->assertFalse(LegacyCipher::matches('Market2026 ', $guardada));
        $this->assertLessThanOrEqual(18, strlen(LegacyCipher::encrypt('123456789012345678')));
    }
}
