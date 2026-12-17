<?php

namespace Tests\Integration;

use App\Models\Cuenta;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;
use Throwable;

/**
 * Salidas y entradas reales, SOLO contra STORE_PRUEBAS.FDB (ver .env.testing). Cada prueba se revierte.
 */
class MovimientoDocumentoTest extends TestCase
{
    /** Columnas con valor en el legacy; todas las demás deben quedar NULL. */
    private const CON_VALOR = [
        'NOREG', 'FECHA', 'DETALLE', 'UNIDAD', 'PRODUCTO', 'CALCULO', 'CANCELADO', 'TURNO', 'TIPO_SESION', 'NICK', 'CODIGO_VENDEDOR',
        'RESPONSABLE', 'ULINK', 'DUAL', 'CANTIDAD', 'PC', 'PV', 'MONTO', 'NUMOP', 'FECHADETALLE', 'UNIDADPRODUCTO',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        if (! $this->usaBaseDePruebas()) {
            $this->markTestSkipped('Las pruebas de escritura solo corren contra una base *PRUEBAS*.');
        }

        try {
            DB::connection('firebird')->getPdo();
        } catch (Throwable $e) {
            $this->markTestSkipped('Copia de pruebas no disponible: '.$e->getMessage());
        }

        DB::connection('firebird')->beginTransaction();
    }

    protected function tearDown(): void
    {
        if ($this->usaBaseDePruebas() && DB::connection('firebird')->transactionLevel() > 0) {
            DB::connection('firebird')->rollBack(0);
        }

        parent::tearDown();
    }

    private function productos(int $cuantos)
    {
        // Como texto: pdo_firebird lee un entero como 0.000005 al compararlo con NUMERIC(16,6).
        return Cuenta::query()->where('ULINK', '20801')->tipo('productos')
            ->where('CANTIDAD', '>=', '5')->where('PC', '>', '0')->orderBy('NOREG')->limit($cuantos)->get();
    }

    private function enviar(string $ruta, string $movimiento, $productos)
    {
        return $this->post($ruta, [
            'envio' => (string) Str::uuid(),
            'documento' => '123456',
            'fecha' => '2026-12-01',
            'turno' => '0',
            'movimiento' => $movimiento,
            'texto' => 'POR CONTEO EN PRODUCTOS',
            'items' => $productos->map(fn ($p) => ['producto' => $p->NOREG, 'cantidad' => '4'])->all(),
        ])->assertSessionHasNoErrors()->assertRedirect();
    }

    private function ultimaOperacion()
    {
        $conexion = DB::connection('firebird');
        $dual = $conexion->table('REGISTRO')->where('NICK', self::USUARIO_PRUEBAS)->max('DUAL');

        return $conexion->table('REGISTRO')->where('DUAL', $dual)->orderBy('NOREG')->get();
    }

    private function verificar($lineas, $productos, string $contrapartida, int $signo): void
    {
        $this->assertCount($productos->count() * 2, $lineas);
        $this->assertSame([], $lineas->filter(fn ($l) => $l->NOREG == $l->DUAL)->all(), 'Ninguna línea tiene NOREG = DUAL.');
        $this->assertSame('0.000000', $lineas->reduce(fn ($s, $l) => bcadd($s, $l->MONTO, 6), '0'));

        foreach ($lineas as $linea) {
            foreach ((array) $linea as $columna => $valor) {
                in_array($columna, self::CON_VALOR, true)
                    ? $this->assertNotNull($valor, $columna)
                    : $this->assertNull($valor, $columna);
            }
            $this->assertSame([0, 3, '', ''], [(int) $linea->TURNO, (int) $linea->TIPO_SESION, $linea->RESPONSABLE, $linea->NUMOP]);
        }

        foreach ($productos->values() as $i => $p) {
            [$contra, $stock] = [$lineas[$i * 2], $lineas[$i * 2 + 1]];
            $this->assertSame([$contrapartida, $p->LINK], [$contra->ULINK, $stock->ULINK]);
            $this->assertSame(0, bccomp($stock->CANTIDAD, (string) ($signo * 4), 6));
            $this->assertLessThanOrEqual(64, mb_strlen($stock->DETALLE));

            $nuevo = DB::connection('firebird')->table('CUENTAS')->where('NOREG', $p->NOREG)->value('CANTIDAD');
            $this->assertSame(0, bccomp($nuevo, bcadd($p->CANTIDAD, (string) ($signo * 4), 6), 6), 'El trigger no actualizó el stock.');
        }
    }

    public function test_salida_por_merma_de_dos_productos(): void
    {
        $productos = $this->productos(2);
        $this->enviar('/salidas', 'merma', $productos);

        $lineas = $this->ultimaOperacion();
        $this->verificar($lineas, $productos, '593109', -1);

        $p = $productos[0];
        $texto = 'Merma POR CONTEO EN PRODUCTOS Doc Nº123456; 4 '.trim($p->UNIDAD).' '.trim($p->PRODUCTO).';';
        $this->assertSame($texto, $lineas[0]->DETALLE);
        $this->assertSame(mb_substr("Stock $texto", 0, 64), $lineas[1]->DETALLE);
    }

    public function test_entrada(): void
    {
        $productos = $this->productos(1);
        $this->enviar('/entradas', 'entradas', $productos);

        $this->verificar($this->ultimaOperacion(), $productos, '5932', 1);
    }

    public function test_el_buscador_no_ofrece_cuentas_de_gasto(): void
    {
        $p = $this->productos(1)[0];
        $this->getJson('/movimientos/productos?q='.urlencode($p->DETALLE))->assertOk()->assertJsonFragment(['noreg' => $p->NOREG]);
        $this->getJson('/movimientos/productos?q=593109')->assertOk()->assertExactJson([]);
    }
}
