<?php

namespace App\Providers;

use App\Auth\UsuarioLegacyProvider;
use App\Database\FirebirdConnection;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Reemplaza la conexión del paquete xgrz/firebird-support por una con transacciones reales.
        // Este provider se registra después del del paquete, así que este resolver prevalece.
        Connection::resolverFor('firebird', function ($connection, $database, $prefix, $config) {
            return new FirebirdConnection($connection, $database, $prefix, $config);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Usuarios del sistema legacy (tabla FBUSERSV4); ver config/auth.php.
        Auth::provider('legacy', fn ($app) => new UsuarioLegacyProvider($app['db']));
    }
}
