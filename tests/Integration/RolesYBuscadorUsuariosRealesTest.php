<?php

namespace Tests\Integration;

use App\Support\LegacyCipher;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Throwable;

/**
 * Requisito a (roles) y buscador, con usuarios REALES de FBUSERSV4 en la copia STORE_PRUEBAS.
 * A diferencia de las pruebas Feature, no se simula el usuario: se entra por /login con la clave del legacy.
 *
 * Enunciado: "el rol ADMIN tenga acceso a todo y el ALMACEN solo a ajuste de stock, traslado y almacenes".
 * El usuario ALMACEN de prueba se crea con docs/bd/sql/crear-usuario-almacen-prueba.sql (solo en la copia).
 * Las claves no se escriben aquí: se leen de FBUSERSV4 y se descifran con el algoritmo de cifrado.pas.
 */
class RolesYBuscadorUsuariosRealesTest extends TestCase
{
    private const SOLO_ADMIN = ['/', '/cuentas', '/registros', '/almacen/nuevo', '/salidas', '/entradas'];

    private const ADMIN_Y_ALMACEN = ['/ajuste-stock', '/traslados', '/almacenes'];

    /** Se entra con el login real, sin la sesión automática de ADMIN del TestCase. */
    protected bool $autenticar = false;

    protected function setUp(): void
    {
        parent::setUp();

        if (! $this->usaBaseDePruebas()) {
            $this->markTestSkipped('Solo contra una base *PRUEBAS*.');
        }

        try {
            DB::connection('firebird')->getPdo();
        } catch (Throwable $e) {
            $this->markTestSkipped('Copia de pruebas no disponible: '.$e->getMessage());
        }
    }

    /** @return array{0: string, 1: string} [nick, clave en claro] del primer usuario de esa categoría */
    private function usuarioReal(string $categoria): array
    {
        $fila = DB::connection('firebird')->table('FBUSERSV4')
            ->whereRaw('TRIM(CATEGORIA) = ?', [$categoria])->orderBy('NICK')->first(['NICK', 'CLAVE']);

        if (! $fila) {
            $this->markTestSkipped("No hay usuario $categoria en la copia: ejecuta docs/bd/sql/crear-usuario-almacen-prueba.sql en STORE_PRUEBAS.");
        }

        $cifrada = rtrim((string) $fila->CLAVE);
        $clave = LegacyCipher::decrypt($cifrada);

        if (LegacyCipher::encrypt($clave) !== $cifrada) {
            $this->markTestSkipped("La clave de $categoria usa un carácter que el cifrado legacy no permite recuperar.");
        }

        return [rtrim((string) $fila->NICK), $clave];
    }

    private function entrarComo(string $categoria): void
    {
        [$nick, $clave] = $this->usuarioReal($categoria);
        $this->post('/login', ['username' => $nick, 'password' => $clave])->assertRedirect();
        $this->assertAuthenticated();
    }

    public function test_admin_real_entra_a_todas_las_pantallas(): void
    {
        $this->entrarComo('ADMIN');

        foreach (array_merge(self::ADMIN_Y_ALMACEN, self::SOLO_ADMIN) as $url) {
            $this->assertSame(200, $this->get($url)->getStatusCode(), "ADMIN debe entrar a $url");
        }
    }

    public function test_almacen_real_solo_entra_a_ajuste_traslados_y_almacenes(): void
    {
        $this->entrarComo('ALMACEN');

        foreach (self::ADMIN_Y_ALMACEN as $url) {
            $this->assertSame(200, $this->get($url)->getStatusCode(), "ALMACEN debe entrar a $url");
        }
        foreach (self::SOLO_ADMIN as $url) {
            $this->assertSame(403, $this->get($url)->getStatusCode(), "ALMACEN no debe entrar a $url");
        }
    }

    /** Buscador.jpg: almacén 20801, "ajinomen;Gallina" muestra estos 4 productos, PU 4.5, unidad NIU. */
    public function test_buscador_con_punto_y_coma_igual_a_la_pantalla_del_legacy(): void
    {
        $this->entrarComo('ALMACEN');
        $esperados = [
            'Ajinomen Gallina 50g',
            'Ajinomen Gallina Picante 50g',
            'Ajinomen Sabor Gallina 51gr NO USAR',
            'Ajinomen Sabor Gallina Picante 51gr. NO USAR',
        ];

        $buscar = fn (string $q) => $this->getJson('/productos/buscar?almacen=20801&q='.urlencode($q))->assertOk()->json();

        $resultado = $buscar('ajinomen;Gallina');
        $this->assertSame($esperados, array_map(fn ($p) => trim($p['descripcion']), $resultado));
        foreach ($resultado as $p) {
            $this->assertEqualsWithDelta(4.5, (float) $p['precio'], 0.000001);
            $this->assertSame('NIU', trim($p['unidad']));
        }

        // Todos los términos, en cualquier orden y sin distinguir mayúsculas.
        $this->assertSame($esperados, array_map(fn ($p) => trim($p['descripcion']), $buscar('GALLINA;ajinomen')));
        $this->assertSame(
            ['Ajinomen Gallina Picante 50g', 'Ajinomen Sabor Gallina Picante 51gr. NO USAR'],
            array_map(fn ($p) => trim($p['descripcion']), $buscar('ajinomen; gallina ;picante')),
        );
        $this->assertSame([], $buscar('ajinomen;Gallina;noexiste'));
    }
}
