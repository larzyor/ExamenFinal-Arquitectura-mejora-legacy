<?php

namespace App\Enums;

/**
 * Roles con acceso al sistema, según FBUSERSV4.CATEGORIA.
 * Cualquier otra categoría del legacy (p. ej. VENDEDOR) no tiene acceso.
 */
enum Rol: string
{
    /** Acceso total. */
    case Admin = 'ADMIN';

    /** Solo ajuste de stock, traslados y almacenes. */
    case Almacen = 'ALMACEN';

    public static function desdeCategoria(?string $categoria): ?self
    {
        return self::tryFrom(mb_strtoupper(trim((string) $categoria)));
    }

    /** Nombre de la ruta a la que entra cada rol después del login. */
    public function rutaInicio(): string
    {
        return match ($this) {
            self::Admin => 'cuentas.index',
            self::Almacen => 'ajuste.index',
        };
    }
}
