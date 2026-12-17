<?php

namespace Tests\Unit;

use App\Enums\TipoMovimiento;
use App\Services\Almacen\DocumentoMovimiento;
use App\Services\Almacen\LineasMovimiento;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

/**
 * Salidas y entradas con documento, comparadas con la muestra real del legacy (DUAL 642952, Merma).
 */
class LineasDocumentoTest extends TestCase
{
    private const PRODUCTO = ['LINK' => '2080100000005', 'PRODUCTO' => '7401005914546', 'UNIDAD' => 'NIU', 'PC' => '1.200000'];

    private function lineas(TipoMovimiento $tipo, DocumentoMovimiento $documento, string $cantidad = '4'): array
    {
        return LineasMovimiento::construir(
            $tipo, self::PRODUCTO, $cantidad, 642952, 642953, 642954, 'GINA.KATHERINE', Carbon::parse('2026-12-01'),
            ['cuenta_contrapartida' => $documento->cuentaContrapartida, 'tipo_sesion' => 3, 'turno' => $documento->turno, 'tipo_operacion' => null],
            $documento,
        );
    }

    private function merma(string $texto = 'POR CONTEO EN PRODUCTOS'): DocumentoMovimiento
    {
        return new DocumentoMovimiento('Merma', $texto, '123456', '593109', 0);
    }

    public function test_salida_identica_a_la_muestra_del_legacy(): void
    {
        $comunes = [
            'FECHA' => '2026-12-01',
            'UNIDAD' => 'NIU',
            'PRODUCTO' => '7401005914546',
            'CALCULO' => 0,
            'CANCELADO' => 0,
            'TURNO' => 0,
            'TIPO_SESION' => 3,
            'TIPOOPERACION' => null,
            'NICK' => 'GINA.KATHERINE',
            'CODIGO_VENDEDOR' => 'GINA.KATHERINE',
            'RESPONSABLE' => '',
            'NUMOP' => '',
            'DUAL' => 642952,
            'PC' => '1.200000',
            'PV' => '1.200000',
        ];

        // Se comparan todas las columnas: no puede sobrar ni faltar ninguna (tampoco las COMPUTED BY).
        $esperadas = [
            $comunes + [
                'NOREG' => 642953,
                'ULINK' => '593109',
                'CANTIDAD' => '4.000000',
                'MONTO' => '4.800000',
                'DETALLE' => 'Merma POR CONTEO EN PRODUCTOS Doc Nº123456; 4 NIU 7401005914546;',
            ],
            $comunes + [
                'NOREG' => 642954,
                'ULINK' => '2080100000005',
                'CANTIDAD' => '-4.000000',
                'MONTO' => '-4.800000',
                'DETALLE' => 'Stock Merma POR CONTEO EN PRODUCTOS Doc Nº123456; 4 NIU 74010059',
            ],
        ];

        $lineas = $this->lineas(TipoMovimiento::Salida, $this->merma());

        foreach ($esperadas as $i => $esperada) {
            ksort($esperada);
            ksort($lineas[$i]);
            $this->assertSame($esperada, $lineas[$i]);
        }

        $this->assertSame(64, mb_strlen($lineas[1]['DETALLE']));
        $this->assertSame('0.000000', bcadd($lineas[0]['MONTO'], $lineas[1]['MONTO'], 6));
    }

    public function test_entrada_es_el_espejo_de_la_salida(): void
    {
        $documento = new DocumentoMovimiento('Entradas', 'COMPRA', '77', '5932', 0);
        [$contra, $producto] = $this->lineas(TipoMovimiento::Entrada, $documento, '53');

        $this->assertSame('5932', $contra['ULINK']);
        $this->assertSame('-53.000000', $contra['CANTIDAD']);
        $this->assertSame('-63.600000', $contra['MONTO']);
        $this->assertSame('Entradas COMPRA Doc Nº77; 53 NIU 7401005914546;', $contra['DETALLE']);

        $this->assertSame('2080100000005', $producto['ULINK']);
        $this->assertSame('53.000000', $producto['CANTIDAD']);
        $this->assertSame('63.600000', $producto['MONTO']);
        // El legacy escribe así la cantidad en "Stock Entradas" (NOREG 339045).
        $this->assertSame('Stock Entradas COMPRA Doc Nº77; -53.00 NIU 7401005914546;', $producto['DETALLE']);

        foreach ([$contra, $producto] as $linea) {
            $this->assertSame(0, $linea['TURNO']);
            $this->assertNull($linea['TIPOOPERACION']);
            $this->assertSame('', $linea['NUMOP']);
        }
        $this->assertSame('0.000000', bcadd($contra['MONTO'], $producto['MONTO'], 6));
    }

    public function test_sin_texto_libre_quedan_dos_espacios(): void
    {
        [$contra] = $this->lineas(TipoMovimiento::Salida, $this->merma(''));

        $this->assertSame('Merma  Doc Nº123456; 4 NIU 7401005914546;', $contra['DETALLE']);
    }

    public function test_entrada_sin_documento_conserva_el_formato_antiguo(): void
    {
        [$contra, $producto] = LineasMovimiento::construir(
            TipoMovimiento::Entrada,
            ['LINK' => '2080100003558', 'PRODUCTO' => '8809467122087', 'UNIDAD' => 'NIU', 'PC' => '3'],
            '53', 339043, 339044, 339045, 'GINA.KATHERINE', Carbon::parse('2026-06-05'),
            ['cuenta_contrapartida' => '5932', 'tipo_sesion' => 3, 'turno' => -1, 'tipo_operacion' => null],
        );

        $this->assertSame('Entradas  53 NIU 8809467122087;', $contra['DETALLE']);
        $this->assertSame('Stock Entradas  -53.00 NIU 8809467122087;', $producto['DETALLE']);
    }
}
