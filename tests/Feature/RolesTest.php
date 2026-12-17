<?php

namespace Tests\Feature;

use App\Auth\UsuarioLegacy;
use App\Services\Almacen\AjustarStock;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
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

    public function test_almacen_solo_entra_a_ajuste(): void
    {
        $this->como('ALMACEN');

        $this->get('/ajuste-stock')->assertOk();

        foreach (['/', '/estado', '/cuentas', '/cuentas/1', '/registros', '/registros/1', '/almacen/nuevo', '/salidas', '/entradas', '/movimientos/productos?q=leche'] as $url) {
            $this->get($url)->assertForbidden()->assertSee('no tiene permiso');
        }

        $this->post('/salidas')->assertForbidden();
        $this->post('/entradas')->assertForbidden();
        $this->post('/almacen')->assertForbidden();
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

    /** @return array<string, string> texto => dirección de cada enlace del menú, en orden */
    private function enlacesDelMenu(string $html): array
    {
        return $this->enlaces($html, '//*[@id="menuPrincipal"]//ul//a');
    }

    /** @return array<string, string> */
    private function enlaces(string $html, string $ruta): array
    {
        $documento = new \DOMDocument;
        @$documento->loadHTML('<?xml encoding="utf-8"?>'.$html);

        $enlaces = [];
        foreach ((new \DOMXPath($documento))->query($ruta) as $enlace) {
            $enlaces[trim($enlace->textContent)] = $enlace->getAttribute('href');
        }

        return $enlaces;
    }

    public function test_el_menu_muestra_solo_lo_permitido(): void
    {
        $admin = $this->como('ADMIN')->get('/ajuste-stock')->assertOk()->getContent();
        $almacen = $this->como('ALMACEN')->get('/ajuste-stock')->assertOk()->getContent();

        // Listas exactas: falla si falta un enlace, si sobra uno o si apunta a otra página.
        $this->assertSame([
            'Estado' => route('estado'),
            'Cuentas' => route('cuentas.index'),
            'Registros' => route('registros.index'),
            'Salidas' => route('salidas.create'),
            'Entradas' => route('entradas.create'),
            'Movimiento rápido' => route('almacen.create'),
            'Traslados' => route('traslados.create'),
            'Ajuste de stock' => route('ajuste.index'),
            'Almacenes' => route('almacenes.index'),
        ], $this->enlacesDelMenu($admin));

        $this->assertSame([
            'Traslados' => route('traslados.create'),
            'Ajuste de stock' => route('ajuste.index'),
            'Almacenes' => route('almacenes.index'),
        ], $this->enlacesDelMenu($almacen));

        // Tampoco en el resto de la página.
        foreach (['cuentas.index', 'registros.index', 'salidas.create', 'entradas.create', 'almacen.create'] as $ruta) {
            $this->assertStringNotContainsString(route($ruta), $almacen);
        }
    }

    public function test_la_marca_lleva_al_inicio_de_cada_rol(): void
    {
        foreach (['ADMIN' => 'cuentas.index', 'ALMACEN' => 'ajuste.index'] as $categoria => $inicio) {
            $html = $this->como($categoria)->get('/ajuste-stock')->getContent();

            $this->assertSame(['Market Campo Verde' => route($inicio)], $this->enlaces($html, '//a[contains(@class, "navbar-brand")]'));
        }
    }

    public function test_el_menu_coincide_con_los_permisos_de_las_rutas(): void
    {
        $rolesDeRuta = collect(Route::getRoutes()->getRoutes())->mapWithKeys(fn ($r) => [
            (string) $r->getName() => collect($r->gatherMiddleware())
                ->filter(fn ($m) => is_string($m) && str_starts_with($m, 'rol:'))
                ->flatMap(fn ($m) => explode(',', substr($m, 4)))->all(),
        ])->filter();

        foreach (config('acceso.menu') as $enlace) {
            $this->assertTrue(Route::has($enlace['ruta']), "La ruta {$enlace['ruta']} del menú no existe.");
            $this->assertSame($rolesDeRuta[$enlace['ruta']], $enlace['roles'], $enlace['ruta']);
        }

        // El layout usa acceso.roles para abrir cada página: debe decir lo mismo que routes/web.php.
        foreach ($rolesDeRuta as $nombre => $roles) {
            $segunLayout = array_keys(array_filter(config('acceso.roles'), fn ($patrones) => Str::is($patrones, $nombre)));
            $this->assertSame($roles, $segunLayout, $nombre);
        }
    }

    public function test_almacen_no_recibe_el_enlace_al_detalle_del_registro(): void
    {
        $this->como('ALMACEN');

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
