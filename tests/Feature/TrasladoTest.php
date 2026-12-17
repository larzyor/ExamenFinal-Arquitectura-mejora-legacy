<?php

namespace Tests\Feature;

use App\Auth\UsuarioLegacy;
use App\Services\Almacen\CatalogoAlmacenes;
use App\Services\Almacen\RegistrarMovimiento;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Pantallas Traslados y Almacenes y buscador JSON. Los servicios se simulan: no se consulta ni se graba nada.
 */
class TrasladoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(new UsuarioLegacy('ALMA', 'Luis', 'ALMACEN'));
    }

    private function datos(array $cambios = []): array
    {
        return $cambios + [
            'envio' => (string) Str::uuid(), 'origen' => '1363', 'destino' => '1364', 'cantidad' => '2', 'fecha' => '2026-12-16',
        ];
    }

    private function simularAlmacenes(): void
    {
        $this->mock(CatalogoAlmacenes::class)->shouldReceive('resumen')->once()->andReturn([
            ['cuenta' => '20801', 'nombre' => 'Market Campo Verde', 'productos' => 3439, 'stock' => '9154.3534'],
        ]);
    }

    #[DataProvider('roles')]
    public function test_pantallas_para_admin_y_almacen(string $categoria): void
    {
        $this->actingAs(new UsuarioLegacy('X', 'X', $categoria));

        $this->simularAlmacenes();
        $this->get('/traslados')->assertOk()
            ->assertSeeInOrder(['Producto origen', '20801 Market Campo Verde', 'Producto destino', 'Cantidad', 'Fecha', 'Registrar'])
            ->assertSee(route('almacenes.index'), false);

        $this->simularAlmacenes();
        $this->get('/almacenes')->assertOk()->assertSeeInOrder(['20801', 'Market Campo Verde', '3,439', '9,154.3534']);
    }

    public static function roles(): array
    {
        return ['ADMIN' => ['ADMIN'], 'ALMACEN' => ['ALMACEN']];
    }

    public function test_otras_categorias_no_entran(): void
    {
        $this->actingAs(new UsuarioLegacy('X', 'X', 'VENDEDOR'));

        foreach (['/traslados', '/almacenes', '/productos/buscar?q=agua'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->post('/traslados', $this->datos())->assertForbidden();
    }

    public function test_buscador_json(): void
    {
        $this->mock(CatalogoAlmacenes::class)->shouldReceive('buscar')->once()->with('ajinomen;Gallina', '20801')->andReturn([['noreg' => 1363]]);

        $this->getJson('/productos/buscar?q=ajinomen;Gallina&almacen=20801')->assertOk()->assertExactJson([['noreg' => 1363]]);
        $this->getJson('/productos/buscar')->assertJsonValidationErrors('q');
        $this->getJson('/productos/buscar?q=a&almacen=x')->assertJsonValidationErrors('almacen');
    }

    public function test_el_buscador_acepta_almacen_vacio(): void
    {
        $this->mock(CatalogoAlmacenes::class)->shouldReceive('buscar')->once()->with('agua', null)->andReturn([]);

        $this->getJson('/productos/buscar?q=agua&almacen=')->assertOk();
    }

    public function test_registra_con_el_usuario_de_la_sesion(): void
    {
        $this->mock(RegistrarMovimiento::class)->shouldReceive('trasladar')->once()
            ->withArgs(fn ($o, $d, $c, $u, $f) => [$o, $d, $c, $u, $f->toDateString()] === [1363, 1364, '2', 'ALMA', '2026-12-16'])
            ->andReturn(642955);

        $this->post('/traslados', $this->datos())->assertRedirect(route('traslados.create'))
            ->assertSessionHas('exito', 'Traslado registrado: DUAL 642955.');
    }

    #[DataProvider('invalidos')]
    public function test_rechaza_datos_invalidos(string $campo, mixed $valor): void
    {
        $this->mock(RegistrarMovimiento::class)->shouldNotReceive('trasladar');

        $this->post('/traslados', $this->datos([$campo => $valor]))->assertSessionHasErrors($campo);
    }

    public static function invalidos(): array
    {
        return [
            'sin origen' => ['origen', ''],
            'mismo producto' => ['destino', '1363'],
            'cantidad cero' => ['cantidad', '0'],
            'cinco decimales' => ['cantidad', '1.12345'],
            'fecha futura' => ['fecha', '2999-01-01'],
        ];
    }

    public function test_un_envio_repetido_no_graba_dos_veces_pero_un_rechazo_se_puede_corregir(): void
    {
        $datos = $this->datos();
        $this->mock(RegistrarMovimiento::class)->shouldReceive('trasladar')->twice()
            ->andReturnUsing(function ($o, $d, $cantidad) {
                return $cantidad === '9' ? throw ValidationException::withMessages(['cantidad' => 'Stock insuficiente']) : 642955;
            });

        $this->post('/traslados', ['cantidad' => '9'] + $datos)->assertSessionHasErrors('cantidad');
        $this->post('/traslados', $datos)->assertSessionHas('exito');
        $this->post('/traslados', $datos)->assertSessionHasErrors('envio');
    }
}
