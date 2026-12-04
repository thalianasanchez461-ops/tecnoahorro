<?php

namespace App\Http\Controllers;

use App\Models\Ingreso;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class IngresoController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'descripcion'   => 'required|string|max:100',
            'monto'         => 'required|numeric|min:0.01|max:99999999.99',
            'categoria'     => 'required|string|max:30',
            'fecha_ingreso' => 'required|date',
            'tipo_ingreso'  => 'required|string|max:20',
            'observaciones' => 'nullable|string|max:150',
        ]);

        Auth::user()->ingresos()->create($validated);

        return redirect()->back()->with('success', 'Ingreso registrado correctamente.');
    }

    public function update(Request $request, $id)
    {
        $ingreso = Ingreso::where('id_usuario', Auth::id())->findOrFail($id);

        $validated = $request->validate([
            'descripcion'   => 'required|string|max:100',
            'monto'         => 'required|numeric|min:0.01|max:99999999.99',
            'categoria'     => 'required|string|max:30',
            'fecha_ingreso' => 'required|date',
            'tipo_ingreso'  => 'required|string|max:20',
            'observaciones' => 'nullable|string|max:150',
        ]);

        $ingreso->update($validated);

        return redirect()->back()->with('success', 'Ingreso actualizado correctamente.');
    }

    public function destroy($id)
    {
        $ingreso = Ingreso::where('id_usuario', Auth::id())->findOrFail($id);
        $ingreso->delete();

        return redirect()->back()->with('success', 'Ingreso eliminado correctamente.');
    }
}