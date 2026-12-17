<?php

namespace Tests\Feature;

use App\Enums\TipoMovimiento;
use App\Services\Almacen\DocumentoMovimiento;
use App\Services\Almacen\RegistrarMovimiento;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

/**
 * Formularios de Salidas y Entradas. El servicio se simula: nada se graba.
 */
class MovimientoDocumentoTest extends TestCase
{
    private function datos(array $cambios = []): array
    {
        return $cambios + [
            'envio' => (string) Str::uuid(),
            'documento' => '123456',
            'fecha' => now()->toDateString(),
            'turno' => '0',
            'movimiento' => 'merma',
            'texto' => 'POR CONTEO',
            'items' => [['producto' => 5, 'cantidad' => '4']],
        ];
    }

    private function servicio(): MockInterface
    {
        return $this->mock(RegistrarMovimiento::class);
    }

    public function test_pantalla_de_salidas(): void
    {
        $this->get('/salidas')->assertOk()
            ->assertSeeInOrder(['Nº Doc', 'Fecha', 'Turno', 'Mañana', 'Detalle Mov.', 'Merma', 'Productos'])
            ->assertSee('value="'.now('America/Lima')->toDateString().'"', false)
            ->assertSee('name="viewport"', false);
    }

    public function test_pantalla_de_entradas(): void
    {
        $this->get('/entradas')->assertOk()->assertSee('Entradas')->assertSee('máximo 20')->assertDontSee('Merma');
    }

    public function test_los_archivos_estaticos_existen(): void
    {
        $this->assertFileExists(public_path('css/app.css'));
        $this->assertFileExists(public_path('css/movimientos.css'));
        $this->assertFileExists(public_path('js/movimiento.js'));
    }

    public function test_los_estilos_de_movimientos_se_cargan_despues_de_los_generales(): void
    {
        $this->get('/salidas')->assertSeeInOrder([asset('css/app.css'), asset('css/movimientos.css')], false);
    }

    public function test_pasa_al_servicio_el_documento_y_el_usuario_de_la_sesion(): void
    {
        // Se corta antes de redirigir: el destino consulta la base.
        $this->servicio()->shouldReceive('ejecutar')->once()
            ->withArgs(function ($tipo, $items, $usuario, $fecha, DocumentoMovimiento $doc) {
                $this->assertSame(TipoMovimiento::Salida, $tipo);
                $this->assertSame('4', $items[0]['cantidad']);
                $this->assertSame('PRUEBAS', $usuario);
                $this->assertSame('2026-12-01', $fecha->toDateString());
                $this->assertEquals(new DocumentoMovimiento('Merma', 'POR CONTEO', '123456', '593109', 0), $doc);

                return true;
            })
            ->andThrow(ValidationException::withMessages(['items' => 'fin']));

        $this->post('/salidas', $this->datos(['fecha' => '2026-12-01', 'usuario' => 'OTRO']))->assertSessionHasErrors(['items' => 'fin']);
    }

    public function test_la_entrada_usa_su_contrapartida_configurada(): void
    {
        config(['inventario.documentos.entrada.movimientos.entradas.cuenta' => '9999']);

        $this->servicio()->shouldReceive('ejecutar')->once()
            ->withArgs(fn ($tipo, $i, $u, $f, $doc) => $tipo === TipoMovimiento::Entrada && $doc->cuentaContrapartida === '9999' && $doc->movimiento === 'Entradas')
            ->andThrow(ValidationException::withMessages(['items' => 'fin']));

        $this->post('/entradas', $this->datos(['movimiento' => 'entradas']))->assertSessionHasErrors(['items' => 'fin']);
    }

    #[DataProvider('invalidos')]
    public function test_rechaza_datos_invalidos(string $campo, mixed $valor, ?string $error = null): void
    {
        $this->servicio()->shouldNotReceive('ejecutar');

        $this->post('/salidas', $this->datos([$campo => $valor]))->assertSessionHasErrors($error ?? $campo);
    }

    public static function invalidos(): array
    {
        return [
            'sin documento' => ['documento', ''],
            'documento con punto y coma' => ['documento', '1;2'],
            'fecha futura' => ['fecha', '2999-01-01'],
            'turno no configurado' => ['turno', '7'],
            'movimiento de la otra pantalla' => ['movimiento', 'entradas'],
            'texto con emoji' => ['texto', 'ROTO 😀'],
            'texto con salto de línea' => ['texto', "A\nB"],
            'sin productos' => ['items', []],
            'cantidad cero' => ['items', [['producto' => 5, 'cantidad' => '0']], 'items.0.cantidad'],
            'cinco decimales' => ['items', [['producto' => 5, 'cantidad' => '1.12345']], 'items.0.cantidad'],
        ];
    }

    public function test_entradas_limita_a_20_productos(): void
    {
        $this->servicio()->shouldNotReceive('ejecutar');
        $items = array_fill(0, 21, ['producto' => 5, 'cantidad' => '1']);

        $this->post('/entradas', $this->datos(['movimiento' => 'entradas', 'items' => $items]))->assertSessionHasErrors('items');
    }

    public function test_un_envio_repetido_no_graba_dos_veces(): void
    {
        $datos = $this->datos();
        cache()->add('movimiento.envio.'.$datos['envio'], true, 60);
        $this->servicio()->shouldNotReceive('ejecutar');

        $this->post('/salidas', $datos)->assertSessionHasErrors('envio');
    }

    public function test_si_la_grabacion_falla_se_puede_reintentar(): void
    {
        $datos = $this->datos();
        $this->servicio()->shouldReceive('ejecutar')->twice()->andThrow(new RuntimeException('falla'));

        $this->post('/salidas', $datos)->assertServerError();
        $this->post('/salidas', $datos)->assertServerError();
    }
}
