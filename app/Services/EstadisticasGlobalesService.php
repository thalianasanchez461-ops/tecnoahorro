<?php

namespace App\Services;

use App\Models\Gasto;
use App\Models\Ingreso;
use App\Models\MetaAhorro;
use App\Models\Presupuesto;
use App\Models\Usuario;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class EstadisticasGlobalesService
{
    public static function obtenerMetricasGlobales(?int $userId = null): array
    {
        // 1. Obtener clientes (rol 2) y sus totales agregados en memoria sin exponer identidades
        $clientesIds = Usuario::where('id_rol', 2)->pluck('id_usuario');
        $totalClientes = max(1, $clientesIds->count());

        $ingresosPorUsuario = Ingreso::whereIn('id_usuario', $clientesIds)
            ->select('id_usuario', DB::raw('SUM(monto) as total'))
            ->groupBy('id_usuario')
            ->pluck('total', 'id_usuario');

        $gastosPorUsuario = Gasto::whereIn('id_usuario', $clientesIds)
            ->select('id_usuario', DB::raw('SUM(monto) as total'))
            ->groupBy('id_usuario')
            ->pluck('total', 'id_usuario');

        $hormigaPorUsuario = Gasto::whereIn('id_usuario', $clientesIds)
            ->where('es_gasto_hormiga', true)
            ->select('id_usuario', DB::raw('SUM(monto) as total'))
            ->groupBy('id_usuario')
            ->pluck('total', 'id_usuario');

        $tasasAhorroClientes = [];
        $porcentajesHormigaClientes = [];
        $clientesConBalancePositivo = 0;

        foreach ($clientesIds as $cid) {
            $ing = (float) ($ingresosPorUsuario[$cid] ?? 0);
            $gas = (float) ($gastosPorUsuario[$cid] ?? 0);
            $hor = (float) ($hormigaPorUsuario[$cid] ?? 0);

            if ($ing > 0) {
                $tasa = (($ing - $gas) / $ing) * 100;
                $tasasAhorroClientes[$cid] = $tasa;
                if ($tasa > 0) {
                    $clientesConBalancePositivo++;
                }
            }

            if ($gas > 0) {
                $porcentajesHormigaClientes[$cid] = ($hor / $gas) * 100;
            }
        }

        // Promedios globales en porcentaje
        $tasaAhorroGlobal = count($tasasAhorroClientes) > 0
            ? round(array_sum($tasasAhorroClientes) / count($tasasAhorroClientes), 1)
            : 0;

        $totalGastosGlobal = (float) Gasto::sum('monto');
        $totalHormigaGlobal = (float) Gasto::where('es_gasto_hormiga', true)->sum('monto');
        $incidenciaHormigaGlobal = $totalGastosGlobal > 0
            ? round(($totalHormigaGlobal / $totalGastosGlobal) * 100, 1)
            : 0;

        $pctClientesSuperavit = count($tasasAhorroClientes) > 0
            ? round(($clientesConBalancePositivo / count($tasasAhorroClientes)) * 100, 0)
            : 0;

        // 2. Cumplimiento global de presupuestos activos
        $presupuestosActivos = Presupuesto::where('estado', true)->get();
        $presupuestosEnTope = $presupuestosActivos->filter(function ($p) {
            $gastado = Gasto::where('id_usuario', $p->id_usuario)
                ->whereBetween('fecha_gasto', [$p->fecha_inicio, $p->fecha_fin])
                ->sum('monto');
            return $gastado <= $p->monto_total;
        })->count();

        $cumplimientoPresupuestosGlobal = $presupuestosActivos->count() > 0
            ? round(($presupuestosEnTope / $presupuestosActivos->count()) * 100, 1)
            : 0;

        // 3. Tasa global de éxito en metas de ahorro
        $totalMetasGlobal = MetaAhorro::count();
        $metasCompletadasGlobal = MetaAhorro::where('estado', 'Completada')->count();
        $exitoMetasGlobal = $totalMetasGlobal > 0
            ? round(($metasCompletadasGlobal / $totalMetasGlobal) * 100, 1)
            : 0;

        // 4. Ranking porcentual de categorías de gasto (sin montos)
        $rankingCategorias = Gasto::select('categoria', DB::raw('SUM(monto) as total'))
            ->groupBy('categoria')
            ->orderByDesc('total')
            ->get()
            ->map(function ($item) use ($totalGastosGlobal) {
                return (object) [
                    'categoria'  => $item->categoria,
                    'porcentaje' => $totalGastosGlobal > 0 ? round(($item->total / $totalGastosGlobal) * 100, 1) : 0,
                ];
            });

        $categoriaLiderGlobal = $rankingCategorias->first();

        // 5. Tendencia mensual agregada de los últimos 6 meses (en %)
        $nombresMeses = [
            '01' => 'Ene', '02' => 'Feb', '03' => 'Mar', '04' => 'Abr',
            '05' => 'May', '06' => 'Jun', '07' => 'Jul', '08' => 'Ago',
            '09' => 'Sep', '10' => 'Oct', '11' => 'Nov', '12' => 'Dic',
        ];

        $labelsTendenciaGlobal = [];
        $serieAhorroGlobalPct = [];
        $serieHormigaGlobalPct = [];

        for ($i = 5; $i >= 0; $i--) {
            $fecha = Carbon::today()->subMonths($i);
            $clave = $fecha->format('Y-m');
            $mesNum = $fecha->format('m');

            $labelsTendenciaGlobal[] = ($nombresMeses[$mesNum] ?? $mesNum) . ' ' . $fecha->format('Y');

            $ingMes = (float) Ingreso::where(DB::raw("DATE_FORMAT(fecha_ingreso, '%Y-%m')"), $clave)->sum('monto');
            $gasMes = (float) Gasto::where(DB::raw("DATE_FORMAT(fecha_gasto, '%Y-%m')"), $clave)->sum('monto');
            $horMes = (float) Gasto::where('es_gasto_hormiga', true)
                ->where(DB::raw("DATE_FORMAT(fecha_gasto, '%Y-%m')"), $clave)
                ->sum('monto');

            $tasaAhorroMes = $ingMes > 0 ? round(max(-100, (($ingMes - $gasMes) / $ingMes) * 100), 1) : 0;
            $tasaHormigaMes = $gasMes > 0 ? round(($horMes / $gasMes) * 100, 1) : 0;

            $serieAhorroGlobalPct[] = $tasaAhorroMes;
            $serieHormigaGlobalPct[] = $tasaHormigaMes;
        }

        // 6. Insignia / Aviso motivacional tipo Duolingo para el cliente actual
        $logroComunidad = [
            'insignia' => 'Comunidad TecnoAhorro',
            'titulo'   => "El {$pctClientesSuperavit}% de los usuarios mantiene balance positivo",
            'detalle'  => 'Registra tus ingresos y gastos mensuales para descubrir en qué percentil de ahorro te encuentras frente a la comunidad.',
            'icono'    => 'bi-stars',
            'color'    => 'border-primary',
        ];

        if ($userId && isset($tasasAhorroClientes[$userId])) {
            $miTasa = $tasasAhorroClientes[$userId];
            $totalEvaluados = count($tasasAhorroClientes);
            $superados = collect($tasasAhorroClientes)->filter(fn($t) => $t < $miTasa)->count();
            $percentil = $totalEvaluados > 1
                ? round(($superados / ($totalEvaluados - 1)) * 100, 0)
                : ($miTasa >= 20 ? 85 : 60);

            if ($miTasa >= 20) {
                $logroComunidad = [
                    'insignia' => 'Ahorrador Destacado',
                    'titulo'   => "¡Superas al {$percentil}% de la comunidad en capacidad de ahorro!",
                    'detalle'  => "Tu tasa de ahorro (" . round($miTasa, 1) . "%) cumple la regla de oro del 20% y está por encima del promedio global ({$tasaAhorroGlobal}%).",
                    'icono'    => 'bi-trophy-fill text-warning',
                    'color'    => 'border-warning',
                ];
            } elseif (isset($porcentajesHormigaClientes[$userId]) && $porcentajesHormigaClientes[$userId] <= $incidenciaHormigaGlobal) {
                $miHormiga = round($porcentajesHormigaClientes[$userId], 1);
                $totalGastoEval = count($porcentajesHormigaClientes);
                $superadosHormiga = collect($porcentajesHormigaClientes)->filter(fn($h) => $h > $miHormiga)->count();
                $percentilHormiga = $totalGastoEval > 1
                    ? round(($superadosHormiga / ($totalGastoEval - 1)) * 100, 0)
                    : 75;

                $logroComunidad = [
                    'insignia' => 'Control Hormiga',
                    'titulo'   => "¡Tienes menos gastos hormiga que el {$percentilHormiga}% de los usuarios!",
                    'detalle'  => "Tus compras pequeñas representan el {$miHormiga}% de tus gastos, mejor que el promedio de TecnoAhorro ({$incidenciaHormigaGlobal}%).",
                    'icono'    => 'bi-shield-check text-success',
                    'color'    => 'border-success',
                ];
            } elseif ($miTasa > 0) {
                $logroComunidad = [
                    'insignia' => 'En Racha Positiva',
                    'titulo'   => "Formas parte del {$pctClientesSuperavit}% de usuarios con superávit financiero",
                    'detalle'  => "Vas por buen camino con una tasa de ahorro del " . round($miTasa, 1) . "%. Sube un poco más para alcanzar el estándar recomendado del 20%.",
                    'icono'    => 'bi-graph-up-arrow text-tecno-blue',
                    'color'    => 'border-primary',
                ];
            }
        }

        // Insight estratégico para el Administrador
        $insightAdmin = $categoriaLiderGlobal
            ? "El rubro con mayor peso en la plataforma es «{$categoriaLiderGlobal->categoria}» ({$categoriaLiderGlobal->porcentaje}% del gasto global) y la incidencia de gastos hormiga es del {$incidenciaHormigaGlobal}%."
            : 'Aún no hay suficientes movimientos globales para calcular tendencias por categoría.';

        return [
            'tasaAhorroGlobal'              => $tasaAhorroGlobal,
            'incidenciaHormigaGlobal'       => $incidenciaHormigaGlobal,
            'cumplimientoPresupuestosGlobal'=> $cumplimientoPresupuestosGlobal,
            'exitoMetasGlobal'              => $exitoMetasGlobal,
            'pctClientesSuperavit'          => $pctClientesSuperavit,
            'rankingCategorias'             => $rankingCategorias,
            'categoriaLiderGlobal'          => $categoriaLiderGlobal,
            'labelsTendenciaGlobal'         => $labelsTendenciaGlobal,
            'serieAhorroGlobalPct'          => $serieAhorroGlobalPct,
            'serieHormigaGlobalPct'         => $serieHormigaGlobalPct,
            'logroComunidad'                => $logroComunidad,
            'insightAdmin'                  => $insightAdmin,
        ];
    }
}