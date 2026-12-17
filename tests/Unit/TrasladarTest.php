<?php

namespace Tests\Unit;

use App\Services\Almacen\RegistrarMovimiento;
use Closure;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Validation\ValidationException;
use Mockery;
use Tests\TestCase;

/**
 * Reglas del traslado con la conexión simulada. Solo se definen SELECT e INSERT: un UPDATE o DELETE haría fallar la prueba.
 */
class TrasladarTest extends TestCase
{
    private array $insertadas = [];

    private array $bloqueados = [];

    private int $numeraciones = 0;

    private function servicio(bool $enAlmacen = true): RegistrarMovimiento
    {
        $conexion = Mockery::mock(ConnectionInterface::class);
        $conexion->shouldReceive('transaction')->andReturnUsing(fn (Closure $c) => $c());
        $conexion->shouldReceive('selectOne')->andReturnUsing(function (string $sql, array $p = []) {
            if (str_contains($sql, 'GEN_ID')) {
                $this->assertStringContainsString('GEN_ID(GENNROREG, 3)', $sql);
                $this->numeraciones++;

                return (object) ['ID' => 642957];
            }

            $this->assertStringEndsWith('WITH LOCK', $sql);
            $this->bloqueados[] = $p[0];

            return (object) [
                'NOREG' => $p[0], 'LINK' => '20801000'.$p[0], 'ULINK' => '20801', 'DETALLE' => 'P'.$p[0], 'PRODUCTO' => 'C',
                'UNIDAD' => 'NIU', 'PC' => '3.400000', 'PU' => '4.500000', 'CANTIDAD' => '7.000000', 'ESPRODUCTO' => 1,
            ];
        });
        $conexion->shouldReceive('table')->andReturnUsing(function (string $tabla) use ($enAlmacen) {
            $consulta = Mockery::mock();
            if ($tabla === 'CUENTAS') {
                $consulta->shouldReceive('where')->andReturnSelf();
                $consulta->shouldReceive('value')->andReturn($enAlmacen ? 1 : null);
            } else {
                $consulta->shouldReceive('insert')->andReturnUsing(function (array $l) {
                    $this->insertadas[] = $l;

                    return true;
                });
            }

            return $consulta;
        });

        $resolver = Mockery::mock(ConnectionResolverInterface::class);
        $resolver->shouldReceive('connection')->with('firebird')->andReturn($conexion);

        return new RegistrarMovimiento($resolver);
    }

    private function assertRechaza(string $campo, Closure $accion): void
    {
        try {
            $accion();
            $this->fail('Debió rechazar el traslado.');
        } catch (ValidationException $e) {
            $this->assertSame([$campo], array_keys($e->errors()));
        }

        $this->assertSame([], $this->insertadas);
        $this->assertSame(0, $this->numeraciones, 'No debe gastar números si se rechaza.');
    }

    public function test_graba_tres_lineas_consecutivas_con_un_solo_gen_id(): void
    {
        $dual = $this->servicio()->trasladar(1364, 1363, '2', 'gina');

        $this->assertSame(642955, $dual);
        $this->assertSame(1, $this->numeraciones);
        $this->assertSame([642955, 642956, 642957], array_column($this->insertadas, 'NOREG'));
        $this->assertSame([642955, 642955, 642955], array_column($this->insertadas, 'DUAL'));
        $this->assertSame(['208010001364', '208010001363', '208010001363'], array_column($this->insertadas, 'ULINK'));
        $this->assertSame('GINA', $this->insertadas[0]['NICK']);
    }

    public function test_bloquea_siempre_en_el_mismo_orden(): void
    {
        $this->servicio()->trasladar(1364, 1363, '1', 'gina');
        $this->servicio()->trasladar(1363, 1364, '1', 'gina');

        $this->assertSame([1363, 1364, 1363, 1364], $this->bloqueados);
    }

    public function test_permite_trasladar_todo_el_stock(): void
    {
        $this->servicio()->trasladar(1363, 1364, '7', 'gina');

        $this->assertCount(3, $this->insertadas);
    }

    public function test_rechaza_sin_stock_suficiente(): void
    {
        $this->assertRechaza('cantidad', fn () => $this->servicio()->trasladar(1363, 1364, '7.0001', 'gina'));
    }

    public function test_rechaza_cantidad_no_positiva(): void
    {
        $this->assertRechaza('cantidad', fn () => $this->servicio()->trasladar(1363, 1364, '-1', 'gina'));
    }

    public function test_rechaza_el_mismo_producto(): void
    {
        $this->assertRechaza('destino', fn () => $this->servicio()->trasladar(1363, 1363, '1', 'gina'));
    }

    public function test_rechaza_productos_fuera_de_los_almacenes(): void
    {
        $this->assertRechaza('origen', fn () => $this->servicio(false)->trasladar(1363, 1364, '1', 'gina'));
    }
}
