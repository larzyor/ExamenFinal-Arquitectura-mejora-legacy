<?php

namespace App\Http\Middleware;

use App\Auth\UsuarioLegacy;
use App\Enums\Rol;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Permite el paso solo a los roles indicados: rol:ADMIN o rol:ADMIN,ALMACEN.
 * La categoría se vuelve a leer de FBUSERSV4 en cada petición, así que un cambio en el legacy rige al instante.
 */
class VerificarRol
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $usuario = $request->user();

        if (! $usuario instanceof UsuarioLegacy) {
            throw new AuthenticationException;
        }

        // Rol::from falla si la ruta declara un rol mal escrito, en vez de abrir o cerrar el acceso en silencio.
        $permitidos = array_map(Rol::from(...), $roles);

        if (! in_array($usuario->rol(), $permitidos, true)) {
            abort(403, $usuario->rol() === null
                ? 'Tu usuario no tiene acceso a este sistema.'
                : 'Tu usuario no tiene permiso para usar esta opción.');
        }

        return $next($request);
    }
}
