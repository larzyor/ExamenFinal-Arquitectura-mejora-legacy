<?php

namespace Tests\Support;

use App\Support\LegacyCipher;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\ConnectionResolverInterface;
use Mockery;
use PHPUnit\Framework\Assert;

/**
 * FBUSERSV4 en memoria, con usuarios inventados. Solo admite SELECT: cualquier otra llamada falla.
 */
final class FbusersSimulada
{
    public const CLAVE = 'Clave;2026';

    /** @var list<array{0: string, 1: array}> consultas recibidas: [sql, parámetros] */
    public array $consultas = [];

    /** @var array<string, array<string, ?string>> */
    public array $filas;

    public function __construct()
    {
        $cifrada = LegacyCipher::encrypt(self::CLAVE);

        // Con espacios finales, como puede devolverlos el legacy.
        $this->filas = [
            'JEFA' => ['NICK' => 'JEFA  ', 'NOMBRE' => 'Rosa ', 'CATEGORIA' => 'ADMIN  ', 'CLAVE' => $cifrada.'  '],
            'ALMA' => ['NICK' => 'ALMA', 'NOMBRE' => 'Luis', 'CATEGORIA' => 'ALMACEN', 'CLAVE' => $cifrada],
            'VENDE' => ['NICK' => 'VENDE', 'NOMBRE' => 'Ana', 'CATEGORIA' => 'VENDEDOR', 'CLAVE' => $cifrada],
            'SINCLAVE' => ['NICK' => 'SINCLAVE', 'NOMBRE' => null, 'CATEGORIA' => 'ADMIN', 'CLAVE' => null],
            'VACIA' => ['NICK' => 'VACIA', 'NOMBRE' => null, 'CATEGORIA' => 'ADMIN', 'CLAVE' => '   '],
        ];
    }

    public function resolver(): ConnectionResolverInterface
    {
        $conexion = Mockery::mock(ConnectionInterface::class);
        $conexion->shouldReceive('selectOne')->andReturnUsing(function (string $sql, array $parametros) {
            Assert::assertMatchesRegularExpression('/^SELECT ([A-Z, ]+) FROM FBUSERSV4 WHERE NICK = \?$/', $sql);
            $this->consultas[] = [$sql, $parametros];

            $fila = $this->filas[$parametros[0]] ?? null;
            preg_match('/^SELECT (.+) FROM/', $sql, $m);

            return $fila ? (object) array_intersect_key($fila, array_flip(explode(', ', $m[1]))) : null;
        });

        $resolver = Mockery::mock(ConnectionResolverInterface::class);
        $resolver->shouldReceive('connection')->with('firebird')->andReturn($conexion);

        return $resolver;
    }
}
