<?php

namespace App\Http\Controllers;

use App\Models\Deuda;
use App\Models\Notificacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DeudaController extends Controller
{
    public function index()
    {
        $deudas = Deuda::where('id_usuario', Auth::id())
            ->orderByRaw("CASE WHEN estado = 'Activa' THEN 0 ELSE 1 END")
            ->orderBy('fecha_vencimiento', 'asc')
            ->get();

        $saldoTotalPendiente = $deudas->where('estado', 'Activa')->sum('saldo_pendiente');
        $cuotasMensuales = $deudas->where('estado', 'Activa')->sum('cuota');
        $deudasPagadas = $deudas->where('estado', 'Pagada')->count();

        return view('cliente.deudas', compact('deudas', 'saldoTotalPendiente', 'cuotasMensuales', 'deudasPagadas'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'descripcion'       => 'required|string|max:100',
            'entidad'           => 'required|string|max:50',
            'monto_original'    => 'required|numeric|min:1|max:99999999.99',
            'saldo_pendiente'   => 'nullable|numeric|min:0|lte:monto_original',
            'tasa_interes'      => 'nullable|numeric|min:0|max:99.99',
            'cuota'             => 'required|numeric|min:0|max:99999999.99',
            'fecha_inicio'      => 'required|date',
            'fecha_vencimiento' => 'required|date|after_or_equal:fecha_inicio',
        ]);

        $saldo = $validated['saldo_pendiente'] ?? $validated['monto_original'];
        $estado = $saldo <= 0 ? 'Pagada' : 'Activa';

        Auth::user()->deudas()->create([
            'descripcion'       => $validated['descripcion'],
            'entidad'           => $validated['entidad'],
            'monto_original'    => $validated['monto_original'],
            'saldo_pendiente'   => $saldo,
            'tasa_interes'      => $validated['tasa_interes'] ?? 0,
            'cuota'             => $validated['cuota'],
            'fecha_inicio'      => $validated['fecha_inicio'],
            'fecha_vencimiento' => $validated['fecha_vencimiento'],
            'estado'            => $estado,
        ]);

        return redirect()->route('cliente.deudas')->with('success', 'Deuda registrada correctamente.');
    }
public function update(Request $request, $id)
    {
        $deuda = Deuda::where('id_usuario', Auth::id())->findOrFail($id);

        $validated = $request->validate([
            'descripcion'       => 'required|string|max:100',
            'entidad'           => 'required|string|max:50',
            'monto_original'    => 'required|numeric|min:1|max:99999999.99',
            'saldo_pendiente'   => 'required|numeric|min:0|lte:monto_original',
            'tasa_interes'      => 'nullable|numeric|min:0|max:99.99',
            'cuota'             => 'required|numeric|min:0|max:99999999.99',
            'fecha_inicio'      => 'required|date',
            'fecha_vencimiento' => 'required|date|after_or_equal:fecha_inicio',
        ]);

        $estado = $validated['saldo_pendiente'] <= 0 ? 'Pagada' : 'Activa';

        $deuda->update([
            'descripcion'       => $validated['descripcion'],
            'entidad'           => $validated['entidad'],
            'monto_original'    => $validated['monto_original'],
            'saldo_pendiente'   => $validated['saldo_pendiente'],
            'tasa_interes'      => $validated['tasa_interes'] ?? 0,
            'cuota'             => $validated['cuota'],
            'fecha_inicio'      => $validated['fecha_inicio'],
            'fecha_vencimiento' => $validated['fecha_vencimiento'],
            'estado'            => $estado,
        ]);

        return redirect()->route('cliente.deudas')->with('success', 'Deuda actualizada correctamente.');
    }
    public function abonar(Request $request, $id)
    {
        $request->validate([
            'monto_pago' => 'required|numeric|min:0.01|max:99999999.99',
        ]);

        $deuda = Deuda::where('id_usuario', Auth::id())->findOrFail($id);
        $estabaPagada = $deuda->estado === 'Pagada';
        $deuda->saldo_pendiente = max(0, $deuda->saldo_pendiente - $request->monto_pago);

        if ($deuda->saldo_pendiente <= 0) {
            $deuda->estado = 'Pagada';
        }

        $deuda->save();

        if (!$estabaPagada && $deuda->estado === 'Pagada') {
            Notificacion::create([
                'id_usuario'  => Auth::id(),
                'titulo'      => "¡Deuda liquidada: {$deuda->descripcion}!",
                'mensaje'     => "Saldaste por completo tu obligación con {$deuda->entidad}.",
                'tipo'        => 'Deuda Liquidada',
                'fecha_envio' => now(),
                'leida'       => false,
            ]);
        } else {
            Notificacion::create([
                'id_usuario'  => Auth::id(),
                'titulo'      => "Pago aplicado a «{$deuda->descripcion}»",
                'mensaje'     => 'Registramos un pago de $ ' . number_format($request->monto_pago, 0, ',', '.') . ' COP (' . $deuda->entidad . '). Saldo restante: $ ' . number_format($deuda->saldo_pendiente, 0, ',', '.') . ' COP.',
                'tipo'        => 'Pago Registrado',
                'fecha_envio' => now(),
                'leida'       => false,
            ]);
        }

        return redirect()->route('cliente.deudas')->with('success', 'Pago aplicado a "' . $deuda->descripcion . '".');
    }
    public function destroy($id)
    {
        $deuda = Deuda::where('id_usuario', Auth::id())->findOrFail($id);
        $deuda->delete();

        return redirect()->route('cliente.deudas')->with('success', 'Deuda eliminada.');
    }
}