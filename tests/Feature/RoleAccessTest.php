<?php

namespace Tests\Feature;

use App\Auth\UsuarioLegacy;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    protected bool $autenticar = false;

    public function test_admin_ve_todos_los_modulos_en_el_menu_y_accesos_rapidos(): void
    {
        $this->registrarRutasDePrueba();
        $this->actingAs($this->usuarioConRol('ADMIN'));

        $respuesta = $this->get('/_pruebas/roles/admin')
            ->assertOk()
            ->assertSee('Cuentas')
            ->assertSee('Salidas')
            ->assertSee('Entradas')
            ->assertSee('Movimiento rápido')
            ->assertSee('Traslados')
            ->assertSee('Ajuste de stock')
            ->assertSee('Almacenes');

        foreach ([
            'estado', 'cuentas.index', 'salidas.create', 'entradas.create',
            'almacen.create', 'ajuste.index', 'traslados.create', 'almacenes.index',
        ] as $nombreRuta) {
            $this->assertStringContainsString(
                'href="'.route($nombreRuta).'"',
                $respuesta->getContent()
            );
        }

        $this->assertRutasOpcionalesEnlazadas($respuesta->getContent());
    }

    public function test_almacen_solo_ve_sus_modulos_autorizados(): void
    {
        $this->registrarRutasDePrueba();
        $this->actingAs($this->usuarioConRol('ALMACEN'));

        $respuesta = $this->get('/_pruebas/roles/almacen')
            ->assertOk()
            ->assertSee('Ajuste de stock')
            ->assertSee('Traslados')
            ->assertSee('Almacenes')
            ->assertDontSee('Cuentas')
            ->assertDontSee('Entradas')
            ->assertDontSee('Movimiento rápido')
            ->assertDontSee('Salidas');

        $this->assertStringContainsString(
            'href="'.route('ajuste.index').'"',
            $respuesta->getContent()
        );
        $this->assertStringNotContainsString(
            'href="'.route('cuentas.index').'"',
            $respuesta->getContent()
        );
        $this->assertStringNotContainsString(
            'href="'.route('registros.index').'"',
            $respuesta->getContent()
        );
        $this->assertStringNotContainsString(
            'href="'.route('almacen.create').'"',
            $respuesta->getContent()
        );
        $this->assertRutasOpcionalesEnlazadas($respuesta->getContent());
    }

    public function test_almacen_recibe_acceso_denegado_en_una_ruta_administrativa(): void
    {
        $this->registrarRutasDePrueba();
        $this->actingAs($this->usuarioConRol('ALMACEN'));

        $this->get('/_pruebas/roles/admin')
            ->assertForbidden();
    }

    public function test_usuario_sin_sesion_es_redirigido_al_login(): void
    {
        $this->registrarRutasDePrueba();

        $this->get('/_pruebas/roles/admin')
            ->assertRedirect(route('login'));
    }

    public function test_un_rol_desconocido_es_denegado_por_defecto(): void
    {
        $this->registrarRutasDePrueba();
        $this->actingAs($this->usuarioConRol('VISITANTE'));

        $this->get('/_pruebas/roles/almacen')
            ->assertForbidden();
    }

    public function test_inicio_es_accesible_para_admin_y_almacen(): void
    {
        foreach (['ADMIN', 'ALMACEN'] as $rol) {
            $this->actingAs($this->usuarioConRol($rol))
                ->get(route('inicio'))
                ->assertOk()
                ->assertSee('Bienvenido a Market Campo Verde');
        }
    }

    public function test_cerrar_sesion_elimina_autenticacion_y_datos_de_interfaz(): void
    {
        $this->actingAs($this->usuarioConRol('ADMIN'))
            ->withSession(['categoria' => 'ADMIN', 'usuario' => 'PRUEBAS'])
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertFalse(session()->has('categoria'));
        $this->assertFalse(session()->has('usuario'));
    }

    private function registrarRutasDePrueba(): void
    {
        Route::get('/_pruebas/roles/admin', fn () => view('inicio'))
            ->middleware(['web', 'auth'])
            ->name('cuentas.prueba-rol');

        Route::get('/_pruebas/roles/almacen', fn () => view('inicio'))
            ->middleware(['web', 'auth'])
            ->name('ajuste.prueba-rol');
    }

    private function usuarioConRol(string $rol): UsuarioLegacy
    {
        return new UsuarioLegacy('PRUEBAS', 'Usuario de pruebas', $rol);
    }

    private function assertRutasOpcionalesEnlazadas(string $contenido): void
    {
        foreach (['traslados.create', 'almacenes.index'] as $nombreRuta) {
            $destino = Route::has($nombreRuta) ? route($nombreRuta) : '#';

            $this->assertStringContainsString('href="'.$destino.'"', $contenido);
        }
    }
}
