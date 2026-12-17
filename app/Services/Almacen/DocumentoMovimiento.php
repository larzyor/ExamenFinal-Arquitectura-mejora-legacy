<?php

namespace App\Services\Almacen;

/**
 * Datos de cabecera de una salida o entrada con documento (pantallas Salidas y Entradas).
 */
final readonly class DocumentoMovimiento
{
    public function __construct(
        /** Nombre que encabeza DETALLE: "Merma", "Entradas". */
        public string $movimiento,
        public string $texto,
        public string $numero,
        /** CUENTAS.LINK de la contrapartida. */
        public string $cuentaContrapartida,
        public int $turno,
    ) {}

    /**
     * "Merma POR CONTEO EN PRODUCTOS Doc Nº123456;".
     * Sin texto libre quedan dos espacios, como en los movimientos antiguos del legacy ("Merma  1 NIU ...").
     */
    public function encabezado(): string
    {
        return "{$this->movimiento} {$this->texto} Doc Nº{$this->numero};";
    }
}
