<?php

namespace Tests\Unit;

use App\Enums\TipoMovimiento;
use App\Services\Almacen\DocumentoMovimiento;
use App\Services\Almacen\RegistrarMovimiento;
use Closure;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Validation\ValidationException;
use Mockery;
use Tests\TestCase;

/**
 * Orden de numeración y agrupación de una operación con documento, con la conexión simulada.
 * Solo se definen SELECT e INSERT: un UPDATE o DELETE haría fallar la prueba.
 */
class RegistrarMovimientoDocumentoTest extends TestCase
{
    private array $insertadas = [];

    private function servicio(string $ulink = '20801'): RegistrarMovimiento
    {
        $siguiente = 642951;

        $conexion = Mockery::mock(ConnectionInterface::class);
        $conexion->shouldReceive('transaction')->andReturnUsing(fn (Closure $c) => $c());
        $conexion->shouldReceive('selectOne')->andReturnUsing(function (string $sql, array $p = []) use (&$siguiente, $ulink) {
            if (str_contains($sql, 'GEN_ID(GENNROREG, 1)')) {
                return (object) ['ID' => ++$siguiente];
            }

            $this->assertStringEndsWith('WITH LOCK', $sql);

            return (object) [
                'NOREG' => $p[0], 'LINK' => '208010000'.$p[0], 'ULINK' => $ulink, 'DETALLE' => 'P', 'PRODUCTO' => 'COD'.$p[0],
                'UNIDAD' => 'NIU', 'PC' => '1.233000', 'CANTIDAD' => '10.000000', 'ESPRODUCTO' => 1,
            ];
        });
        $conexion->shouldReceive('table')->andReturnUsing(function (string $tabla) {
            $consulta = Mockery::mock();
            if ($tabla === 'CUENTAS') {
                $consulta->shouldReceive('where')->with('LINK', '593109')->andReturnSelf();
                $consulta->shouldReceive('value')->andReturn(1);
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

    private function documento(): DocumentoMovimiento
    {
        return new DocumentoMovimiento('Merma', 'X', '1', '593109', 0);
    }

    public function test_un_dual_y_un_par_de_lineas_por_producto(): void
    {
        $dual = $this->servicio()->ejecutar(TipoMovimiento::Salida, [
            ['producto' => 5, 'cantidad' => '4'],
            ['producto' => 6, 'cantidad' => '2.5'],
        ], 'gina', null, $this->documento());

        $this->assertSame(642952, $dual);
        $this->assertSame([642953, 642954, 642955, 642956], array_column($this->insertadas, 'NOREG'), 'DUAL se toma antes y ninguna línea lo usa.');
        $this->assertSame([642952], array_values(array_unique(array_column($this->insertadas, 'DUAL'))));
        $this->assertSame(['593109', '2080100005', '593109', '2080100006'], array_column($this->insertadas, 'ULINK'));
        $this->assertSame([0], array_values(array_unique(array_column($this->insertadas, 'TURNO'))));
        $this->assertSame(['GINA'], array_values(array_unique(array_column($this->insertadas, 'NICK'))));
        $this->assertSame([null], array_values(array_unique(array_column($this->insertadas, 'TIPOOPERACION'))));
        $this->assertSame('0.000000', array_reduce($this->insertadas, fn ($s, $l) => bcadd($s, $l['MONTO'], 6), '0'));
    }

    public function test_rechaza_cuentas_de_gasto_marcadas_como_producto(): void
    {
        $this->expectException(ValidationException::class);

        try {
            $this->servicio('5931')->ejecutar(TipoMovimiento::Salida, [['producto' => 5, 'cantidad' => '1']], 'gina', null, $this->documento());
        } finally {
            $this->assertSame([], $this->insertadas);
        }
    }
}
