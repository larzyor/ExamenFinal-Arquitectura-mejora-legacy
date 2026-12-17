<?php

namespace Tests\Unit;

use App\Services\Almacen\LineasTraslado;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Requisitos c y d: un TRASLADO hecho por la web debe grabar en REGISTRO lo mismo que el legacy.
 * Referencia independiente: tests/Fixtures/legacy/traslados.json (= traslados.xlsx del enunciado, DUAL 642955).
 *
 * Cada columna de cada línea es un caso aparte, para que el reporte diga exactamente qué no coincide.
 */
class TrasladosCompatibilidadLegacyTest extends TestCase
{
    private static function fixture(): array
    {
        return json_decode(file_get_contents(__DIR__.'/../Fixtures/legacy/traslados.json'), true, flags: JSON_THROW_ON_ERROR);
    }

    /** Las 3 líneas que arma la web con los mismos datos del Excel. */
    private static function lineasWeb(): array
    {
        $f = self::fixture();
        $c = $f['_cabecera'];

        return LineasTraslado::construir(
            $f['_origen'],
            $f['_destino'],
            $c['cantidad'],
            $c['primer_noreg'],
            $c['usuario'],
            Carbon::parse($c['fecha']),
            ['turno' => $c['turno'], 'tipo_sesion' => $c['tipo_sesion'], 'igv' => $c['igv']],
        );
    }

    public static function campos(): array
    {
        $casos = [];
        foreach (['1-origen' => 0, '2-destino' => 1, '3-diferencia' => 2] as $nombre => $i) {
            foreach (array_keys(self::fixture()['lineas'][$i]) as $campo) {
                $casos["$nombre $campo"] = [$i, $campo];
            }
        }

        return $casos;
    }

    #[DataProvider('campos')]
    public function test_columna_igual_al_legacy(int $linea, string $campo): void
    {
        $esperado = self::fixture()['lineas'][$linea][$campo];
        $obtenido = self::lineasWeb()[$linea][$campo] ?? null; // columna no enviada = NULL en la base

        if ($esperado === '') {
            $this->assertTrue($obtenido === null || $obtenido === '', "$campo: el legacy lo deja vacío y la web envía ".var_export($obtenido, true));
        } elseif (is_int($esperado) || is_float($esperado)) {
            $this->assertNotNull($obtenido, "$campo: el legacy graba $esperado y la web no lo envía");
            $this->assertEqualsWithDelta((float) $esperado, (float) $obtenido, 0.000001, "$campo distinto al legacy");
        } else {
            $this->assertSame($esperado, $obtenido, "$campo distinto al legacy");
        }
    }

    public function test_la_web_no_envia_columnas_que_el_legacy_no_tiene(): void
    {
        $permitidas = array_keys(self::fixture()['lineas'][0]);
        foreach (self::lineasWeb() as $i => $linea) {
            $this->assertSame([], array_values(array_diff(array_keys($linea), $permitidas)), "línea $i envía columnas extra");
            $this->assertArrayNotHasKey('FECHADETALLE', $linea, 'COMPUTED BY: no se inserta');
            $this->assertArrayNotHasKey('UNIDADPRODUCTO', $linea, 'COMPUTED BY: no se inserta');
        }
    }

    public function test_dual_es_el_noreg_de_la_primera_linea_y_los_noreg_son_consecutivos(): void
    {
        [$a, $b, $c] = self::lineasWeb();
        $this->assertSame($a['NOREG'], $a['DUAL'], 'En traslados el DUAL = NOREG de la primera línea (distinto a salidas)');
        $this->assertSame([$a['DUAL'], $a['DUAL']], [$b['DUAL'], $c['DUAL']]);
        $this->assertSame([$a['NOREG'] + 1, $a['NOREG'] + 2], [$b['NOREG'], $c['NOREG']]);
    }

    public function test_el_asiento_suma_cero_y_el_stock_se_conserva(): void
    {
        [$a, $b, $c] = self::lineasWeb();
        $this->assertSame(0, bccomp(bcadd(bcadd($a['MONTO'], $b['MONTO'], 6), $c['MONTO'], 6), '0', 6), 'MONTO por DUAL debe sumar 0');
        $this->assertSame(0, bccomp(bcadd($a['CANTIDAD'], $b['CANTIDAD'], 6), '0', 6), 'lo que sale del origen entra al destino');
        $this->assertNull($c['CANTIDAD'], 'la línea Dif. no mueve stock');
    }

    /**
     * El corte a 64 solo está probado en salidas (línea "Stock ..." de salidas.xlsx). En traslados.xlsx
     * todas las líneas son cortas, así que aquí solo se exige no pasar el largo de la columna (VARCHAR 250).
     */
    public function test_detalle_no_pasa_el_largo_de_la_columna_con_nombres_largos(): void
    {
        $f = self::fixture();
        $origen = ['DETALLE' => str_repeat('Producto de origen con nombre largo ', 3)] + $f['_origen'];
        $destino = ['DETALLE' => str_repeat('Producto de destino con nombre largo ', 3)] + $f['_destino'];
        $lineas = LineasTraslado::construir($origen, $destino, '1', 1, 'SYSDBA', Carbon::parse('2026-12-16'), ['turno' => 0, 'tipo_sesion' => 30, 'igv' => '0.18']);

        foreach ($lineas as $l) {
            $this->assertLessThanOrEqual(250, mb_strlen($l['DETALLE']), $l['DETALLE']);
        }
    }
}
