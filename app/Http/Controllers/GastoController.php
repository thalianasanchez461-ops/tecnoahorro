<?php

namespace App\Http\Controllers;

use App\Models\Gasto;
use App\Models\Notificacion;
use App\Models\Presupuesto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GastoController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'descripcion'   => 'required|string|max:100',
            'monto'         => 'required|numeric|min:0.01',
            'categoria'     => 'required|string|max:30',
            'fecha_gasto'   => 'required|date',
            'observaciones' => 'nullable|string|max:150',
        ]);

        $validated['es_gasto_hormiga'] = $request->boolean('es_gasto_hormiga');
        $validated['es_necesario'] = $request->has('es_necesario')
            ? $request->boolean('es_necesario')
            : true;

        $userId = Auth::id();
        Auth::user()->gastos()->create($validated);

        // Verificar presupuestos activos que cubran la fecha del gasto
        $presupuestosAfectados = Presupuesto::where('id_usuario', $userId)
            ->where('estado', true)
            ->whereDate('fecha_inicio', '<=', $validated['fecha_gasto'])
            ->whereDate('fecha_fin', '>=', $validated['fecha_gasto'])
            ->get();

        foreach ($presupuestosAfectados as $p) {
            $gastado = Gasto::where('id_usuario', $userId)
                ->whereBetween('fecha_gasto', [$p->fecha_inicio, $p->fecha_fin])
                ->sum('monto');

            $porcentaje = $p->monto_total > 0 ? round(($gastado / $p->monto_total) * 100) : 0;

            if ($gastado > $p->monto_total) {
                Notificacion::create([
                    'id_usuario'  => $userId,
                    'titulo'      => "Presupuesto excedido: {$p->nombre}",
                    'mensaje'     => 'Con tu último movimiento alcanzaste $ ' . number_format($gastado, 0, ',', '.') . ' COP, superando el tope de $ ' . number_format($p->monto_total, 0, ',', '.') . ' COP.',
                    'tipo'        => 'Presupuesto',
                    'fecha_envio' => now(),
                    'leida'       => false,
                ]);
            } elseif ($porcentaje >= 80) {
                Notificacion::create([
                    'id_usuario'  => $userId,
                    'titulo'      => "Presupuesto al {$porcentaje}%: {$p->nombre}",
                    'mensaje'     => 'Has consumido $ ' . number_format($gastado, 0, ',', '.') . ' de $ ' . number_format($p->monto_total, 0, ',', '.') . ' COP disponibles en este periodo.',
                    'tipo'        => 'Presupuesto',
                    'fecha_envio' => now(),
                    'leida'       => false,
                ]);
            }
        }

        return redirect()->back()->with('success', 'Gasto registrado correctamente.');
    }

    public function destroy($id)
    {
        $gasto = Gasto::where('id_usuario', Auth::id())->findOrFail($id);
        $gasto->delete();

        return redirect()->back()->with('success', 'Gasto eliminado correctamente.');
    }
}