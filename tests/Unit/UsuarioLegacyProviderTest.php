<?php

namespace Tests\Unit;

use App\Auth\UsuarioLegacy;
use App\Auth\UsuarioLegacyProvider;
use App\Enums\Rol;
use App\Support\LegacyCipher;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\FbusersSimulada;

class UsuarioLegacyProviderTest extends TestCase
{
    private FbusersSimulada $tabla;

    private UsuarioLegacyProvider $provider;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tabla = new FbusersSimulada;
        $this->provider = new UsuarioLegacyProvider($this->tabla->resolver());
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_busca_por_nick_sin_distinguir_mayusculas_ni_espacios(): void
    {
        $usuario = $this->provider->retrieveByCredentials(['username' => ' jefa  ', 'password' => 'x']);

        $this->assertInstanceOf(UsuarioLegacy::class, $usuario);
        $this->assertSame('JEFA', $usuario->nick);
        $this->assertSame('Rosa', $usuario->nombre);
        $this->assertSame('ADMIN', $usuario->categoria);
        $this->assertSame(Rol::Admin, $usuario->rol());
    }

    public function test_recupera_al_usuario_de_la_sesion(): void
    {
        $this->assertSame('ALMA', $this->provider->retrieveById('ALMA')->getAuthIdentifier());
        $this->assertNull($this->provider->retrieveById('NO_EXISTE'));
    }

    #[DataProvider('nicksImposibles')]
    public function test_no_consulta_la_base_con_nicks_imposibles(string $nick): void
    {
        $this->assertNull($this->provider->retrieveByCredentials(['username' => $nick]));
        $this->assertSame([], $this->tabla->consultas);
    }

    public static function nicksImposibles(): array
    {
        return [
            'vacío' => ['   '],
            'más largo que la columna' => [str_repeat('A', 33)],
            'fuera de WIN1252' => ['ANA😀'],
            'UTF-8 inválido' => ["ANA\xFF"],
        ];
    }

    public function test_acepta_nicks_con_enie(): void
    {
        $this->provider->retrieveByCredentials(['username' => 'muñoz']);

        $this->assertSame(['MUÑOZ'], $this->tabla->consultas[0][1]);
    }

    public function test_valida_la_clave_con_el_cifrado_del_legacy(): void
    {
        $usuario = $this->provider->retrieveById('JEFA');

        $this->assertTrue($this->provider->validateCredentials($usuario, ['password' => FbusersSimulada::CLAVE]));
        $this->assertFalse($this->provider->validateCredentials($usuario, ['password' => 'clave;2026']));
        $this->assertFalse($this->provider->validateCredentials($usuario, ['password' => '']));
        // El texto cifrado tal como está en la tabla no sirve como clave.
        $this->assertFalse($this->provider->validateCredentials($usuario, ['password' => LegacyCipher::encrypt(FbusersSimulada::CLAVE)]));
    }

    public function test_un_usuario_sin_clave_no_puede_ingresar(): void
    {
        foreach (['SINCLAVE', 'VACIA'] as $nick) {
            $usuario = $this->provider->retrieveById($nick);

            $this->assertFalse($this->provider->validateCredentials($usuario, ['password' => '']));
            $this->assertFalse($this->provider->validateCredentials($usuario, ['password' => 'x']));
        }
    }

    public function test_la_clave_no_queda_en_el_usuario_ni_en_los_parametros_sql(): void
    {
        $usuario = $this->provider->retrieveByCredentials(['username' => 'JEFA', 'password' => FbusersSimulada::CLAVE]);
        $this->provider->validateCredentials($usuario, ['password' => FbusersSimulada::CLAVE]);

        $cifrada = LegacyCipher::encrypt(FbusersSimulada::CLAVE);
        $volcado = print_r($usuario, true).serialize($usuario).json_encode($usuario).$usuario->getAuthPassword()
            .print_r($this->tabla->consultas, true);

        $this->assertStringNotContainsString($cifrada, $volcado);
        $this->assertStringNotContainsString(FbusersSimulada::CLAVE, $volcado);
    }

    public function test_no_admite_mantener_sesion_ni_cambia_la_clave(): void
    {
        $usuario = $this->provider->retrieveById('JEFA');
        $this->tabla->consultas = [];

        $this->assertNull($this->provider->retrieveByToken('JEFA', 'token'));
        $this->provider->updateRememberToken($usuario, 'token');
        $this->provider->rehashPasswordIfRequired($usuario, ['password' => 'x'], true);

        $this->assertSame([], $this->tabla->consultas);
    }
}
