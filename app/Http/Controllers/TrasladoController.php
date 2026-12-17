<?php

namespace App\Http\Controllers;

use App\Services\Almacen\CatalogoAlmacenes;
use App\Services\Almacen\RegistrarMovimiento;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

/**
 * Traslados entre productos, buscador por términos separados con ";" y lista de almacenes.
 */
class TrasladoController extends Controller
{
    public function __construct(private readonly CatalogoAlmacenes $catalogo) {}

    public function create(): View
    {
        return view('traslados.create', [
            'almacenes' => $this->catalogo->resumen(),
            'hoy' => now()->toDateString(),
            'envio' => (string) Str::uuid(),
        ]);
    }

    /** Buscador (JSON): ?q=ajinomen;gallina&almacen=20801 */
    public function buscar(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'q' => ['required', 'string', 'max:100'],
            'almacen' => ['nullable', 'string', 'max:32', 'regex:/^\d+$/'],
        ]);

        return response()->json($this->catalogo->buscar($datos['q'], $datos['almacen'] ?? null));
    }

    public function almacenes(): View
    {
        return view('almacenes.index', ['almacenes' => $this->catalogo->resumen()]);
    }

    public function store(Request $request, RegistrarMovimiento $registrar): RedirectResponse
    {
        $datos = $request->validate([
            'envio' => ['required', 'uuid'],
            'origen' => ['required', 'integer', 'min:1'],
            'destino' => ['required', 'integer', 'min:1', 'different:origen'],
            'cantidad' => ['required', 'numeric', 'decimal:0,4', 'gt:0', 'max:999999'],
            'fecha' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ], [
            'origen.required' => 'Selecciona el producto de origen.',
            'destino.required' => 'Selecciona el producto de destino.',
            'destino.different' => 'El producto de origen y el de destino deben ser distintos.',
            'cantidad.required' => 'Ingresa la cantidad.',
            'cantidad.gt' => 'La cantidad debe ser mayor que cero.',
            'cantidad.decimal' => 'La cantidad admite hasta 4 decimales.',
            'fecha.before_or_equal' => 'La fecha no puede ser posterior a hoy.',
        ]);

        // REGISTRO solo admite INSERT: un doble toque o un reenvío no debe grabar dos veces.
        $envio = 'traslado.envio.'.$datos['envio'];
        if (! Cache::add($envio, true, now()->addDay())) {
            return back()->withInput()->withErrors([
                'envio' => 'Este traslado ya fue enviado. Busca el producto y revisa su stock antes de repetirlo.',
            ]);
        }

        try {
            $dual = $registrar->trasladar(
                (int) $datos['origen'], (int) $datos['destino'], (string) $datos['cantidad'],
                $request->user()->nick, $request->date('fecha', 'Y-m-d'),
            );
        } catch (Throwable $e) {
            // No se grabó nada: se puede reintentar con el mismo formulario.
            Cache::forget($envio);

            if ($e instanceof QueryException && preg_match('/lock conflict|deadlock|update conflicts/i', $e->getMessage())) {
                return back()->withInput()->withErrors([
                    'origen' => 'Otro usuario está grabando movimientos en este momento. Vuelve a intentarlo.',
                ]);
            }

            throw $e;
        }

        return redirect()->route('traslados.create')->with('exito', "Traslado registrado: DUAL $dual.");
    }
}
