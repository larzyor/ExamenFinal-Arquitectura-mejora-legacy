<?php

namespace App\Services\Almacen;

use Illuminate\Database\ConnectionResolverInterface;

/**
 * Lecturas de almacenes (cuentas hijas de 208) y de sus productos. Consultas directas, sin Eloquent.
 */
class CatalogoAlmacenes
{
    public const MAX_RESULTADOS = 50;

    private const MAX_TERMINOS = 8;

    /** Largos de CUENTAS.PRODUCTO y CUENTAS.LINK: un parámetro mayor hace fallar la consulta en Firebird. */
    private const LARGO_PRODUCTO = 18;

    private const LARGO_LINK = 32;

    public function __construct(private readonly ConnectionResolverInterface $db) {}

    /**
     * "ajinomen; Gallina;" → ["ajinomen", "Gallina"]. Ignora términos vacíos y repetidos.
     *
     * @return list<string>
     */
    public static function terminos(string $texto): array
    {
        $unicos = [];

        foreach (explode(';', $texto) as $termino) {
            $termino = trim(preg_replace('/\s+/u', ' ', $termino) ?? '');

            if ($termino !== '') {
                $unicos[mb_strtolower($termino)] ??= $termino;
            }
        }

        return array_slice(array_values($unicos), 0, self::MAX_TERMINOS);
    }

    /**
     * Productos en los que cada término aparece en la descripción o en el código, sin distinguir mayúsculas ni tildes.
     *
     * @param  ?string  $almacen  CUENTAS.LINK del almacén, o null para buscar en todos
     * @return list<array{noreg: int, cuenta: string, codigo: string, descripcion: string, precio: string, stock: string, unidad: string, almacen: string}>
     */
    public function buscar(string $texto, ?string $almacen = null): array
    {
        $terminos = self::terminos($texto);

        // La base usa WIN1252: un texto con otros caracteres no puede coincidir con nada.
        if ($terminos === [] || mb_convert_encoding(mb_convert_encoding($texto, 'Windows-1252', 'UTF-8'), 'UTF-8', 'Windows-1252') !== $texto) {
            return [];
        }

        $condiciones = '';
        $parametros = [config('inventario.cuenta_almacenes')];

        if ($almacen !== null) {
            $condiciones .= ' AND A.LINK = ?';
            $parametros[] = $almacen;
        }

        foreach ($terminos as $termino) {
            // WIN_PTBR compara sin mayúsculas ni tildes.
            $opciones = ['P.DETALLE COLLATE WIN_PTBR CONTAINING ?', 'P.CODIGOS CONTAINING ?'];

            if (mb_strlen($termino) <= self::LARGO_PRODUCTO) {
                $opciones[] = 'P.PRODUCTO CONTAINING ?';
            }

            // La cuenta debe ser exacta: todas empiezan igual y "208" coincidiría con todo.
            if (mb_strlen($termino) <= self::LARGO_LINK) {
                $opciones[] = 'P.LINK = ?';
            }

            $condiciones .= ' AND ('.implode(' OR ', $opciones).')';
            array_push($parametros, ...array_fill(0, count($opciones), $termino));
        }

        $filas = $this->db->connection('firebird')->select(
            'SELECT FIRST '.self::MAX_RESULTADOS.' P.NOREG, P.LINK, P.PRODUCTO, P.DETALLE, P.PU, P.CANTIDAD, P.UNIDAD, A.DETALLE AS ALMACEN
               FROM CUENTAS A JOIN CUENTAS P ON P.ULINK = A.LINK
              WHERE A.ULINK = ? AND P.ESPRODUCTO = 1'.$condiciones.'
              ORDER BY P.DETALLE, P.NOREG',
            $parametros
        );

        return array_map(fn (object $f) => [
            'noreg' => (int) $f->NOREG,
            'cuenta' => trim((string) $f->LINK),
            'codigo' => trim((string) $f->PRODUCTO),
            'descripcion' => trim((string) $f->DETALLE),
            'precio' => LineasMovimiento::texto((string) $f->PU),
            'stock' => LineasMovimiento::texto((string) $f->CANTIDAD),
            'unidad' => trim((string) $f->UNIDAD),
            'almacen' => trim((string) $f->ALMACEN),
        ], $filas);
    }

    /**
     * Almacenes con su cantidad de productos y stock total, en una sola consulta.
     *
     * @return list<array{cuenta: string, nombre: string, productos: int, stock: string}>
     */
    public function resumen(): array
    {
        $filas = $this->db->connection('firebird')->select(
            'SELECT A.LINK, A.DETALLE, COUNT(P.NOREG) AS PRODUCTOS, SUM(P.CANTIDAD) AS STOCK
               FROM CUENTAS A LEFT JOIN CUENTAS P ON P.ULINK = A.LINK AND P.ESPRODUCTO = 1
              WHERE A.ULINK = ?
              GROUP BY A.LINK, A.DETALLE
              ORDER BY A.LINK',
            [config('inventario.cuenta_almacenes')]
        );

        return array_map(fn (object $f) => [
            'cuenta' => trim((string) $f->LINK),
            'nombre' => trim((string) $f->DETALLE),
            'productos' => (int) $f->PRODUCTOS,
            'stock' => LineasMovimiento::texto((string) $f->STOCK),
        ], $filas);
    }
}
