<?php

namespace Tests\Unit;

use App\Services\Almacen\CatalogoAlmacenes;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\ConnectionResolverInterface;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CatalogoAlmacenesTest extends TestCase
{
    /** @var list<array{0: string, 1: array}> */
    private array $consultas = [];

    private function catalogo(array $filas = []): CatalogoAlmacenes
    {
        $conexion = Mockery::mock(ConnectionInterface::class);
        $conexion->shouldReceive('select')->andReturnUsing(function (string $sql, array $parametros) use ($filas) {
            $this->consultas[] = [$sql, $parametros];

            return $filas;
        });

        $resolver = Mockery::mock(ConnectionResolverInterface::class);
        $resolver->shouldReceive('connection')->with('firebird')->andReturn($conexion);

        return new CatalogoAlmacenes($resolver);
    }

    #[DataProvider('textos')]
    public function test_separa_los_terminos(string $texto, array $esperado): void
    {
        $this->assertSame($esperado, CatalogoAlmacenes::terminos($texto));
    }

    public static function textos(): array
    {
        return [
            'ejemplo del legacy' => ['ajinomen;Gallina', ['ajinomen', 'Gallina']],
            'un término con espacios internos' => ['agua  san luis', ['agua san luis']],
            'espacios y separadores de más' => [' ;ajinomen ; ; gallina; ', ['ajinomen', 'gallina']],
            'repetidos' => ['Café;CAFÉ', ['Café']],
            'solo separadores' => [' ; ;; ', []],
            'vacío' => ['', []],
            'como máximo ocho' => ['a;b;c;d;e;f;g;h;i;j', ['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h']],
        ];
    }

    public function test_una_sola_consulta_que_exige_todos_los_terminos(): void
    {
        $productos = $this->catalogo([(object) [
            'NOREG' => 1363, 'LINK' => '2080100000053', 'PRODUCTO' => '7754487002875', 'DETALLE' => 'Ajinomen Gallina 50g ',
            'PU' => '4.500000', 'CANTIDAD' => '7.000000', 'UNIDAD' => 'NIU', 'ALMACEN' => 'Market Campo Verde',
        ]])->buscar('ajinomen;Gallina');

        $this->assertSame([[
            'noreg' => 1363, 'cuenta' => '2080100000053', 'codigo' => '7754487002875', 'descripcion' => 'Ajinomen Gallina 50g',
            'precio' => '4.5', 'stock' => '7', 'unidad' => 'NIU', 'almacen' => 'Market Campo Verde',
        ]], $productos);

        $this->assertCount(1, $this->consultas);
        [$sql, $parametros] = $this->consultas[0];
        $this->assertStringContainsString('SELECT FIRST 50 ', $sql);
        $this->assertSame(2, substr_count($sql, ' AND (P.DETALLE COLLATE WIN_PTBR CONTAINING ?'));
        $this->assertSame(substr_count($sql, '?'), count($parametros));
        $this->assertSame(['208', 'ajinomen'], array_slice($parametros, 0, 2));
        $this->assertStringNotContainsString('ajinomen', $sql, 'El texto del usuario solo viaja como parámetro.');
    }

    public function test_filtra_por_almacen(): void
    {
        $this->catalogo()->buscar('agua', '20801');

        $this->assertStringContainsString('AND A.LINK = ?', $this->consultas[0][0]);
        $this->assertSame(['208', '20801'], array_slice($this->consultas[0][1], 0, 2));
    }

    public function test_un_termino_largo_no_se_compara_con_columnas_cortas(): void
    {
        $this->catalogo()->buscar(str_repeat('a', 40));

        $this->assertStringNotContainsString('P.PRODUCTO CONTAINING', $this->consultas[0][0]);
        $this->assertStringNotContainsString('P.LINK = ?', $this->consultas[0][0]);
    }

    public function test_no_consulta_si_no_puede_haber_coincidencias(): void
    {
        $this->assertSame([], $this->catalogo()->buscar(' ; '));
        $this->assertSame([], $this->catalogo()->buscar('café 😀'));
        $this->assertSame([], $this->consultas);
    }
}
