<?php

namespace App\Auth;

use App\Enums\Rol;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Usuario autenticado del sistema legacy (fila de FBUSERSV4, solo lectura).
 *
 * A propósito no contiene la CLAVE: así no puede llegar a logs, vistas ni respuestas.
 */
final class UsuarioLegacy implements Authenticatable
{
    public readonly string $nick;

    public readonly string $nombre;

    public readonly string $categoria;

    public function __construct(string $nick, ?string $nombre, ?string $categoria)
    {
        // Las columnas del legacy pueden traer espacios al final.
        $this->nick = trim($nick);
        $this->nombre = trim((string) $nombre);
        $this->categoria = mb_strtoupper(trim((string) $categoria));
    }

    /** null si la categoría no tiene acceso al sistema. */
    public function rol(): ?Rol
    {
        return Rol::desdeCategoria($this->categoria);
    }

    public function esAdmin(): bool
    {
        return $this->rol() === Rol::Admin;
    }

    public function getAuthIdentifierName(): string
    {
        return 'NICK';
    }

    public function getAuthIdentifier(): string
    {
        return $this->nick;
    }

    public function getAuthPasswordName(): string
    {
        return 'CLAVE';
    }

    /** La clave solo la lee UsuarioLegacyProvider al validar. */
    public function getAuthPassword(): string
    {
        return '';
    }

    // FBUSERSV4 no tiene remember_token y es de solo lectura: no hay "mantener sesión".

    public function getRememberToken(): ?string
    {
        return null;
    }

    public function setRememberToken($value): void
    {
        //
    }

    public function getRememberTokenName(): string
    {
        return '';
    }
}
