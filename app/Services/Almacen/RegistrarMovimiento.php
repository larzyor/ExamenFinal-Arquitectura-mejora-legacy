<?php

namespace App\Services\Almacen;

use App\Enums\TipoMovimiento;
use App\Models\Cuenta;
use Carbon\CarbonInterface;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * Graba una salida, un sobrante, una entrada o un traslado en REGISTRO.
 *
 * Todo ocurre en una transacción:
 * si un producto falla, no se graba nada.
 */
class RegistrarMovimiento
{
    public function __construct(private readonly ConnectionResolverInterface $db) {}

    /**
     * @param  array<int, array{producto: int|string, cantidad: string|int|float}>  $items  producto = CUENTAS.NOREG
     * @return int DUAL de la operación (agrupa todas sus líneas)
     *
     * @throws ValidationException si un producto no existe, no es producto o no tiene stock suficiente
     */
    public function ejecutar(TipoMovimiento $tipo, array $items, string $usuario, ?CarbonInterface $fecha = null, ?DocumentoMovimiento $documento = null): int
    {
        $config = config('inventario');

        if ($documento !== null) {
            $config = [
                'cuenta_contrapartida' => $documento->cuentaContrapartida,
                'turno' => $documento->turno,
                'tipo_operacion' => $config['documentos']['tipo_operacion'],
            ] + $config;
        }

        $fecha ??= Carbon::today();
        $usuario = mb_strtoupper(trim($usuario));
        $items = $this->agrupar($items);

        $conexion = $this->db->connection('firebird');

        return $conexion->transaction(function () use ($conexion, $tipo, $items, $usuario, $fecha, $config, $documento) {
            $this->verificarContrapartida($conexion, $config['cuenta_contrapartida']);

            $dual = $this->siguienteNumero($conexion, $config['generador']);

            $suma = '0';

            foreach ($items as $indice => [$noreg, $cantidad]) {
                $producto = $this->bloquearProducto($conexion, $noreg, "items.$indice.producto");

                // CUENTAS también marca como producto algunos gastos (p. ej. 593109 Mermas).
                if ($documento !== null && trim((string) $producto['ULINK']) !== $config['ajuste']['cuenta_stock']) {
                    throw ValidationException::withMessages([
                        "items.$indice.producto" => 'El producto seleccionado no pertenece al almacén.',
                    ]);
                }

                if ($tipo === TipoMovimiento::Salida && ! $config['permitir_stock_negativo']
                    && bccomp($cantidad, LineasMovimiento::decimal((string) $producto['CANTIDAD']), 6) > 0) {
                    throw ValidationException::withMessages([
                        "items.$indice.cantidad" => sprintf(
                            'Stock insuficiente de %s: hay %s y se quiere retirar %s.',
                            trim((string) $producto['DETALLE']),
                            LineasMovimiento::texto((string) $producto['CANTIDAD']),
                            LineasMovimiento::texto($cantidad),
                        ),
                    ]);
                }

                $lineas = LineasMovimiento::construir(
                    $tipo, $producto, $cantidad, $dual,
                    $this->siguienteNumero($conexion, $config['generador']),
                    $this->siguienteNumero($conexion, $config['generador']),
                    $usuario, $fecha, $config, $documento,
                );

                // Los triggers RECALCULO_R_INSERTAR actualizan CUENTAS.CANTIDAD y MONTO.
                $conexion->table('REGISTRO')->insert($lineas[0]);
                $conexion->table('REGISTRO')->insert($lineas[1]);

                $suma = bcadd($suma, bcadd($lineas[0]['MONTO'], $lineas[1]['MONTO'], 6), 6);
            }

            // Regla contable: todas las líneas del DUAL deben sumar cero.
            if (bccomp($suma, '0', 6) !== 0) {
                throw new LogicException('La operación no cuadra: la suma de MONTO no es cero.');
            }

            return $dual;
        });
    }

    /**
     * Pasa una cantidad de un producto a otro: tres líneas consecutivas con DUAL = NOREG de la primera.
     *
     * @param  int  $origen  CUENTAS.NOREG
     * @param  int  $destino  CUENTAS.NOREG
     * @return int DUAL de la operación
     *
     * @throws ValidationException si los productos no son válidos o falta stock en el origen
     */
    public function trasladar(int $origen, int $destino, string $cantidad, string $usuario, ?CarbonInterface $fecha = null): int
    {
        if ($origen === $destino) {
            throw ValidationException::withMessages(['destino' => 'El producto de origen y el de destino deben ser distintos.']);
        }

        $config = config('inventario');
        $fecha ??= Carbon::today();
        $usuario = mb_strtoupper(trim($usuario));
        $cantidad = LineasMovimiento::decimal($cantidad);

        if (bccomp($cantidad, '0', 6) <= 0) {
            throw ValidationException::withMessages(['cantidad' => 'La cantidad debe ser mayor que cero.']);
        }

        $conexion = $this->db->connection('firebird');

        return $conexion->transaction(function () use ($conexion, $origen, $destino, $cantidad, $usuario, $fecha, $config) {
            // Siempre en el mismo orden, para que dos traslados cruzados no se bloqueen entre sí.
            $campos = [$origen => 'origen', $destino => 'destino'];
            ksort($campos);

            $productos = [];
            foreach ($campos as $noreg => $campo) {
                $productos[$campo] = $this->bloquearProducto($conexion, $noreg, $campo);
                $this->verificarAlmacen($conexion, $productos[$campo], $campo, $config['cuenta_almacenes']);
            }

            $stock = LineasMovimiento::decimal((string) $productos['origen']['CANTIDAD']);

            if (bccomp($cantidad, $stock, 6) > 0) {
                throw ValidationException::withMessages(['cantidad' => sprintf(
                    'Stock insuficiente de %s: hay %s y se quiere trasladar %s.',
                    trim((string) $productos['origen']['DETALLE']),
                    LineasMovimiento::texto($stock),
                    LineasMovimiento::texto($cantidad),
                )]);
            }

            // Un solo GEN_ID reserva los tres números, así que siempre son consecutivos.
            $primero = $this->siguienteNumero($conexion, $config['generador'], 3) - 2;

            $lineas = LineasTraslado::construir(
                $productos['origen'], $productos['destino'], $cantidad, $primero, $usuario, $fecha, $config['traslado'],
            );

            // Regla contable: todas las líneas del DUAL deben sumar cero.
            $suma = array_reduce($lineas, fn (string $s, array $l) => bcadd($s, $l['MONTO'], 6), '0');
            if (bccomp($suma, '0', 6) !== 0) {
                throw new LogicException('El traslado no cuadra: la suma de MONTO no es cero.');
            }

            foreach ($lineas as $linea) {
                $conexion->table('REGISTRO')->insert($linea);
            }

            return $primero;
        });
    }

    /**
     * Suma las cantidades de un mismo producto repetido y normaliza a decimal.
     *
     * @return array<int, array{0: int, 1: string}> indexado como el formulario, para ubicar los errores
     */
    private function agrupar(array $items): array
    {
        $agrupados = [];
        $indicePorProducto = [];

        foreach ($items as $indice => $item) {
            $noreg = (int) $item['producto'];
            $cantidad = LineasMovimiento::decimal((string) $item['cantidad']);

            if (isset($indicePorProducto[$noreg])) {
                $primero = $indicePorProducto[$noreg];
                $agrupados[$primero][1] = bcadd($agrupados[$primero][1], $cantidad, 6);
            } else {
                $indicePorProducto[$noreg] = $indice;
                $agrupados[$indice] = [$noreg, $cantidad];
            }
        }

        return $agrupados;
    }

    /** Lee y bloquea la fila del producto hasta el fin de la transacción. */
    private function bloquearProducto(ConnectionInterface $conexion, int $noreg, string $campo): array
    {
        $fila = $conexion->selectOne(
            'SELECT NOREG, LINK, ULINK, DETALLE, PRODUCTO, UNIDAD, PC, PU, CANTIDAD, ESPRODUCTO FROM CUENTAS WHERE NOREG = ? WITH LOCK',
            [$noreg]
        );

        if (! $fila || (int) $fila->ESPRODUCTO !== Cuenta::TIPO_PRODUCTO) {
            throw ValidationException::withMessages([
                $campo => 'El producto seleccionado no existe o no es un producto.',
            ]);
        }

        return (array) $fila;
    }

    /** El producto debe ser hijo directo de un almacén (cuenta hija de 208). */
    private function verificarAlmacen(ConnectionInterface $conexion, array $producto, string $campo, string $cuentaAlmacenes): void
    {
        $esAlmacen = $conexion->table('CUENTAS')
            ->where('LINK', trim((string) $producto['ULINK']))
            ->where('ULINK', $cuentaAlmacenes)
            ->value('NOREG') !== null;

        if (! $esAlmacen) {
            throw ValidationException::withMessages([$campo => 'El producto seleccionado no pertenece a ningún almacén.']);
        }
    }

    private function verificarContrapartida(ConnectionInterface $conexion, string $link): void
    {
        if ($conexion->table('CUENTAS')->where('LINK', $link)->value('NOREG') === null) {
            throw new \RuntimeException("No existe la cuenta contrapartida $link en CUENTAS.");
        }
    }

    /** Reserva números consecutivos del generador y devuelve el último. */
    private function siguienteNumero(ConnectionInterface $conexion, string $generador, int $cuantos = 1): int
    {
        if (! preg_match('/^[A-Z0-9_$]+$/', $generador)) {
            throw new \InvalidArgumentException('Nombre de generador inválido.');
        }

        return (int) $conexion->selectOne("SELECT GEN_ID($generador, $cuantos) AS ID FROM RDB\$DATABASE")->ID;
    }
}
