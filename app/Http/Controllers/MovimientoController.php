<?php

namespace App\Http\Controllers;

use App\Enums\TipoMovimiento;
use App\Models\Cuenta;
use App\Models\Registro;
use App\Services\Almacen\DocumentoMovimiento;
use App\Services\Almacen\LineasMovimiento;
use App\Services\Almacen\RegistrarMovimiento;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

/**
 * Pantallas Salidas y Entradas. El tipo ("salida" o "entrada") lo fija la ruta.
 */
class MovimientoController extends Controller
{
    public function create(string $tipo): View
    {
        $documentos = config('inventario.documentos');

        return view('movimientos.create', [
            'tipo' => $tipo,
            'titulo' => $tipo === 'salida' ? 'Salidas' : 'Entradas',
            'turnos' => $documentos['turnos'],
            'movimientos' => $documentos[$tipo]['movimientos'],
            'maximo' => $documentos[$tipo]['max_productos'],
            'hoy' => now()->toDateString(),
            'envio' => (string) Str::uuid(),
        ]);
    }

    /** Productos del almacén por código o descripción (JSON). */
    public function productos(Request $request): JsonResponse
    {
        $q = $request->validate(['q' => ['required', 'string', 'max:100', $this->textoLegacy()]])['q'];

        // Solo hijos de la cuenta de stock: en CUENTAS también hay gastos marcados como producto (p. ej. 593109 Mermas).
        $productos = Cuenta::query()
            ->select(['NOREG', 'DETALLE', 'PRODUCTO', 'LINK', 'UNIDAD', 'CANTIDAD'])
            ->where('ULINK', config('inventario.ajuste.cuenta_stock'))
            ->tipo('productos')
            ->buscar($q)
            ->orderBy('DETALLE')
            ->limit(15)
            ->get()
            ->map(fn (Cuenta $c) => [
                'noreg' => $c->NOREG,
                'detalle' => $c->DETALLE,
                'codigo' => $c->PRODUCTO ?: $c->LINK,
                'unidad' => $c->UNIDAD,
                'stock' => LineasMovimiento::texto((string) $c->CANTIDAD),
            ]);

        return response()->json($productos);
    }

    public function store(Request $request, RegistrarMovimiento $registrar, string $tipo): RedirectResponse
    {
        $documentos = config('inventario.documentos');
        $movimientos = $documentos[$tipo]['movimientos'];
        $maximo = $documentos[$tipo]['max_productos'];

        $datos = $request->validate([
            'envio' => ['required', 'uuid'],
            'documento' => ['required', 'string', 'max:16', 'regex:/^[\pL\pN._\/\-]+$/u', $this->textoLegacy()],
            'fecha' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'turno' => ['required', 'integer', Rule::in(array_keys($documentos['turnos']))],
            'movimiento' => ['required', 'string', Rule::in(array_keys($movimientos))],
            'texto' => ['nullable', 'string', 'max:100', $this->textoLegacy()],
            'items' => ['required', 'array', 'min:1', 'max:'.$maximo],
            'items.*.producto' => ['required', 'integer', 'min:1'],
            'items.*.cantidad' => ['required', 'numeric', 'decimal:0,4', 'gt:0', 'max:999999'],
        ], [
            'documento.required' => 'Ingresa el Nº de documento.',
            'documento.regex' => 'El Nº de documento solo admite letras, números, guion, punto y barra.',
            'fecha.before_or_equal' => 'La fecha no puede ser posterior a hoy.',
            'items.required' => 'Agrega al menos un producto.',
            'items.max' => "Se permiten como máximo $maximo productos por operación.",
            'items.*.cantidad.gt' => 'La cantidad debe ser mayor que cero.',
            'items.*.cantidad.decimal' => 'La cantidad admite hasta 4 decimales.',
        ]);

        $movimiento = $movimientos[$datos['movimiento']];
        $documento = new DocumentoMovimiento(
            movimiento: $movimiento['nombre'],
            texto: trim((string) ($datos['texto'] ?? '')),
            numero: $datos['documento'],
            cuentaContrapartida: $movimiento['cuenta'],
            turno: (int) $datos['turno'],
        );

        // REGISTRO solo admite INSERT: un doble toque o un reenvío no debe grabar dos veces.
        $envio = 'movimiento.envio.'.$datos['envio'];
        if (! Cache::add($envio, true, now()->addDay())) {
            return back()->withInput()->withErrors([
                'envio' => 'Esta operación ya fue enviada. Revisa en Registro si se grabó antes de repetirla.',
            ]);
        }

        try {
            $dual = $registrar->ejecutar(
                TipoMovimiento::from($tipo), $datos['items'], $request->user()->nick,
                $request->date('fecha', 'Y-m-d'), $documento,
            );
        } catch (Throwable $e) {
            // No se grabó nada: se puede reintentar con el mismo formulario.
            Cache::forget($envio);

            if ($e instanceof QueryException && preg_match('/lock conflict|deadlock|update conflicts/i', $e->getMessage())) {
                return back()->withInput()->withErrors([
                    'items' => 'Otro usuario está grabando movimientos en este momento. Vuelve a intentarlo.',
                ]);
            }

            throw $e;
        }

        return redirect()
            ->route('registros.show', Registro::where('DUAL', $dual)->min('NOREG'))
            ->with('exito', ($tipo === 'salida' ? 'Salida registrada' : 'Entrada registrada').": DUAL $dual.");
    }

    /** La base usa WIN1252: rechaza emojis, saltos de línea y otros caracteres que no se pueden grabar. */
    private function textoLegacy(): Closure
    {
        return static function (string $atributo, mixed $valor, Closure $fallar): void {
            $valor = (string) $valor;
            $ida = mb_convert_encoding($valor, 'Windows-1252', 'UTF-8');

            if (preg_match('/[[:cntrl:]]/', $valor) || mb_convert_encoding($ida, 'UTF-8', 'Windows-1252') !== $valor) {
                $fallar('El texto contiene caracteres que el sistema no puede guardar.');
            }
        };
    }
}
