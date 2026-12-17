<?php

namespace Tests\Integration;

use App\Services\Almacen\LineasMovimiento;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;
use Throwable;

/**
 * Repite en STORE_PRUEBAS.FDB el traslado de la muestra (traslados.xlsx). Cada prueba se revierte.
 */
class TrasladoTest extends TestCase
{
    private const ORIGEN = '2080100000053';

    private const DESTINO = '2080100000054';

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

    private function cuenta(string $link): object
    {
        return DB::connection('firebird')->selectOne('SELECT NOREG, DETALLE, PC, PU, CANTIDAD FROM CUENTAS WHERE LINK = ?', [$link]);
    }

    private function trasladar(string $cantidad)
    {
        return $this->post('/traslados', [
            'envio' => (string) Str::uuid(),
            'origen' => $this->cuenta(self::ORIGEN)->NOREG,
            'destino' => $this->cuenta(self::DESTINO)->NOREG,
            'cantidad' => $cantidad,
            'fecha' => '2026-12-16',
        ]);
    }

    public function test_graba_lo_mismo_que_la_muestra_del_legacy(): void
    {
        [$origen, $destino] = [$this->cuenta(self::ORIGEN), $this->cuenta(self::DESTINO)];

        if ($origen->PC !== '3.400000' || $origen->PU !== '4.500000' || bccomp($origen->CANTIDAD, '2', 6) < 0) {
            $this->markTestSkipped('El producto de la muestra ya no tiene el mismo costo, precio o stock en la copia.');
        }

        $this->trasladar('2')->assertSessionHasNoErrors()->assertSessionHas('exito');
        $dual = (int) preg_replace('/\D/', '', session('exito'));
        $lineas = DB::connection('firebird')->table('REGISTRO')->where('DUAL', $dual)->orderBy('NOREG')->get();

        $comunes = [
            'FECHA' => '2026-12-16', 'CANCELADO' => '0', 'RESTO' => '0', 'TURNO' => '0', 'TIPO_SESION' => '30',
            'NICK' => self::USUARIO_PRUEBAS, 'CODIGO_VENDEDOR' => '', 'RESPONSABLE' => '', 'NUMOP' => '', 'DUAL' => (string) $dual,
            'PC' => '3.400000', 'PV' => '3.400000', 'PU' => '4.500000', 'PU_OR' => '4.500000', 'ITEM' => '0', 'ESPRODUCTO' => '1',
        ];
        $esperadas = [
            [
                'NOREG' => (string) $dual, 'ULINK' => self::ORIGEN, 'UNIDAD' => 'NIU', 'IGV' => '0.180000',
                'CANTIDAD' => '-2.000000', 'MONTO' => '-6.800000', 'SUBTOTAL' => '-6.800000',
                'DETALLE' => 'TRASLADO A Ajinomen Gallina Picante 50g',
                'FECHADETALLE' => '2026-12-16 TRASLADO A Ajinomen Gallina Picante 50g',
            ],
            [
                'NOREG' => (string) ($dual + 1), 'ULINK' => self::DESTINO, 'UNIDAD' => 'NIU', 'IGV' => '0.180000',
                'CANTIDAD' => '2.000000', 'MONTO' => '6.800000', 'SUBTOTAL' => '6.800000',
                'DETALLE' => 'TRASLADO DE Ajinomen Gallina 50g',
                'FECHADETALLE' => '2026-12-16 TRASLADO DE Ajinomen Gallina 50g',
            ],
            [
                'NOREG' => (string) ($dual + 2), 'ULINK' => self::DESTINO, 'UNIDAD' => '',
                'MONTO' => '0.000000', 'SUBTOTAL' => '0.000000',
                'DETALLE' => 'Dif. por traslado de productos 2080100000053 a 2080100000054',
                'FECHADETALLE' => '2026-12-16 Dif. por traslado de productos 2080100000053 a 2080100000054',
            ],
        ];

        // Todas las columnas de la tabla: las que no se esperan deben quedar NULL.
        $this->assertCount(3, $lineas);
        foreach ($esperadas as $i => $esperada) {
            $real = array_filter((array) $lineas[$i], fn ($v) => $v !== null);
            $esperada += $comunes;
            ksort($real);
            ksort($esperada);
            $this->assertSame($esperada, array_map(strval(...), $real));
        }

        // Columna calculada por la base: vacía en las tres líneas, como en el Excel del legacy.
        $this->assertSame([null, null, null], $lineas->pluck('UNIDADPRODUCTO')->all());

        $this->assertSame(bcsub($origen->CANTIDAD, '2', 6), $this->cuenta(self::ORIGEN)->CANTIDAD);
        $this->assertSame(bcadd($destino->CANTIDAD, '2', 6), $this->cuenta(self::DESTINO)->CANTIDAD);
    }

    public function test_sin_stock_suficiente_no_graba_nada(): void
    {
        $antes = $this->cuenta(self::ORIGEN)->CANTIDAD;

        $this->trasladar(LineasMovimiento::texto(bcadd($antes, '1', 4)))->assertSessionHasErrors('cantidad');

        $this->assertSame($antes, $this->cuenta(self::ORIGEN)->CANTIDAD);
        $this->assertFalse(DB::connection('firebird')->table('REGISTRO')->where('DETALLE', 'Dif. por traslado de productos 2080100000053 a 2080100000054')
            ->where('ULINK', self::DESTINO)->where('NICK', self::USUARIO_PRUEBAS)->exists());
    }

    public function test_buscador_igual_que_la_pantalla_del_legacy(): void
    {
        $nombres = fn (string $q) => array_column($this->getJson('/productos/buscar?q='.urlencode($q))->assertOk()->json(), 'descripcion');

        $this->assertSame([
            'Ajinomen Gallina 50g', 'Ajinomen Gallina Picante 50g', 'Ajinomen Sabor Gallina 51gr NO USAR', 'Ajinomen Sabor Gallina Picante 51gr. NO USAR',
        ], $nombres('ajinomen;Gallina'));

        $this->assertSame($nombres('gallina;AJINOMEN'), $nombres('ajinomen;Gallina'), 'El orden de los términos no importa.');
        $this->assertSame($nombres('cafe'), $nombres('CAFÉ'), 'No distingue tildes ni mayúsculas.');
        $this->assertNotEmpty($nombres('cafe'));
        $this->assertSame(['Ajinomen Gallina 50g'], $nombres('7754487002875'), 'Busca por código.');
        $this->assertSame(['Ajinomen Gallina 50g'], $nombres(self::ORIGEN), 'Busca por cuenta.');
        $this->assertCount(50, $nombres('a'));
        $this->assertSame([], $nombres(str_repeat('x', 100)));
        $this->getJson('/productos/buscar?q=ajinomen&almacen=99999')->assertOk()->assertExactJson([]);
    }

    public function test_pantallas_con_datos_reales(): void
    {
        $this->get('/traslados')->assertOk()->assertSee('20801 Market Campo Verde');
        $this->get('/almacenes')->assertOk()->assertSee('Market Campo Verde');
    }

    public function test_el_largo_de_detalle_es_el_de_la_columna(): void
    {
        $largo = DB::connection('firebird')->selectOne(
            "SELECT T.RDB\$CHARACTER_LENGTH AS LARGO FROM RDB\$RELATION_FIELDS F JOIN RDB\$FIELDS T ON T.RDB\$FIELD_NAME = F.RDB\$FIELD_SOURCE
              WHERE F.RDB\$RELATION_NAME = 'REGISTRO' AND F.RDB\$FIELD_NAME = 'DETALLE'"
        )->LARGO;

        $this->assertSame(LineasMovimiento::LARGO_DETALLE, (int) $largo);
    }
}
