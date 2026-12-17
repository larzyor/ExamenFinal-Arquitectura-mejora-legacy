<?php

namespace Tests\Unit;

use App\Auth\UsuarioLegacy;
use App\Http\Middleware\VerificarRol;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;
use ValueError;

class VerificarRolTest extends TestCase
{
    protected bool $autenticar = false;

    private function pasar(?string $categoria, string ...$roles): string
    {
        $peticion = Request::create('/x');
        $peticion->setUserResolver(fn () => $categoria === null ? null : new UsuarioLegacy('X', 'X', $categoria));

        return (new VerificarRol)->handle($peticion, fn () => new Response('paso'), ...$roles)->getContent();
    }

    #[DataProvider('permitidos')]
    public function test_deja_pasar(string $categoria, array $roles): void
    {
        $this->assertSame('paso', $this->pasar($categoria, ...$roles));
    }

    public static function permitidos(): array
    {
        return [
            'ADMIN en ruta de ADMIN' => ['ADMIN', ['ADMIN']],
            'ADMIN en ruta compartida' => ['ADMIN', ['ADMIN', 'ALMACEN']],
            'ALMACEN en ruta compartida' => ['ALMACEN', ['ADMIN', 'ALMACEN']],
            'categoría con espacios y minúsculas' => [' almacen ', ['ADMIN', 'ALMACEN']],
        ];
    }

    #[DataProvider('rechazados')]
    public function test_rechaza_con_403_y_mensaje(string $categoria, array $roles, string $mensaje): void
    {
        try {
            $this->pasar($categoria, ...$roles);
            $this->fail('Debió rechazar el acceso.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
            $this->assertSame($mensaje, $e->getMessage());
        }
    }

    public static function rechazados(): array
    {
        return [
            'ALMACEN en ruta de ADMIN' => ['ALMACEN', ['ADMIN'], 'Tu usuario no tiene permiso para usar esta opción.'],
            'VENDEDOR' => ['VENDEDOR', ['ADMIN', 'ALMACEN'], 'Tu usuario no tiene acceso a este sistema.'],
            'sin categoría' => ['', ['ADMIN', 'ALMACEN'], 'Tu usuario no tiene acceso a este sistema.'],
        ];
    }

    public function test_sin_sesion_pide_autenticarse(): void
    {
        $this->expectException(AuthenticationException::class);
        $this->pasar(null, 'ADMIN');
    }

    public function test_un_rol_mal_escrito_en_la_ruta_falla(): void
    {
        $this->expectException(ValueError::class);
        $this->pasar('ADMIN', 'ADMINISTRADOR');
    }
}
