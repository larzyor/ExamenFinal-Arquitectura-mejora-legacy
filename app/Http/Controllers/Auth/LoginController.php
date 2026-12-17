<?php

namespace App\Http\Controllers\Auth;

use App\Auth\UsuarioLegacy;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Login con los usuarios del sistema legacy (FBUSERSV4) sobre el guard "web" de Laravel.
 */
class LoginController extends Controller
{
    /** Intentos fallidos permitidos por usuario e IP antes de bloquear un minuto. */
    public const MAX_INTENTOS = 5;

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'username' => ['required', 'string', 'max:32'],
            'password' => ['required', 'string', 'max:255'],
        ], [], [
            'username' => 'usuario',
            'password' => 'contraseña',
        ]);

        $usuario = mb_strtoupper(trim($datos['username']));
        $llave = Str::transliterate($usuario.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($llave, self::MAX_INTENTOS)) {
            throw ValidationException::withMessages([
                'username' => 'Demasiados intentos. Intenta de nuevo en '.RateLimiter::availableIn($llave).' segundos.',
            ]);
        }

        // El rol se revisa solo si la clave es correcta, para no revelar qué usuarios existen.
        $sinAcceso = false;
        $ingreso = Auth::attemptWhen(
            ['username' => $usuario, 'password' => $datos['password']],
            function (UsuarioLegacy $u) use (&$sinAcceso): bool {
                $sinAcceso = $u->rol() === null;

                return ! $sinAcceso;
            },
        );

        if ($sinAcceso) {
            throw ValidationException::withMessages([
                'username' => 'Tu usuario no tiene acceso a este sistema. Solo pueden ingresar ADMIN y ALMACEN.',
            ]);
        }

        if (! $ingreso) {
            RateLimiter::hit($llave);

            throw ValidationException::withMessages([
                'username' => 'Usuario o contraseña incorrectos.',
            ]);
        }

        RateLimiter::clear($llave);
        $request->session()->regenerate();

        $inicio = route($request->user()->rol()->rutaInicio());

        if ($request->user()->esAdmin()) {
            return redirect()->intended($inicio);
        }

        // ALMACEN no puede abrir todas las páginas: se descarta la que pidió antes de ingresar.
        $request->session()->forget('url.intended');

        return redirect($inicio);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
