<?php

use App\Http\Middleware\VerificarRol;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias(['rol' => VerificarRol::class]);

        // El rol se comprueba antes de buscar en la base el modelo de la ruta.
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: VerificarRol::class);

        // Quien ya inició sesión y vuelve a /login va a la página de su rol.
        $middleware->redirectUsersTo(fn (Request $request) => route($request->user()->rol()?->rutaInicio() ?? 'estado'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
