<?php

namespace Tests\Unit;

use App\Services\Almacen\LineasTraslado;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

/**
 * Las tres líneas de un traslado, comparadas con la muestra real del legacy (traslados.xlsx, DUAL 642955).
 */
class LineasTrasladoTest extends TestCase
{
    private const ORIGEN = ['LINK' => '2080100000053', 'DETALLE' => 'Ajinomen Gallina 50g', 'UNIDAD' => 'NIU', 'PC' => '3.400000', 'PU' => '4.500000'];

    private const DESTINO = ['LINK' => '2080100000054', 'DETALLE' => 'Ajinomen Gallina Picante 50g', 'UNIDAD' => 'NIU', 'PC' => '9.990000', 'PU' => '9.990000'];

    private function lineas(string $cantidad = '2', array $origen = [], array $destino = []): array
    {
        return LineasTraslado::construir(
            $origen + self::ORIGEN, $destino + self::DESTINO, $cantidad, 642955, 'SYSDBA', Carbon::parse('2026-12-16'),
            ['tipo_sesion' => 30, 'turno' => 0, 'igv' => '0.18'],
        );
    }

    public function test_identicas_a_la_muestra_del_legacy(): void
    {
        $comunes = [
            'FECHA' => '2026-12-16',
            'CALCULO' => null,
            'CANCELADO' => 0,
            'RESTO' => 0,
            'TURNO' => 0,
            'TIPO_SESION' => 30,
            'TIPOOPERACION' => null,
            'NICK' => 'SYSDBA',
            'CODIGO_VENDEDOR' => '',
            'RESPONSABLE' => '',
            'NUMOP' => '',
            'DUAL' => 642955,
            // Costo y precio del origen, aunque el destino tenga otros.
            'PC' => '3.400000',
            'PV' => '3.400000',
            'PU' => '4.500000',
            'PU_OR' => '4.500000',
            'ITEM' => 0,
            'ESPRODUCTO' => 1,
        ];

        $esperadas = [
            $comunes + [
                'NOREG' => 642955,
                'ULINK' => '2080100000053',
                'DETALLE' => 'TRASLADO A Ajinomen Gallina Picante 50g',
                'UNIDAD' => 'NIU',
                'PRODUCTO' => null,
                'CANTIDAD' => '-2.000000',
                'MONTO' => '-6.800000',
                'SUBTOTAL' => '-6.800000',
                'IGV' => '0.180000',
            ],
            $comunes + [
                'NOREG' => 642956,
                'ULINK' => '2080100000054',
                'DETALLE' => 'TRASLADO DE Ajinomen Gallina 50g',
                'UNIDAD' => 'NIU',
                'PRODUCTO' => null,
                'CANTIDAD' => '2.000000',
                'MONTO' => '6.800000',
                'SUBTOTAL' => '6.800000',
                'IGV' => '0.180000',
            ],
            $comunes + [
                'NOREG' => 642957,
                'ULINK' => '2080100000054',
                'DETALLE' => 'Dif. por traslado de productos 2080100000053 a 2080100000054',
                'UNIDAD' => '',
                'PRODUCTO' => null,
                'CANTIDAD' => null,
                'MONTO' => '0.000000',
                'SUBTOTAL' => '0.000000',
                'IGV' => null,
            ],
        ];

        // Se comparan todas las columnas: no puede sobrar ni faltar ninguna (tampoco las COMPUTED BY).
        $lineas = $this->lineas();
        $this->assertCount(3, $lineas);
        foreach ($esperadas as $i => $esperada) {
            ksort($esperada);
            ksort($lineas[$i]);
            $this->assertSame($esperada, $lineas[$i]);
        }
    }

    public function test_suma_cero_con_decimales(): void
    {
        $lineas = $this->lineas('2.5', ['PC' => '3.333333']);

        $this->assertSame('-8.333332', $lineas[0]['MONTO']);
        $this->assertSame('0.000000', array_reduce($lineas, fn ($s, $l) => bcadd($s, $l['MONTO'], 6), '0'));
    }

    public function test_recorta_detalle_al_largo_de_la_columna(): void
    {
        $this->assertSame(250, mb_strlen($this->lineas('1', [], ['DETALLE' => str_repeat('Ñ', 300)])[0]['DETALLE']));
    }
}
