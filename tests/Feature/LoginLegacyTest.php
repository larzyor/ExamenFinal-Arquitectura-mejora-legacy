<?php

namespace Tests\Feature;

use App\Auth\UsuarioLegacyProvider;
use App\Http\Controllers\Auth\LoginController;
use App\Support\LegacyCipher;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Tests\Support\FbusersSimulada;
use Tests\TestCase;

/**
 * Ingreso completo por HTTP contra una tabla FBUSERSV4 simulada (no requiere Firebird).
 */
class LoginLegacyTest extends TestCase
{
    protected bool $autenticar = false;

    private FbusersSimulada $tabla;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tabla = new FbusersSimulada;
        $resolver = $this->tabla->resolver();
        Auth::provider('legacy', fn () => new UsuarioLegacyProvider($resolver));
    }

    private function ingresar(string $usuario, string $clave = FbusersSimulada::CLAVE)
    {
        return $this->post('/login', ['username' => $usuario, 'password' => $clave]);
    }

    public function test_admin_ingresa_y_vuelve_a_la_pagina_que_pidio(): void
    {
        $this->ingresar('jefa ')->assertRedirect(route('cuentas.index'));
        $this->assertSame('JEFA', Auth::user()->nick);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        $this->get('/registros')->assertRedirect('/login');
        $this->ingresar('JEFA')->assertRedirect('/registros');
    }

    public function test_almacen_ingresa_a_ajuste_aunque_pidiera_otra_pagina(): void
    {
        $this->get('/cuentas')->assertRedirect('/login');

        $this->ingresar('ALMA')->assertRedirect(route('ajuste.index'));
        $this->get('/ajuste-stock')->assertOk()
            ->assertSeeInOrder(['>Luis</span>', '>ALMACEN</small>'], false);
    }

    public function test_vendedor_no_ingresa_y_ve_el_motivo(): void
    {
        $this->from('/login')->followingRedirects()->post('/login', ['username' => 'VENDE', 'password' => FbusersSimulada::CLAVE])
            ->assertSee('Tu usuario no tiene acceso a este sistema.');

        $this->assertGuest();
    }

    public function test_con_clave_incorrecta_no_revela_si_el_usuario_existe(): void
    {
        foreach (['JEFA', 'VENDE', 'NO_EXISTE'] as $usuario) {
            $this->ingresar($usuario, 'incorrecta')
                ->assertSessionHasErrors(['username' => 'Usuario o contraseña incorrectos.']);
            $this->assertGuest();
        }
    }

    public function test_bloquea_tras_varios_intentos_fallidos(): void
    {
        for ($i = 0; $i < LoginController::MAX_INTENTOS; $i++) {
            $this->ingresar('JEFA', 'incorrecta');
        }

        $this->ingresar('JEFA')->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_si_el_legacy_quita_el_acceso_la_sesion_abierta_deja_de_servir(): void
    {
        $this->ingresar('ALMA');
        $this->tabla->filas['ALMA']['CATEGORIA'] = 'VENDEDOR';
        Auth::forgetGuards();

        $this->get('/ajuste-stock')->assertForbidden()
            ->assertSee('Tu usuario no tiene acceso a este sistema.')
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('Cerrar sesión');
    }

    public function test_la_clave_no_aparece_en_logs_sesion_ni_respuestas(): void
    {
        $logs = '';
        Event::listen(MessageLogged::class, function (MessageLogged $e) use (&$logs) {
            $logs .= $e->message.print_r($e->context, true);
        });

        $salida = '';
        foreach (['VENDE', 'JEFA'] as $usuario) {
            $salida .= $this->ingresar($usuario)->getContent().serialize(session()->all());
        }
        $salida .= $this->get('/almacen/nuevo')->assertOk()->getContent().$logs;

        $this->assertStringNotContainsString(FbusersSimulada::CLAVE, $salida);
        $this->assertStringNotContainsString(LegacyCipher::encrypt(FbusersSimulada::CLAVE), $salida);
    }
}
