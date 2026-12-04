<?php

namespace App\Http\Controllers;

use App\Models\Deuda;
use App\Models\Gasto;
use App\Models\Ingreso;
use App\Models\MetaAhorro;
use App\Models\Notificacion;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class MetaAhorroController extends Controller
{
    public function index()
    {
        $userId = Auth::id();
        $hoy = Carbon::today();

        // Datos financieros del cliente para calcular recomendaciones personalizadas
        $totalIngresos = (float) Ingreso::where('id_usuario', $userId)->sum('monto');
        $totalGastos = (float) Gasto::where('id_usuario', $userId)->sum('monto');
        $gastosHormiga = (float) Gasto::where('id_usuario', $userId)
            ->where('es_gasto_hormiga', true)
            ->sum('monto');
        $deudasActivas = (float) Deuda::where('id_usuario', $userId)
            ->where('estado', 'Activa')
            ->sum('saldo_pendiente');

        $balanceNeto = $totalIngresos - $totalGastos;
        $capacidadAhorro = $balanceNeto > 0 ? round($balanceNeto * 0.25, 0) : 0;

        $metas = MetaAhorro::where('id_usuario', $userId)
            ->orderByRaw("CASE WHEN estado = 'Activa' THEN 0 ELSE 1 END")
            ->orderBy('fecha_objetivo', 'asc')
            ->get()
            ->map(function ($meta) use ($hoy) {
                $faltante = max(0, (float) $meta->monto_objetivo - (float) $meta->monto_actual);
                $completada = $meta->estado === 'Completada' || $faltante <= 0;

                $fechaObjStr = Str::substr((string) $meta->fecha_objetivo, 0, 10);
                $fechaObj = Carbon::parse($fechaObjStr);
                $diasRestantes = $hoy->diffInDays($fechaObj, false);
                $vencida = !$completada && $diasRestantes < 0;

                if ($completada) {
                    $mesesRestantes = 0;
                    $quincenasRestantes = 0;
                    $cuotaMensualSugerida = 0;
                    $cuotaQuincenalSugerida = 0;
                } else {
                    $mesesRestantes = max(1, (int) ceil(max(1, $diasRestantes) / 30));
                    $quincenasRestantes = max(1, (int) ceil(max(1, $diasRestantes) / 15));
                    $cuotaMensualSugerida = round($faltante / $mesesRestantes, 0);
                    $cuotaQuincenalSugerida = round($faltante / $quincenasRestantes, 0);
                }

                $meta->faltante = $faltante;
                $meta->completada = $completada;
                $meta->dias_restantes = $diasRestantes;
                $meta->vencida = $vencida;
                $meta->meses_restantes = $mesesRestantes;
                $meta->quincenas_restantes = $quincenasRestantes;
                $meta->cuota_mensual_sugerida = $cuotaMensualSugerida;
                $meta->cuota_quincenal_sugerida = $cuotaQuincenalSugerida;

                return $meta;
            });

        $totalAhorrado = $metas->sum('monto_actual');
        $totalObjetivo = $metas->sum('monto_objetivo');
        $metasCompletadas = $metas->where('completada', true)->count();

        $metasActivas = $metas->where('completada', false)->values();
        $metaPrioritaria = $metasActivas->first();
        $totalCuotasMensualesMetas = $metasActivas->sum('cuota_mensual_sugerida');

        // Construcción de recomendaciones inteligentes de metas y ahorro
        $recomendacionesAhorro = [];

        // 1. Capacidad real de ahorro según balance del cliente
        if ($totalIngresos > 0 && $balanceNeto > 0) {
            $viable = $totalCuotasMensualesMetas <= $balanceNeto;
            $recomendacionesAhorro[] = [
                'tipo'        => 'Capacidad de Ahorro',
                'badge'       => 'bg-success',
                'icono'       => 'bi-wallet2 text-success',
                'titulo'      => 'Margen disponible para tus metas',
                'descripcion' => "Cuentas con un balance positivo de $ " . number_format($balanceNeto, 0, ',', '.') .
                    " COP. Te recomendamos destinar al menos $ " . number_format($capacidadAhorro, 0, ',', '.') .
                    " COP mensuales (25% de tu excedente)" .
                    ($metasActivas->isNotEmpty()
                        ? ($viable
                            ? ", suficiente para cubrir los $ " . number_format($totalCuotasMensualesMetas, 0, ',', '.') . " COP/mes que requieren tus metas activas."
                            : ", aunque tus metas actuales piden $ " . number_format($totalCuotasMensualesMetas, 0, ',', '.') . " COP/mes; considera ampliar sus plazos.")
                        : " para impulsar tus objetivos."),
                'accion'      => null,
            ];
        } elseif ($totalIngresos > 0 && $balanceNeto <= 0) {
            $recomendacionesAhorro[] = [
                'tipo'        => 'Ajuste de Flujo',
                'badge'       => 'bg-danger',
                'icono'       => 'bi-exclamation-circle text-danger',
                'titulo'      => 'Prioriza equilibrar tus gastos antes de abonar fuerte',
                'descripcion' => 'Actualmente tus egresos igualan o superan tus ingresos. Realiza micro-abonos simbólicos y reduce gastos variables para liberar capacidad de ahorro.',
                'accion'      => null,
            ];
        }

        // 2. Meta prioritaria más próxima a vencer
        if ($metaPrioritaria) {
            if ($metaPrioritaria->vencida) {
                $recomendacionesAhorro[] = [
                    'tipo'        => 'Plazo Vencido',
                    'badge'       => 'bg-warning text-dark',
                    'icono'       => 'bi-clock-history text-warning',
                    'titulo'      => "Reprograma la fecha de «{$metaPrioritaria->nombre}»",
                    'descripcion' => "La fecha objetivo ({$metaPrioritaria->fecha_objetivo}) ya pasó y aún faltan $ " .
                        number_format($metaPrioritaria->faltante, 0, ',', '.') .
                        " COP. Edita la meta para asignar una nueva fecha realista.",
                    'accion'      => [
                        'tipo'  => 'modal',
                        'target' => '#modalEditarMeta' . $metaPrioritaria->id_meta,
                        'texto' => 'Ajustar fecha',
                    ],
                ];
            } else {
                $recomendacionesAhorro[] = [
                    'tipo'        => 'Meta Prioritaria',
                    'badge'       => 'bg-tecno-blue',
                    'icono'       => 'bi-bullseye text-tecno-blue',
                    'titulo'      => "Plan sugerido para «{$metaPrioritaria->nombre}»",
                    'descripcion' => "Para reunir los $ " . number_format($metaPrioritaria->faltante, 0, ',', '.') .
                        " COP restantes en {$metaPrioritaria->meses_restantes} mes(es), abona $ " .
                        number_format($metaPrioritaria->cuota_mensual_sugerida, 0, ',', '.') .
                        " COP al mes o $ " . number_format($metaPrioritaria->cuota_quincenal_sugerida, 0, ',', '.') . " COP cada quincena.",
                    'accion'      => null,
                ];
            }
        }

        // 3. Acelerador redirigiendo gastos hormiga
        if ($gastosHormiga > 0) {
            $extraDesc = '';
            if ($metaPrioritaria && $metaPrioritaria->cuota_mensual_sugerida > 0) {
                $porcentajeCubierto = min(100, round(($gastosHormiga / $metaPrioritaria->cuota_mensual_sugerida) * 100));
                $extraDesc = " Ese monto equivale al {$porcentajeCubierto}% de la cuota mensual sugerida para «{$metaPrioritaria->nombre}».";
            }

            $recomendacionesAhorro[] = [
                'tipo'        => 'Acelerador',
                'badge'       => 'bg-warning text-dark',
                'icono'       => 'bi-lightning-charge text-warning',
                'titulo'      => 'Convierte tus gastos hormiga en ahorro',
                'descripcion' => "Has gastado $ " . number_format($gastosHormiga, 0, ',', '.') .
                    " COP en compras hormiga. Si recortas la mitad, sumarías $ " .
                    number_format(round($gastosHormiga / 2, 0), 0, ',', '.') . " COP directo a tus metas." . $extraDesc,
                'accion'      => null,
            ];
        }

        // 4. Sugerencia de Fondo de Emergencia si no existe uno creado
        $tieneFondoEmergencia = $metas->contains(function ($m) {
            return Str::contains(Str::lower($m->nombre), ['emergencia', 'respaldo', 'imprevisto']);
        });

        if (!$tieneFondoEmergencia) {
            $montoSugeridoEmergencia = $totalGastos > 0 ? max(500000, round($totalGastos * 1.5, -4)) : 1500000;
            $recomendacionesAhorro[] = [
                'tipo'        => 'Meta Sugerida',
                'badge'       => 'bg-primary',
                'icono'       => 'bi-shield-plus text-primary',
                'titulo'      => 'Crea tu Fondo de Emergencia base',
                'descripcion' => "Aún no tienes una meta de respaldo. Te sugerimos iniciar un fondo por $ " .
                    number_format($montoSugeridoEmergencia, 0, ',', '.') .
                    " COP a 6 meses para cubrir imprevistos sin endeudarte.",
                'accion'      => [
                    'tipo'        => 'prefill',
                    'nombre'      => 'Fondo de Emergencia',
                    'descripcion' => 'Respaldo financiero para imprevistos sugerido por TecnoAhorro',
                    'monto'       => $montoSugeridoEmergencia,
                    'fecha'       => $hoy->copy()->addMonths(6)->toDateString(),
                    'texto'       => '+ Crear esta meta',
                ],
            ];
        }

        return view('cliente.metas', compact(
            'metas',
            'totalAhorrado',
            'totalObjetivo',
            'metasCompletadas',
            'recomendacionesAhorro',
            'capacidadAhorro',
            'deudasActivas'
        ));
    }

   public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre'         => 'required|string|max:50',
            'descripcion'    => 'nullable|string|max:150',
            'monto_objetivo' => 'required|numeric|min:1|max:99999999.99',
            'monto_actual'   => 'nullable|numeric|min:0|max:99999999.99',
            'fecha_inicio'   => 'required|date',
            'fecha_objetivo' => 'required|date|after_or_equal:fecha_inicio',
        ]);

        $montoActual = $validated['monto_actual'] ?? 0;
        $estado = $montoActual >= $validated['monto_objetivo'] ? 'Completada' : 'Activa';

        $meta = Auth::user()->metasAhorro()->create([
            'nombre'         => $validated['nombre'],
            'descripcion'    => $validated['descripcion'] ?? null,
            'monto_objetivo' => $validated['monto_objetivo'],
            'monto_actual'   => $montoActual,
            'fecha_inicio'   => $validated['fecha_inicio'],
            'fecha_objetivo' => $validated['fecha_objetivo'],
            'estado'         => $estado,
        ]);

        if ($estado === 'Completada') {
            Notificacion::create([
                'id_usuario'  => Auth::id(),
                'titulo'      => "¡Meta cumplida: {$meta->nombre}!",
                'mensaje'     => 'Alcanzaste el 100% de tu objetivo ($ ' . number_format($meta->monto_objetivo, 0, ',', '.') . ' COP).',
                'tipo'        => 'Meta Cumplida',
                'fecha_envio' => now(),
                'leida'       => false,
            ]);
        }

        return redirect()->route('cliente.metas')->with('success', 'Meta de ahorro creada correctamente.');
    }

    public function update(Request $request, $id)
    {
        $meta = MetaAhorro::where('id_usuario', Auth::id())->findOrFail($id);
        $estabaCompletada = $meta->estado === 'Completada';

        $validated = $request->validate([
            'nombre'         => 'required|string|max:50',
            'descripcion'    => 'nullable|string|max:150',
            'monto_objetivo' => 'required|numeric|min:1|max:99999999.99',
            'monto_actual'   => 'required|numeric|min:0|max:99999999.99',
            'fecha_inicio'   => 'required|date',
            'fecha_objetivo' => 'required|date|after_or_equal:fecha_inicio',
        ]);

        $estado = $validated['monto_actual'] >= $validated['monto_objetivo'] ? 'Completada' : 'Activa';

        $meta->update([
            'nombre'         => $validated['nombre'],
            'descripcion'    => $validated['descripcion'] ?? null,
            'monto_objetivo' => $validated['monto_objetivo'],
            'monto_actual'   => $validated['monto_actual'],
            'fecha_inicio'   => $validated['fecha_inicio'],
            'fecha_objetivo' => $validated['fecha_objetivo'],
            'estado'         => $estado,
        ]);

        if (!$estabaCompletada && $estado === 'Completada') {
            Notificacion::create([
                'id_usuario'  => Auth::id(),
                'titulo'      => "¡Meta cumplida: {$meta->nombre}!",
                'mensaje'     => 'Felicitaciones, completaste tu objetivo de $ ' . number_format($meta->monto_objetivo, 0, ',', '.') . ' COP.',
                'tipo'        => 'Meta Cumplida',
                'fecha_envio' => now(),
                'leida'       => false,
            ]);
        }

        return redirect()->route('cliente.metas')->with('success', 'Meta de ahorro actualizada correctamente.');
    }

    public function abonar(Request $request, $id)
    {
        $request->validate([
            'monto_abono' => 'required|numeric|min:0.01|max:99999999.99',
        ]);

        $meta = MetaAhorro::where('id_usuario', Auth::id())->findOrFail($id);
        $estabaCompletada = $meta->estado === 'Completada';
        $meta->monto_actual += $request->monto_abono;

        if ($meta->monto_actual >= $meta->monto_objetivo) {
            $meta->estado = 'Completada';
        }

        $meta->save();

        if (!$estabaCompletada && $meta->estado === 'Completada') {
            Notificacion::create([
                'id_usuario'  => Auth::id(),
                'titulo'      => "¡Meta cumplida: {$meta->nombre}!",
                'mensaje'     => 'Con tu último abono alcanzaste el 100% de tu objetivo ($ ' . number_format($meta->monto_objetivo, 0, ',', '.') . ' COP).',
                'tipo'        => 'Meta Cumplida',
                'fecha_envio' => now(),
                'leida'       => false,
            ]);
        } else {
            Notificacion::create([
                'id_usuario'  => Auth::id(),
                'titulo'      => "Abono en meta «{$meta->nombre}»",
                'mensaje'     => 'Abonaste $ ' . number_format($request->monto_abono, 0, ',', '.') . ' COP. Acumulado: $ ' . number_format($meta->monto_actual, 0, ',', '.') . ' COP.',
                'tipo'        => 'Ahorro',
                'fecha_envio' => now(),
                'leida'       => false,
            ]);
        }

        return redirect()->route('cliente.metas')->with('success', 'Abono registrado en "' . $meta->nombre . '".');
    }
    public function destroy($id)
    {
        $meta = MetaAhorro::where('id_usuario', Auth::id())->findOrFail($id);
        $meta->delete();

        return redirect()->route('cliente.metas')->with('success', 'Meta de ahorro eliminada.');
    }
}