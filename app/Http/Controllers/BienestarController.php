<?php

namespace App\Http\Controllers;

use App\Models\Alerta;
use App\Models\ConsejoFinanciero;
use App\Models\ContenidoEducativo;
use App\Models\Deuda;
use App\Models\Gasto;
use App\Models\Ingreso;
use App\Models\MetaAhorro;
use App\Models\Notificacion;
use App\Models\Presupuesto;
use App\Models\Recomendacion;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use App\Services\EstadisticasGlobalesService;


class BienestarController extends Controller
{
    public function index(Request $request)
    {
        $userId = Auth::id();
        $tipoPeriodo = in_array($request->query('tipo_periodo'), ['mensual', 'quincenal'])
            ? $request->query('tipo_periodo')
            : 'mensual';

        // 1. Consultar vista SQL vw_analisis_financiero (Estado Económico Actual)
        $analisis = null;
        try {
            $queryAnalisis = DB::table('vw_analisis_financiero');
            if (Schema::hasColumn('vw_analisis_financiero', 'id_usuario')) {
                $queryAnalisis->where('id_usuario', $userId);
            } elseif (Schema::hasColumn('vw_analisis_financiero', 'usuario_id')) {
                $queryAnalisis->where('usuario_id', $userId);
            }
            $analisis = $queryAnalisis->first();
        } catch (\Throwable $e) {
            $analisis = null;
        }

        $totalIngresos = $analisis ? (float) ($analisis->total_ingresos ?? 0) : (float) Ingreso::where('id_usuario', $userId)->sum('monto');
        $totalGastos = $analisis ? (float) ($analisis->total_gastos ?? 0) : (float) Gasto::where('id_usuario', $userId)->sum('monto');
        $balanceActual = $analisis ? (float) ($analisis->balance ?? ($totalIngresos - $totalGastos)) : ($totalIngresos - $totalGastos);
        $endeudamientoTotal = $analisis ? (float) ($analisis->endeudamiento_total ?? 0) : (float) Deuda::where('id_usuario', $userId)->where('estado', 'Activa')->sum('saldo_pendiente');
        $capacidadAhorro = $analisis ? (float) ($analisis->capacidad_ahorro ?? max(0, $balanceActual * 0.20)) : max(0, $balanceActual * 0.20);

        $porcentajeGasto = $totalIngresos > 0 ? round(($totalGastos / $totalIngresos) * 100, 1) : ($totalGastos > 0 ? 100 : 0);
        $ratioEndeudamiento = $totalIngresos > 0 ? round(($endeudamientoTotal / $totalIngresos) * 100, 1) : ($endeudamientoTotal > 0 ? 100 : 0);

        if ($totalIngresos == 0 && $totalGastos == 0 && $endeudamientoTotal == 0) {
            $estadoEconomico = 'Sin datos suficientes';
            $badgeEstado = 'bg-secondary';
            $resumenEstado = 'Registra tus ingresos, gastos y deudas para calcular tu diagnóstico económico en tiempo real.';
        } elseif ($balanceActual < 0) {
            $estadoEconomico = 'Déficit Financiero';
            $badgeEstado = 'bg-danger';
            $resumenEstado = 'Tus gastos superan tus ingresos actuales. Prioriza reducir egresos variables y ajusta tus presupuestos.';
        } elseif ($ratioEndeudamiento > 40 || $porcentajeGasto > 85) {
            $estadoEconomico = 'Precaución / Liquidez Ajustada';
            $badgeEstado = 'bg-warning text-dark';
            $resumenEstado = 'Tu balance es positivo, pero tu nivel de gasto o endeudamiento limita tu margen de maniobra.';
        } else {
            $estadoEconomico = 'Estado Económico Saludable';
            $badgeEstado = 'bg-success';
            $resumenEstado = 'Mantienes superávit entre ingresos y gastos con un nivel de endeudamiento controlado.';
        }

        // 2. Orientador de Finanzas Personales (Regla 50/30/20, Deudas y Consultor Rápido)
        $todosLosGastos = Gasto::where('id_usuario', $userId)->get();
        $categoriasEsenciales = ['vivienda', 'arriendo', 'servicio', 'alimenta', 'mercado', 'transporte', 'salud', 'educa'];

        $gastosNecesidades = (float) $todosLosGastos->filter(function ($g) use ($categoriasEsenciales) {
            if (!empty($g->es_gasto_hormiga)) {
                return false;
            }
            $esFijo = isset($g->tipo_gasto) && Str::lower((string) $g->tipo_gasto) === 'fijo';
            $esCatEsencial = Str::contains(Str::lower((string) $g->categoria), $categoriasEsenciales);
            return $esFijo || $esCatEsencial;
        })->sum('monto');

        $gastosDeseos = max(0, $totalGastos - $gastosNecesidades);
        $ahorroDisponibleReal = max(0, $balanceActual);

        $ideal50 = round($totalIngresos * 0.50, 0);
        $ideal30 = round($totalIngresos * 0.30, 0);
        $ideal20 = round($totalIngresos * 0.20, 0);

        $pctNecesidades = $totalIngresos > 0 ? round(($gastosNecesidades / $totalIngresos) * 100, 1) : 0;
        $pctDeseos = $totalIngresos > 0 ? round(($gastosDeseos / $totalIngresos) * 100, 1) : 0;
        $pctAhorroReal = $totalIngresos > 0 ? round(($ahorroDisponibleReal / $totalIngresos) * 100, 1) : 0;

        $deudasActivasLista = Deuda::where('id_usuario', $userId)
            ->where('estado', 'Activa')
            ->get();

        $totalCuotasDeudas = (float) $deudasActivasLista->sum('cuota');
        $deudaMayorInteres = $deudasActivasLista
            ->sortBy([
                ['tasa_interes', 'desc'],
                ['saldo_pendiente', 'asc'],
            ])
            ->first();
        $deudaMenorSaldo = $deudasActivasLista
            ->sortBy('saldo_pendiente')
            ->first();

        $totalGastosHormiga = (float) Gasto::where('id_usuario', $userId)
            ->where('es_gasto_hormiga', true)
            ->sum('monto');

        $presupuestosActivosCount = Presupuesto::where('id_usuario', $userId)->where('estado', true)->count();
        $metasActivasCount = MetaAhorro::where('id_usuario', $userId)->where('estado', 'Activa')->count();

        $guiasOrientacion = [
            [
                'id'      => 'presupuesto',
                'titulo'  => 'Organizar Presupuesto',
                'icono'   => 'bi-pie-chart-fill',
                'resumen' => $totalIngresos > 0
                    ? "Con tus ingresos de $ " . number_format($totalIngresos, 0, ',', '.') . " COP, tu tope ideal para gastos esenciales (50%) es de $ " . number_format($ideal50, 0, ',', '.') . " COP y para gastos variables (30%) de $ " . number_format($ideal30, 0, ',', '.') . " COP."
                    : 'Registra tus ingresos mensuales para calcular automáticamente tus topes ideales bajo la regla 50/30/20.',
                'pasos'   => [
                    $pctNecesidades > 50
                        ? "Tus gastos esenciales representan el {$pctNecesidades}% de tus ingresos (superan el 50% recomendado). Revisa suscripciones o servicios optimizables."
                        : "Tus gastos esenciales están en {$pctNecesidades}%, dentro del límite saludable del 50%.",
                    $pctDeseos > 30
                        ? "Tus egresos variables y estilo de vida alcanzan el {$pctDeseos}% (ideal ≤ 30%). Establece un presupuesto quincenal para frenarlos."
                        : "Mantienes tus gastos variables controlados en {$pctDeseos}% de tus ingresos.",
                    $presupuestosActivosCount > 0
                        ? "Actualmente tienes {$presupuestosActivosCount} presupuesto(s) activo(s) vigilando tus consumos."
                        : 'Aún no tienes presupuestos activos; crea uno mensual para recibir alertas antes de excederte.',
                ],
                'cta_texto' => 'Ir a Presupuestos',
                'cta_ruta'  => route('cliente.presupuestos'),
            ],
            [
                'id'      => 'deudas',
                'titulo'  => 'Salir de Deudas',
                'icono'   => 'bi-shield-exclamation',
                'resumen' => $deudasActivasLista->isNotEmpty()
                    ? "Tienes {$deudasActivasLista->count()} deuda(s) activa(s) por $ " . number_format($endeudamientoTotal, 0, ',', '.') . " COP, con compromisos periódicos de $ " . number_format($totalCuotasDeudas, 0, ',', '.') . " COP."
                    : '¡Excelente! No tienes deudas activas registradas, lo que libera el 100% de tu flujo para ahorro e inversión.',
                'pasos'   => $deudasActivasLista->isNotEmpty() ? [
                    $deudaMayorInteres
                        ? "Método Avalancha (ahorra intereses): prioriza abonos extra a «{$deudaMayorInteres->descripcion}» ({$deudaMayorInteres->entidad}), que tiene tasa del {$deudaMayorInteres->tasa_interes}%."
                        : 'Ordena tus deudas de mayor a menor tasa de interés.',
                    $deudaMenorSaldo
                        ? "Método Bola de Nieve (victoria rápida): si buscas liberar flujo pronto, liquida primero «{$deudaMenorSaldo->descripcion}» (saldo $ " . number_format($deudaMenorSaldo->saldo_pendiente, 0, ',', '.') . " COP) para liberar $ " . number_format($deudaMenorSaldo->cuota, 0, ',', '.') . " COP de cuota."
                        : 'Destina cualquier ingreso extra a reducir capital.',
                    'Evita adquirir nuevas obligaciones mientras tu ratio de endeudamiento supere el 30% de tus ingresos.',
                ] : [
                    'Mantén tu historial limpio evitando compras a cuotas con intereses altos.',
                    'Destina lo que pagarías en cuotas hacia un fondo de emergencia para cubrir imprevistos al contado.',
                ],
                'cta_texto' => 'Gestionar Deudas',
                'cta_ruta'  => route('cliente.deudas'),
            ],
            [
                'id'      => 'ahorro',
                'titulo'  => 'Plan de Ahorro',
                'icono'   => 'bi-piggy-bank-fill',
                'resumen' => $totalIngresos > 0
                    ? "Tu meta recomendada de ahorro (20%) es de $ " . number_format($ideal20, 0, ',', '.') . " COP. Hoy cuentas con un balance disponible de $ " . number_format($ahorroDisponibleReal, 0, ',', '.') . " COP."
                    : 'Define una meta de ahorro con fecha objetivo para calcular la cuota quincenal o mensual necesaria.',
                'pasos'   => [
                    'Aplica el principio «págate a ti mismo primero»: aparta tu ahorro apenas recibas tu ingreso, antes de gastar.',
                    $metasActivasCount > 0
                        ? "Tienes {$metasActivasCount} meta(s) activa(s). Revisa en el módulo de Metas la cuota quincenal sugerida para cumplirlas a tiempo."
                        : 'Crea como primera meta un Fondo de Emergencia equivalente a 1 a 3 meses de tus gastos básicos.',
                    'Divide tus objetivos grandes en abonos quincenales pequeños para mantener la constancia sin afectar tu bolsillo.',
                ],
                'cta_texto' => 'Ir a Metas de Ahorro',
                'cta_ruta'  => route('cliente.metas'),
            ],
            [
                'id'      => 'hormiga',
                'titulo'  => 'Frenar Gastos Hormiga',
                'icono'   => 'bi-cup-hot-fill',
                'resumen' => $totalGastosHormiga > 0
                    ? "Has acumulado $ " . number_format($totalGastosHormiga, 0, ',', '.') . " COP en gastos hormiga. Reducirlos es la forma más rápida de mejorar tu flujo sin afectar tus necesidades."
                    : 'No registras gastos hormiga acumulados. Sigue marcando cada compra pequeña para mantener este control.',
                'pasos'   => [
                    'Asigna un monto fijo semanal en efectivo o bolsillo separado para cafés, snacks, domicilios y antojos.',
                    'Aplica la regla de las 24 horas antes de realizar compras impulsivas no planificadas.',
                    $totalGastosHormiga > 0
                        ? "Si transfieres la mitad de tus gastos hormiga ($ " . number_format(round($totalGastosHormiga / 2, 0), 0, ',', '.') . " COP) a tus metas, acelerarás su cumplimiento."
                        : 'Revisa periódicamente tu historial de gastos para detectar suscripciones que ya no utilizas.',
                ],
                'cta_texto' => 'Revisar Gastos',
                'cta_ruta'  => route('cliente.transacciones', ['tipo' => 'gasto']),
            ],
        ];

        // 3. Estadísticas y Tendencias Mensuales
        $gastosPorCategoria = Gasto::where('id_usuario', $userId)
            ->select('categoria', DB::raw('SUM(monto) as total'))
            ->groupBy('categoria')
            ->orderByDesc('total')
            ->get();

        $categoriaMayorGasto = $gastosPorCategoria->first();
        $porcentajeHormiga = $totalGastos > 0 ? round(($totalGastosHormiga / $totalGastos) * 100, 1) : 0;
        $tasaAhorro = $totalIngresos > 0 ? round((($totalIngresos - $totalGastos) / $totalIngresos) * 100, 1) : 0;

        $ingresosPorMes = Ingreso::where('id_usuario', $userId)
            ->select(DB::raw("DATE_FORMAT(fecha_ingreso, '%Y-%m') as mes_clave"), DB::raw('SUM(monto) as total'))
            ->groupBy('mes_clave')
            ->orderBy('mes_clave', 'asc')
            ->pluck('total', 'mes_clave');

        $gastosPorMes = Gasto::where('id_usuario', $userId)
            ->select(DB::raw("DATE_FORMAT(fecha_gasto, '%Y-%m') as mes_clave"), DB::raw('SUM(monto) as total'))
            ->groupBy('mes_clave')
            ->orderBy('mes_clave', 'asc')
            ->pluck('total', 'mes_clave');

        $mesesClaves = $ingresosPorMes->keys()
            ->merge($gastosPorMes->keys())
            ->unique()
            ->sort()
            ->values();

        $nombresMeses = [
            '01' => 'Ene', '02' => 'Feb', '03' => 'Mar', '04' => 'Abr',
            '05' => 'May', '06' => 'Jun', '07' => 'Jul', '08' => 'Ago',
            '09' => 'Sep', '10' => 'Oct', '11' => 'Nov', '12' => 'Dic',
        ];

        $nombresMesesCompletos = [
            '01' => 'Enero', '02' => 'Febrero', '03' => 'Marzo', '04' => 'Abril',
            '05' => 'Mayo', '06' => 'Junio', '07' => 'Julio', '08' => 'Agosto',
            '09' => 'Septiembre', '10' => 'Octubre', '11' => 'Noviembre', '12' => 'Diciembre',
        ];

        $labelsTendencia = [];
        $serieIngresos = [];
        $serieGastos = [];
        $serieBalance = [];

        foreach ($mesesClaves as $clave) {
            [$anio, $mes] = explode('-', $clave);
            $labelsTendencia[] = ($nombresMeses[$mes] ?? $mes) . ' ' . $anio;

            $ing = (float) ($ingresosPorMes[$clave] ?? 0);
            $gas = (float) ($gastosPorMes[$clave] ?? 0);

            $serieIngresos[] = $ing;
            $serieGastos[] = $gas;
            $serieBalance[] = $ing - $gas;
        }

        $cantidadMeses = max(1, $mesesClaves->count());
        $promedioMensualIngresos = $mesesClaves->isNotEmpty() ? round($totalIngresos / $cantidadMeses, 0) : 0;
        $promedioMensualGastos = $mesesClaves->isNotEmpty() ? round($totalGastos / $cantidadMeses, 0) : 0;

        $variacionGastos = null;
        if (count($serieGastos) >= 2) {
            $ultimoGasto = $serieGastos[count($serieGastos) - 1];
            $penultimoGasto = $serieGastos[count($serieGastos) - 2];
            if ($penultimoGasto > 0) {
                $variacionGastos = round((($ultimoGasto - $penultimoGasto) / $penultimoGasto) * 100, 1);
            }
        }

        // 4. Periodos Anteriores (Mensuales y Quincenales)
        $ingresosLista = Ingreso::where('id_usuario', $userId)
            ->get(['fecha_ingreso', 'monto'])
            ->map(function ($item) {
                $item->fecha_str = Str::substr((string) $item->fecha_ingreso, 0, 10);
                return $item;
            });

        $gastosLista = Gasto::where('id_usuario', $userId)
            ->get(['fecha_gasto', 'monto'])
            ->map(function ($item) {
                $item->fecha_str = Str::substr((string) $item->fecha_gasto, 0, 10);
                return $item;
            });

        $hoy = Carbon::today();
        $fechaMinima = $hoy->copy()->subMonths(5)->startOfMonth();

        $primeraFechaIngreso = $ingresosLista->min('fecha_str');
        $primeraFechaGasto = $gastosLista->min('fecha_str');
        foreach ([$primeraFechaIngreso, $primeraFechaGasto] as $fMin) {
            if ($fMin) {
                $carbonMin = Carbon::parse($fMin)->startOfMonth();
                if ($carbonMin->lt($fechaMinima)) {
                    $fechaMinima = $carbonMin;
                }
            }
        }

        $periodosMensuales = collect();
        $periodosQuincenales = collect();

        $cursorMes = $hoy->copy()->startOfMonth();
        while ($cursorMes->gte($fechaMinima)) {
            $mesNum = $cursorMes->format('m');
            $anioNum = $cursorMes->format('Y');
            $nombreMesCompleto = $nombresMesesCompletos[$mesNum] ?? $mesNum;
            $nombreMesCorto = $nombresMeses[$mesNum] ?? $mesNum;

            $inicioMesStr = $cursorMes->copy()->startOfMonth()->toDateString();
            $finMesObj = $cursorMes->copy()->endOfMonth();
            $finMesStr = $finMesObj->toDateString();

            $ingMes = $ingresosLista->whereBetween('fecha_str', [$inicioMesStr, $finMesStr]);
            $gasMes = $gastosLista->whereBetween('fecha_str', [$inicioMesStr, $finMesStr]);
            $sumIngMes = (float) $ingMes->sum('monto');
            $sumGasMes = (float) $gasMes->sum('monto');

            $periodosMensuales->push((object) [
                'etiqueta'     => "{$nombreMesCompleto} {$anioNum}",
                'rango'        => "{$inicioMesStr} al {$finMesStr}",
                'fecha_inicio' => $inicioMesStr,
                'fecha_fin'    => $finMesStr,
                'es_actual'    => $cursorMes->isSameMonth($hoy),
                'ingresos'     => $sumIngMes,
                'gastos'       => $sumGasMes,
                'balance'      => $sumIngMes - $sumGasMes,
                'movimientos'  => $ingMes->count() + $gasMes->count(),
            ]);

            $inicioQ2 = $cursorMes->copy()->day(16);
            if ($inicioQ2->lte($hoy)) {
                $inicioQ2Str = $inicioQ2->toDateString();
                $ingQ2 = $ingresosLista->whereBetween('fecha_str', [$inicioQ2Str, $finMesStr]);
                $gasQ2 = $gastosLista->whereBetween('fecha_str', [$inicioQ2Str, $finMesStr]);
                $sumIngQ2 = (float) $ingQ2->sum('monto');
                $sumGasQ2 = (float) $gasQ2->sum('monto');

                $periodosQuincenales->push((object) [
                    'etiqueta'     => "2da Quincena {$nombreMesCorto} {$anioNum}",
                    'rango'        => "16 al {$finMesObj->day} de {$nombreMesCompleto}",
                    'fecha_inicio' => $inicioQ2Str,
                    'fecha_fin'    => $finMesStr,
                    'es_actual'    => $hoy->between($inicioQ2, $finMesObj),
                    'ingresos'     => $sumIngQ2,
                    'gastos'       => $sumGasQ2,
                    'balance'      => $sumIngQ2 - $sumGasQ2,
                    'movimientos'  => $ingQ2->count() + $gasQ2->count(),
                ]);
            }

            $inicioQ1 = $cursorMes->copy()->day(1);
            $finQ1 = $cursorMes->copy()->day(15);
            $inicioQ1Str = $inicioQ1->toDateString();
            $finQ1Str = $finQ1->toDateString();

            $ingQ1 = $ingresosLista->whereBetween('fecha_str', [$inicioQ1Str, $finQ1Str]);
            $gasQ1 = $gastosLista->whereBetween('fecha_str', [$inicioQ1Str, $finQ1Str]);
            $sumIngQ1 = (float) $ingQ1->sum('monto');
            $sumGasQ1 = (float) $gasQ1->sum('monto');

            $periodosQuincenales->push((object) [
                'etiqueta'     => "1ra Quincena {$nombreMesCorto} {$anioNum}",
                'rango'        => "01 al 15 de {$nombreMesCompleto}",
                'fecha_inicio' => $inicioQ1Str,
                'fecha_fin'    => $finQ1Str,
                'es_actual'    => $hoy->between($inicioQ1, $finQ1),
                'ingresos'     => $sumIngQ1,
                'gastos'       => $sumGasQ1,
                'balance'      => $sumIngQ1 - $sumGasQ1,
                'movimientos'  => $ingQ1->count() + $gasQ1->count(),
            ]);

            $cursorMes->subMonth();
        }

        // 5. Análisis de Hábitos Financieros del Cliente
        $cantidadGastos = Gasto::where('id_usuario', $userId)->count();
        $cantidadHormiga = Gasto::where('id_usuario', $userId)->where('es_gasto_hormiga', true)->count();
        $ticketPromedioGasto = $cantidadGastos > 0 ? round($totalGastos / $cantidadGastos, 0) : 0;
        $frecuenciaHormiga = $cantidadGastos > 0 ? round(($cantidadHormiga / $cantidadGastos) * 100, 1) : 0;

        $gastosPorDiaRaw = Gasto::where('id_usuario', $userId)
            ->select(DB::raw('DAYOFWEEK(fecha_gasto) as dia_num'), DB::raw('SUM(monto) as total'), DB::raw('COUNT(*) as cantidad'))
            ->groupBy('dia_num')
            ->get()
            ->keyBy('dia_num');

        $ordenDias = [
            2 => 'Lunes',
            3 => 'Martes',
            4 => 'Miércoles',
            5 => 'Jueves',
            6 => 'Viernes',
            7 => 'Sábado',
            1 => 'Domingo',
        ];

        $habitosPorDia = collect();
        foreach ($ordenDias as $num => $nombreDia) {
            $registro = $gastosPorDiaRaw->get($num);
            $montoDia = $registro ? (float) $registro->total : 0;
            $cantDia = $registro ? (int) $registro->cantidad : 0;
            $habitosPorDia->push((object) [
                'dia'        => $nombreDia,
                'total'      => $montoDia,
                'cantidad'   => $cantDia,
                'porcentaje' => $totalGastos > 0 ? round(($montoDia / $totalGastos) * 100, 1) : 0,
            ]);
        }

        $diaMayorGasto = $habitosPorDia->where('total', '>', 0)->sortByDesc('total')->first();

        $tiposGasto = collect();
        if (Schema::hasColumn('gastos', 'tipo_gasto')) {
            $tiposGasto = Gasto::where('id_usuario', $userId)
                ->select('tipo_gasto as tipo', DB::raw('SUM(monto) as total'), DB::raw('COUNT(*) as cantidad'))
                ->groupBy('tipo_gasto')
                ->orderByDesc('total')
                ->get();
        }
        $tipoGastoPredominante = $tiposGasto->first();

        $presupuestosActivos = Presupuesto::where('id_usuario', $userId)->where('estado', true)->get();
        $presupuestosCumplidos = $presupuestosActivos->filter(function ($p) use ($userId) {
            $gastadoRango = Gasto::where('id_usuario', $userId)
                ->whereBetween('fecha_gasto', [$p->fecha_inicio, $p->fecha_fin])
                ->sum('monto');
            return $gastadoRango <= $p->monto_total;
        })->count();

        $metasUsuario = MetaAhorro::where('id_usuario', $userId)->get();
        $metasConAhorro = $metasUsuario->where('monto_actual', '>', 0)->count();

        $puntajeHabitos = 0;
        if ($totalIngresos > 0 || $cantidadGastos > 0) {
            $puntajeHabitos += $tasaAhorro >= 20 ? 30 : ($tasaAhorro > 0 ? 18 : 5);
            $puntajeHabitos += $porcentajeHormiga <= 10 ? 25 : ($porcentajeHormiga <= 25 ? 15 : 5);
            $puntajeHabitos += $presupuestosActivos->count() > 0
                ? (int) round(($presupuestosCumplidos / $presupuestosActivos->count()) * 25)
                : 15;
            $puntajeHabitos += $metasConAhorro > 0 ? 20 : ($ratioEndeudamiento <= 30 ? 12 : 5);
        }

        if ($cantidadGastos === 0 && $totalIngresos == 0) {
            $perfilHabitos = 'Por definir';
            $badgeHabitos = 'bg-secondary';
        } elseif ($puntajeHabitos >= 80) {
            $perfilHabitos = 'Hábitos Disciplinados';
            $badgeHabitos = 'bg-success';
        } elseif ($puntajeHabitos >= 55) {
            $perfilHabitos = 'Hábitos Moderados';
            $badgeHabitos = 'bg-primary';
        } else {
            $perfilHabitos = 'Hábitos por Mejorar';
            $badgeHabitos = 'bg-warning text-dark';
        }

        $hallazgosHabitos = [];
        if ($cantidadHormiga > 0) {
            $hallazgosHabitos[] = [
                'icono' => 'bi-cup-hot text-danger',
                'titulo' => 'Consumo hormiga detectado',
                'detalle' => "Realizaste {$cantidadHormiga} compras pequeñas ({$frecuenciaHormiga}% de tus gastos) por un total de $ " . number_format($totalGastosHormiga, 0, ',', '.') . '.',
            ];
        } elseif ($cantidadGastos > 0) {
            $hallazgosHabitos[] = [
                'icono' => 'bi-shield-check text-success',
                'titulo' => 'Sin gastos hormiga registrados',
                'detalle' => 'Mantienes tus compras impulsivas pequeñas bajo control.',
            ];
        }

        if ($diaMayorGasto) {
            $hallazgosHabitos[] = [
                'icono' => 'bi-calendar-event text-tecno-blue',
                'titulo' => "Día pico de consumo: {$diaMayorGasto->dia}",
                'detalle' => "Concentras el {$diaMayorGasto->porcentaje}% de tu gasto los días {$diaMayorGasto->dia} ({$diaMayorGasto->cantidad} movimientos).",
            ];
        }

        if ($presupuestosActivos->count() > 0) {
            $hallazgosHabitos[] = [
                'icono' => 'bi-ui-checks text-success',
                'titulo' => 'Control de topes presupuestales',
                'detalle' => "Cumples {$presupuestosCumplidos} de {$presupuestosActivos->count()} presupuestos activos sin exceder el límite.",
            ];
        }

        if ($metasUsuario->count() > 0) {
            $hallazgosHabitos[] = [
                'icono' => 'bi-piggy-bank text-warning',
                'titulo' => 'Constancia en ahorro',
                'detalle' => "Tienes {$metasConAhorro} de {$metasUsuario->count()} metas con saldo abonado.",
            ];
        }

        // 6. Consultar vista SQL vw_comparaciones_financieras
        $comparaciones = collect();
        try {
            $query = DB::table('vw_comparaciones_financieras');
            if (Schema::hasColumn('vw_comparaciones_financieras', 'id_usuario')) {
                $query->where('id_usuario', $userId);
            } elseif (Schema::hasColumn('vw_comparaciones_financieras', 'usuario_id')) {
                $query->where('usuario_id', $userId);
            }
            $comparaciones = $query->get();
        } catch (\Throwable $e) {
            $comparaciones = collect();
        }

        // 7. Alertas y recomendaciones del usuario
        $alertas = Alerta::where('id_usuario', $userId)
            ->orderBy('leida', 'asc')
            ->orderByDesc('fecha_generacion')
            ->get();

        $recomendaciones = Recomendacion::where('id_usuario', $userId)
            ->orderByDesc('fecha_generacion')
            ->get();

        // 8. Consejos y contenido educativo activos
        $consejos = ConsejoFinanciero::where('estado', true)
            ->orderByDesc('fecha_publicacion')
            ->get();

        $contenidos = ContenidoEducativo::where('estado', true)
            ->orderByDesc('fecha_publicacion')
            ->get();
$globales = EstadisticasGlobalesService::obtenerMetricasGlobales($userId);

        return view('cliente.bienestar', compact(
            'tipoPeriodo',
            'periodosMensuales',
            'periodosQuincenales',
            'totalIngresos',
            'totalGastos',
            'balanceActual',
            'endeudamientoTotal',
            'capacidadAhorro',
            'porcentajeGasto',
            'ratioEndeudamiento',
            'estadoEconomico',
            'badgeEstado',
            'resumenEstado',
            'gastosNecesidades',
            'gastosDeseos',
            'ahorroDisponibleReal',
            'ideal50',
            'ideal30',
            'ideal20',
            'pctNecesidades',
            'pctDeseos',
            'pctAhorroReal',
            'deudasActivasLista',
            'totalCuotasDeudas',
            'deudaMayorInteres',
            'deudaMenorSaldo',
            'guiasOrientacion',
            'gastosPorCategoria',
            'categoriaMayorGasto',
            'totalGastosHormiga',
            'porcentajeHormiga',
            'tasaAhorro',
            'promedioMensualIngresos',
            'promedioMensualGastos',
            'variacionGastos',
            'labelsTendencia',
            'serieIngresos',
            'serieGastos',
            'serieBalance',
            'cantidadGastos',
            'cantidadHormiga',
            'ticketPromedioGasto',
            'frecuenciaHormiga',
            'habitosPorDia',
            'diaMayorGasto',
            'tiposGasto',
            'tipoGastoPredominante',
            'presupuestosActivos',
            'presupuestosCumplidos',
            'metasUsuario',
            'metasConAhorro',
            'puntajeHabitos',
            'perfilHabitos',
            'badgeHabitos',
            'hallazgosHabitos',
            'comparaciones',
            'alertas',
            'recomendaciones',
            'consejos',
            'contenidos',
            'globales'
        ));
    }

    public function diagnosticar()
    {
        $userId = Auth::id();
        $ingresos = Ingreso::where('id_usuario', $userId)->sum('monto');
        $gastos = Gasto::where('id_usuario', $userId)->sum('monto');
        $gastosHormiga = Gasto::where('id_usuario', $userId)->where('es_gasto_hormiga', true)->sum('monto');
        $deudasActivas = Deuda::where('id_usuario', $userId)->where('estado', 'Activa')->sum('saldo_pendiente');

        if ($gastos > $ingresos) {
            Alerta::create([
                'id_usuario' => $userId,
                'tipo'       => 'Déficit',
                'titulo'     => 'Gastos superiores a tus ingresos',
                'mensaje'    => 'Tus egresos acumulados superan tus ingresos registrados. Revisa tus presupuestos activos.',
            ]);
        }

        if ($gastosHormiga > 0) {
            Recomendacion::create([
                'id_usuario'  => $userId,
                'tipo'        => 'Ahorro',
                'titulo'      => 'Control de gastos hormiga',
                'descripcion' => 'Has acumulado $ ' . number_format($gastosHormiga, 0, ',', '.') . ' COP en gastos hormiga. Reducirlos acelerará tus metas.',
            ]);
        } elseif ($ingresos > $gastos) {
            $ahorroSugerido = ($ingresos - $gastos) * 0.20;
            Recomendacion::create([
                'id_usuario'  => $userId,
                'tipo'        => 'Inversión',
                'titulo'      => 'Abono sugerido a metas',
                'descripcion' => 'Tienes capacidad para destinar $ ' . number_format($ahorroSugerido, 0, ',', '.') . ' COP este mes a tus metas de ahorro.',
            ]);
        }

        if ($deudasActivas > 0) {
            Alerta::create([
                'id_usuario' => $userId,
                'tipo'       => 'Deuda',
                'titulo'     => 'Obligaciones financieras vigentes',
                'mensaje'    => 'Mantienes un saldo pendiente de $ ' . number_format($deudasActivas, 0, ',', '.') . ' COP en deudas activas.',
            ]);
        }

        return redirect()->route('cliente.bienestar')->with('success', 'Diagnóstico financiero actualizado.');
    }

    public function leerAlerta($id)
    {
        $alerta = Alerta::where('id_usuario', Auth::id())->findOrFail($id);
        $alerta->leida = true;
        $alerta->save();

        return redirect()->route('cliente.bienestar')->with('success', 'Alerta marcada como leída.');
    }

public function notificaciones()
    {
        $userId = Auth::id();
        $hoy = Carbon::today();
        $limiteDias = $hoy->copy()->addDays(5);

        // Generar recordatorios de deudas próximas a vencer (en los próximos 5 días) sin duplicar en el mismo día
        $deudasPorVencer = Deuda::where('id_usuario', $userId)
            ->where('estado', 'Activa')
            ->whereBetween('fecha_vencimiento', [$hoy->toDateString(), $limiteDias->toDateString()])
            ->get();

        foreach ($deudasPorVencer as $d) {
            $titulo = "Próximo vencimiento: {$d->descripcion}";
            $yaNotificadaHoy = Notificacion::where('id_usuario', $userId)
                ->where('titulo', $titulo)
                ->whereDate('fecha_envio', $hoy->toDateString())
                ->exists();

            if (!$yaNotificadaHoy) {
                Notificacion::create([
                    'id_usuario'  => $userId,
                    'titulo'      => $titulo,
                    'mensaje'     => "Tu deuda con {$d->entidad} vence el {$d->fecha_vencimiento}. Saldo pendiente: $ " . number_format($d->saldo_pendiente, 0, ',', '.') . ' COP.',
                    'tipo'        => 'Vencimiento',
                    'fecha_envio' => now(),
                    'leida'       => false,
                ]);
            }
        }

        // Generar recordatorios de metas próximas a su fecha objetivo (en los próximos 5 días)
        $metasPorVencer = MetaAhorro::where('id_usuario', $userId)
            ->where('estado', 'Activa')
            ->whereBetween('fecha_objetivo', [$hoy->toDateString(), $limiteDias->toDateString()])
            ->get();

        foreach ($metasPorVencer as $m) {
            $faltante = max(0, $m->monto_objetivo - $m->monto_actual);
            if ($faltante <= 0) {
                continue;
            }
            $titulo = "Meta próxima a cumplirse: {$m->nombre}";
            $yaNotificadaHoy = Notificacion::where('id_usuario', $userId)
                ->where('titulo', $titulo)
                ->whereDate('fecha_envio', $hoy->toDateString())
                ->exists();

            if (!$yaNotificadaHoy) {
                Notificacion::create([
                    'id_usuario'  => $userId,
                    'titulo'      => $titulo,
                    'mensaje'     => "Tu fecha objetivo es el {$m->fecha_objetivo} y te faltan $ " . number_format($faltante, 0, ',', '.') . ' COP para completarla.',
                    'tipo'        => 'Vencimiento',
                    'fecha_envio' => now(),
                    'leida'       => false,
                ]);
            }
        }

        $notificaciones = Notificacion::where('id_usuario', $userId)
            ->orderBy('leida', 'asc')
            ->orderByDesc('fecha_envio')
            ->get();

        return view('cliente.notificaciones', compact('notificaciones'));
    }

    public function leerNotificacion($id)
    {
        $notificacion = Notificacion::where('id_usuario', Auth::id())->findOrFail($id);
        $notificacion->leida = true;
        $notificacion->save();

        return redirect()->route('cliente.notificaciones')->with('success', 'Notificación marcada como leída.');
    }

    public function leerTodasNotificaciones()
    {
        Notificacion::where('id_usuario', Auth::id())
            ->where('leida', false)
            ->update(['leida' => true]);

        return redirect()->route('cliente.notificaciones')->with('success', 'Todas las notificaciones fueron marcadas como leídas.');
    }
}