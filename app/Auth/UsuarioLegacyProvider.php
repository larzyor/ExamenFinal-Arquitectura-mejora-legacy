<?php

namespace App\Auth;

use App\Support\LegacyCipher;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Database\ConnectionResolverInterface;

/**
 * Autentica contra FBUSERSV4, la tabla de usuarios del sistema legacy. Solo ejecuta SELECT.
 *
 * CLAVE usa el cifrado propio del legacy (LegacyCipher), no bcrypt: nunca usar Hash::check.
 */
class UsuarioLegacyProvider implements UserProvider
{
    /** Largo de FBUSERSV4.NICK; un parámetro mayor provoca error en Firebird. */
    private const LARGO_NICK = 32;

    public function __construct(
        private readonly ConnectionResolverInterface $db,
        private readonly string $conexion = 'firebird',
    ) {}

    public function retrieveById($identifier): ?UsuarioLegacy
    {
        return $this->buscar((string) $identifier);
    }

    public function retrieveByCredentials(#[\SensitiveParameter] array $credentials): ?UsuarioLegacy
    {
        return $this->buscar((string) ($credentials['username'] ?? ''));
    }

    public function validateCredentials(Authenticatable $user, #[\SensitiveParameter] array $credentials): bool
    {
        $escrita = (string) ($credentials['password'] ?? '');

        if ($escrita === '') {
            return false;
        }

        // Se compara en PHP: la clave escrita nunca viaja como parámetro SQL, que sí aparece en los errores.
        $fila = $this->db->connection($this->conexion)->selectOne(
            'SELECT CLAVE FROM FBUSERSV4 WHERE NICK = ?',
            [$user->getAuthIdentifier()]
        );

        return $fila !== null && LegacyCipher::matches($escrita, $fila->CLAVE);
    }

    public function retrieveByToken($identifier, #[\SensitiveParameter] $token): ?Authenticatable
    {
        return null;
    }

    public function updateRememberToken(Authenticatable $user, #[\SensitiveParameter] $token): void
    {
        // FBUSERSV4 es de solo lectura.
    }

    public function rehashPasswordIfRequired(Authenticatable $user, #[\SensitiveParameter] array $credentials, bool $force = false): void
    {
        // Nunca se cambia la clave del legacy.
    }

    private function buscar(string $nick): ?UsuarioLegacy
    {
        $nick = self::normalizar($nick);

        if ($nick === null) {
            return null;
        }

        // Firebird ignora los espacios finales al comparar con "=".
        $fila = $this->db->connection($this->conexion)->selectOne(
            'SELECT NICK, NOMBRE, CATEGORIA FROM FBUSERSV4 WHERE NICK = ?',
            [$nick]
        );

        return $fila ? new UsuarioLegacy($fila->NICK, $fila->NOMBRE, $fila->CATEGORIA) : null;
    }

    /** NICK en mayúsculas y sin espacios, o null si no puede existir en la tabla. */
    private static function normalizar(string $nick): ?string
    {
        if (! mb_check_encoding($nick, 'UTF-8')) {
            return null;
        }

        $nick = mb_strtoupper(trim($nick));

        if ($nick === '' || mb_strlen($nick) > self::LARGO_NICK) {
            return null;
        }

        // Caracteres fuera de WIN1252 (p. ej. emojis) harían fallar la conversión en Firebird.
        $ida = mb_convert_encoding($nick, 'Windows-1252', 'UTF-8');

        return mb_convert_encoding($ida, 'UTF-8', 'Windows-1252') === $nick ? $nick : null;
    }
}
