<?php

namespace App\Http\Controllers;

use App\Models\Gasto;
use App\Models\Ingreso;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TransaccionController extends Controller
{
    public function index(Request $request)
    {
        $userId = Auth::id();
        $tipo = $request->input('tipo', 'todos');
        $fechaDesde = $request->input('fecha_desde');
        $fechaHasta = $request->input('fecha_hasta');
        $buscar = $request->input('buscar');

        $ingresos = collect();
        $gastos = collect();

        if ($tipo === 'todos' || $tipo === 'ingreso') {
            $queryIngresos = Ingreso::where('id_usuario', $userId);

            if ($fechaDesde) {
                $queryIngresos->whereDate('fecha_ingreso', '>=', $fechaDesde);
            }
            if ($fechaHasta) {
                $queryIngresos->whereDate('fecha_ingreso', '<=', $fechaHasta);
            }
            if ($buscar) {
                $queryIngresos->where(function ($q) use ($buscar) {
                    $q->where('descripcion', 'like', "%{$buscar}%")
                      ->orWhere('categoria', 'like', "%{$buscar}%");
                });
            }

            $ingresos = $queryIngresos->get()->map(function ($item) {
                return (object) [
                    'id'            => $item->id_ingreso,
                    'tipo'          => 'ingreso',
                    'descripcion'   => $item->descripcion,
                    'categoria'     => $item->categoria,
                    'fecha'         => $item->fecha_ingreso,
                    'monto'         => $item->monto,
                    'etiqueta'      => $item->tipo_ingreso,
                    'observaciones' => $item->observaciones,
                ];
            });
        }

        if ($tipo === 'todos' || $tipo === 'gasto') {
            $queryGastos = Gasto::where('id_usuario', $userId);

            if ($fechaDesde) {
                $queryGastos->whereDate('fecha_gasto', '>=', $fechaDesde);
            }
            if ($fechaHasta) {
                $queryGastos->whereDate('fecha_gasto', '<=', $fechaHasta);
            }
            if ($buscar) {
                $queryGastos->where(function ($q) use ($buscar) {
                    $q->where('descripcion', 'like', "%{$buscar}%")
                      ->orWhere('categoria', 'like', "%{$buscar}%");
                });
            }

            $gastos = $queryGastos->get()->map(function ($item) {
                return (object) [
                    'id'            => $item->id_gasto,
                    'tipo'          => 'gasto',
                    'descripcion'   => $item->descripcion,
                    'categoria'     => $item->categoria,
                    'fecha'         => $item->fecha_gasto,
                    'monto'         => $item->monto,
                    'etiqueta'      => $item->es_gasto_hormiga ? 'Gasto Hormiga' : ($item->es_necesario ? 'Necesario' : 'Opcional'),
                    'observaciones' => $item->observaciones,
                ];
            });
        }

        $transacciones = $ingresos->concat($gastos)
            ->sortByDesc(function ($item) {
                return $item->fecha . '-' . str_pad($item->id, 10, '0', STR_PAD_LEFT);
            })
            ->values();

        $totalIngresos = $ingresos->sum('monto');
        $totalGastos = $gastos->sum('monto');

        return view('cliente.transacciones', compact(
            'transacciones',
            'totalIngresos',
            'totalGastos',
            'tipo',
            'fechaDesde',
            'fechaHasta',
            'buscar'
        ));
    }
}