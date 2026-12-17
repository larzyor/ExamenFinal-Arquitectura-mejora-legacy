<?php

namespace Tests\Feature;

use App\Auth\UsuarioLegacy;
use App\Services\Almacen\AjustarStock;
use App\Services\Almacen\RegistrarMovimiento;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Permisos de las rutas reales por rol, sin consultar la base.
 */
class RolesTest extends TestCase
{
    protected bool $autenticar = false;

    private function como(string $categoria): static
    {
        return $this->actingAs(new UsuarioLegacy('PRUEBAS', 'Pruebas', $categoria));
    }

    public function test_almacen_solo_entra_a_almacen_y_ajuste(): void
    {
        $this->como('ALMACEN');

        $this->get('/almacen/nuevo')->assertOk();
        $this->get('/ajuste-stock')->assertOk();

        foreach (['/', '/estado', '/cuentas', '/cuentas/1', '/registros', '/registros/1'] as $url) {
            $this->get($url)->assertForbidden()->assertSee('no tiene permiso');
        }

        $this->getJson('/estado')->assertForbidden()->assertJsonPath('message', 'Tu usuario no tiene permiso para usar esta opción.');
    }

    public function test_otra_categoria_no_entra_a_ninguna_pagina(): void
    {
        $this->como('VENDEDOR');

        foreach (['/', '/cuentas', '/almacen/nuevo', '/ajuste-stock'] as $url) {
            $this->get($url)->assertForbidden()->assertSee('no tiene acceso');
        }

        $this->post('/almacen')->assertForbidden();
        $this->post('/ajuste-stock')->assertForbidden();
    }

    public function test_toda_ruta_con_sesion_declara_un_rol(): void
    {
        $sinRol = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($r) => in_array('auth', $r->gatherMiddleware(), true) && $r->getName() !== 'logout')
            ->reject(fn ($r) => collect($r->gatherMiddleware())->contains(fn ($m) => is_string($m) && str_starts_with($m, 'rol:')))
            ->map(fn ($r) => $r->uri());

        $this->assertSame([], $sinRol->values()->all());
    }

    public function test_el_menu_muestra_solo_lo_permitido(): void
    {
        $soloAdmin = [route('cuentas.index'), route('registros.index'), '>Estado</a>'];

        $admin = $this->como('ADMIN')->get('/ajuste-stock');
        $almacen = $this->como('ALMACEN')->get('/ajuste-stock');

        foreach ($soloAdmin as $texto) {
            $admin->assertSee($texto, false);
            $almacen->assertDontSee($texto, false);
        }

        $almacen->assertSee(route('almacen.create'), false)->assertSee(route('ajuste.index'), false);
    }

    public function test_almacen_no_es_enviado_al_detalle_del_registro_al_grabar(): void
    {
        $this->como('ALMACEN');

        $this->mock(RegistrarMovimiento::class)->shouldReceive('ejecutar')->once()->andReturn(900);
        $this->post('/almacen', ['tipo' => 'salida', 'usuario' => 'PRUEBAS', 'items' => [['producto' => 5, 'cantidad' => 1]]])
            ->assertRedirect(route('almacen.create'))->assertSessionHas('exito');

        $this->mock(AjustarStock::class)->shouldReceive('ejecutar')->once()->andReturn([
            'dual' => 900, 'noregs' => [900, 901], 'tipo' => 'salida', 'diferencia' => '-6.000000',
            'stock_anterior' => '10.000000', 'stock_nuevo' => '4.000000',
        ]);
        $this->postJson('/ajuste-stock', ['producto' => 5, 'stock' => '4'])->assertCreated()->assertJsonPath('url', null);
    }

    public function test_con_sesion_abierta_login_lleva_al_inicio_de_cada_rol(): void
    {
        $this->como('ADMIN')->get('/login')->assertRedirect(route('cuentas.index'));
        $this->como('ALMACEN')->get('/login')->assertRedirect(route('ajuste.index'));
    }

    public function test_la_aplicacion_usa_la_hora_de_lima(): void
    {
        $this->assertSame('America/Lima', date_default_timezone_get());
        $this->assertSame('-05:00', now()->format('P'));
    }
}
