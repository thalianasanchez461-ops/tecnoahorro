<?php

namespace App\Http\Controllers;

use App\Models\Gasto;
use App\Models\Presupuesto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PresupuestoController extends Controller
{
    public function index()
    {
        $userId = Auth::id();
        $presupuestos = Presupuesto::where('id_usuario', $userId)
            ->orderByDesc('estado')
            ->orderByDesc('fecha_inicio')
            ->get()
            ->map(function ($p) use ($userId) {
                $gastado = Gasto::where('id_usuario', $userId)
                    ->whereBetween('fecha_gasto', [$p->fecha_inicio, $p->fecha_fin])
                    ->sum('monto');

                $p->gastado = $gastado;
                $p->disponible = $p->monto_total - $gastado;
                $p->porcentaje = $p->monto_total > 0
                    ? (int) min(100, round(($gastado / $p->monto_total) * 100))
                    : 0;
                $p->excedido = $gastado > $p->monto_total;

                return $p;
            });

        $totalPresupuestado = $presupuestos->where('estado', true)->sum('monto_total');
        $totalEjecutado = $presupuestos->where('estado', true)->sum('gastado');

        return view('cliente.presupuestos', compact('presupuestos', 'totalPresupuestado', 'totalEjecutado'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre'       => 'required|string|max:50',
            'monto_total'  => 'required|numeric|min:1|max:99999999.99',
            'periodo'      => 'required|string|max:20',
            'fecha_inicio' => 'required|date',
            'fecha_fin'    => 'required|date|after_or_equal:fecha_inicio',
        ]);

        Auth::user()->presupuestos()->create([
            'nombre'       => $validated['nombre'],
            'monto_total'  => $validated['monto_total'],
            'periodo'      => $validated['periodo'],
            'fecha_inicio' => $validated['fecha_inicio'],
            'fecha_fin'    => $validated['fecha_fin'],
            'estado'       => true,
        ]);

        return redirect()->route('cliente.presupuestos')->with('success', 'Presupuesto creado correctamente.');
    }
    public function update(Request $request, $id)
    {
        $presupuesto = Presupuesto::where('id_usuario', Auth::id())->findOrFail($id);

        $validated = $request->validate([
            'nombre'       => 'required|string|max:50',
            'monto_total'  => 'required|numeric|min:1|max:99999999.99',
            'periodo'      => 'required|string|max:20',
            'fecha_inicio' => 'required|date',
            'fecha_fin'    => 'required|date|after_or_equal:fecha_inicio',
        ]);

        $presupuesto->update($validated);

        return redirect()->route('cliente.presupuestos')->with('success', 'Presupuesto actualizado correctamente.');
    }

    public function toggle($id)
    {
        $presupuesto = Presupuesto::where('id_usuario', Auth::id())->findOrFail($id);
        $presupuesto->estado = !$presupuesto->estado;
        $presupuesto->save();

        return redirect()->route('cliente.presupuestos')->with('success', 'Estado del presupuesto actualizado.');
    }

    public function destroy($id)
    {
        $presupuesto = Presupuesto::where('id_usuario', Auth::id())->findOrFail($id);
        $presupuesto->delete();

        return redirect()->route('cliente.presupuestos')->with('success', 'Presupuesto eliminado.');
    }
}