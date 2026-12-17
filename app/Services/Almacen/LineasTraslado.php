<?php

namespace App\Services\Almacen;

use Carbon\CarbonInterface;

/**
 * Arma las tres líneas de REGISTRO de un traslado entre productos, como el legacy (muestra: DUAL 642955).
 *
 *   TRASLADO A <destino>    ULINK origen   CANTIDAD -2     MONTO -6.8
 *   TRASLADO DE <origen>    ULINK destino  CANTIDAD +2     MONTO +6.8
 *   Dif. por traslado ...   ULINK destino  CANTIDAD NULL   MONTO 0
 *
 * El costo (PC) y el precio de venta (PU) de las tres líneas son los del producto de origen.
 * Clase pura (sin base de datos) para poder probarla de forma unitaria.
 */
class LineasTraslado
{
    /**
     * @param  array{LINK: string, DETALLE: ?string, UNIDAD: ?string, PC: mixed, PU: mixed}  $origen
     * @param  array{LINK: string, DETALLE: ?string, UNIDAD: ?string}  $destino
     * @param  int  $primerNoreg  NOREG de la primera línea y DUAL de las tres; las otras usan los dos siguientes
     * @param  array{turno: int, tipo_sesion: int, igv: string}  $config
     * @return array{0: array<string, mixed>, 1: array<string, mixed>, 2: array<string, mixed>}
     */
    public static function construir(
        array $origen,
        array $destino,
        string $cantidad,
        int $primerNoreg,
        string $usuario,
        CarbonInterface $fecha,
        array $config,
    ): array {
        $cantidad = LineasMovimiento::decimal($cantidad);
        $costo = LineasMovimiento::decimal((string) ($origen['PC'] ?? '0'));
        $precio = LineasMovimiento::decimal((string) ($origen['PU'] ?? '0'));
        $igv = LineasMovimiento::decimal($config['igv']);
        $monto = bcmul($cantidad, $costo, 6);
        $linkOrigen = trim((string) $origen['LINK']);
        $linkDestino = trim((string) $destino['LINK']);

        // FECHADETALLE y UNIDADPRODUCTO son columnas COMPUTED BY: las calcula la base.
        $comunes = [
            'FECHA' => $fecha->toDateString(),
            'CALCULO' => null,
            'CANCELADO' => 0,
            'RESTO' => 0,
            'TURNO' => $config['turno'],
            'TIPO_SESION' => $config['tipo_sesion'],
            'TIPOOPERACION' => null,
            // NULL y no '': así UNIDADPRODUCTO queda vacía en las tres líneas, como en la muestra.
            'PRODUCTO' => null,
            'NICK' => mb_substr($usuario, 0, 32),
            'CODIGO_VENDEDOR' => '',
            'RESPONSABLE' => '',
            'NUMOP' => '',
            'DUAL' => $primerNoreg,
            'PC' => $costo,
            'PV' => $costo,
            'PU' => $precio,
            'PU_OR' => $precio,
            'ITEM' => 0,
            'ESPRODUCTO' => 1,
        ];

        return [
            $comunes + [
                'NOREG' => $primerNoreg,
                'ULINK' => $linkOrigen,
                'DETALLE' => self::detalle('TRASLADO A '.trim((string) $destino['DETALLE'])),
                'UNIDAD' => trim((string) $origen['UNIDAD']),
                'CANTIDAD' => bcmul($cantidad, '-1', 6),
                'MONTO' => bcmul($monto, '-1', 6),
                'SUBTOTAL' => bcmul($monto, '-1', 6),
                'IGV' => $igv,
            ],
            $comunes + [
                'NOREG' => $primerNoreg + 1,
                'ULINK' => $linkDestino,
                'DETALLE' => self::detalle('TRASLADO DE '.trim((string) $origen['DETALLE'])),
                'UNIDAD' => trim((string) $destino['UNIDAD']),
                'CANTIDAD' => $cantidad,
                'MONTO' => $monto,
                'SUBTOTAL' => $monto,
                'IGV' => $igv,
            ],
            $comunes + [
                'NOREG' => $primerNoreg + 2,
                'ULINK' => $linkDestino,
                'DETALLE' => self::detalle("Dif. por traslado de productos $linkOrigen a $linkDestino"),
                'UNIDAD' => '',
                'CANTIDAD' => null,
                'MONTO' => '0.000000',
                'SUBTOTAL' => '0.000000',
                'IGV' => null,
            ],
        ];
    }

    private static function detalle(string $texto): string
    {
        return mb_substr($texto, 0, LineasMovimiento::LARGO_DETALLE);
    }
}
