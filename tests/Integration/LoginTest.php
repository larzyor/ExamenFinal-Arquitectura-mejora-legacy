<?php

namespace Tests\Integration;

use App\Support\LegacyCipher;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Throwable;

/**
 * Login real contra FBUSERSV4 de la copia de pruebas. Solo lectura; se omite si no hay conexión.
 * Las claves se descifran en memoria y nunca se muestran, ni siquiera si una prueba falla.
 */
class LoginTest extends TestCase
{
    protected bool $autenticar = false;

    protected function setUp(): void
    {
        parent::setUp();

        try {
            DB::connection('firebird')->getPdo();
        } catch (Throwable $e) {
            $this->markTestSkipped('Copia de pruebas no disponible: '.$e->getMessage());
        }
    }

    /** @return array{username: string, password: string} */
    private function credenciales(string $categoria): array
    {
        $fila = DB::connection('firebird')->selectOne(
            'SELECT FIRST 1 NICK, CLAVE FROM FBUSERSV4 WHERE CATEGORIA = ? AND CLAVE IS NOT NULL ORDER BY NICK',
            [$categoria]
        );

        if (! $fila) {
            $this->markTestSkipped("No hay usuarios $categoria en la copia de pruebas.");
        }

        return ['username' => trim($fila->NICK), 'password' => LegacyCipher::decrypt(rtrim($fila->CLAVE))];
    }

    public function test_admin_ingresa_con_su_clave_del_legacy(): void
    {
        $datos = $this->credenciales('ADMIN');

        $this->post('/login', ['username' => mb_strtolower($datos['username']).'  '] + $datos)
            ->assertRedirect(route('cuentas.index'));

        $this->assertSame($datos['username'], Auth::user()->nick);
        $this->assertTrue(Auth::user()->esAdmin());
    }

    public function test_almacen_ingresa_con_su_clave_del_legacy(): void
    {
        $this->post('/login', $this->credenciales('ALMACEN'))->assertRedirect(route('ajuste.index'));
        $this->assertAuthenticated();
    }

    public function test_vendedor_no_ingresa(): void
    {
        $this->post('/login', $this->credenciales('VENDEDOR'))->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_clave_incorrecta(): void
    {
        $this->post('/login', ['password' => 'incorrecta'] + $this->credenciales('ADMIN'))
            ->assertSessionHasErrors(['username' => 'Usuario o contraseña incorrectos.']);
        $this->assertGuest();
    }
}
