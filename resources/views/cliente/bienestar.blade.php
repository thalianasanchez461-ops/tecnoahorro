@extends('layouts.app')

@section('content')
<div class="container-fluid">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-tecno-blue mb-1">Análisis y Educación Financiera</h2>
            <p class="text-muted mb-0">Diagnóstico económico actual, tendencias estadísticas y material educativo.</p>
        </div>
        <form action="{{ route('cliente.bienestar.diagnosticar') }}" method="POST" class="mt-2 mt-md-0">
            @csrf
            <button type="submit" class="btn btn-tecno-yellow fw-bold">
                <i class="bi bi-cpu me-1"></i> Generar Diagnóstico Ahora
            </button>
        </form>
    </div>

    <!-- ESTADO ECONÓMICO ACTUAL (DESDE VISTA SQL vw_analisis_financiero) -->
    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <div>
                <h5 class="fw-bold text-tecno-blue mb-1">
                    <i class="bi bi-activity me-2"></i> Estado Económico Actual
                </h5>
                <p class="text-muted small mb-0">{{ $resumenEstado }}</p>
            </div>
            <span class="badge {{ $badgeEstado }} fs-6 px-3 py-2 rounded-pill">
                {{ $estadoEconomico }}
            </span>
        </div>

        <div class="row g-3">
            <div class="col-sm-6 col-xl-3">
                <div class="bg-light rounded-4 p-3 h-100 border-start border-4 border-primary">
                    <small class="text-uppercase text-muted fw-bold d-block">Balance Neto Actual</small>
                    <h4 class="fw-bold {{ $balanceActual >= 0 ? 'text-tecno-blue' : 'text-danger' }} mb-1 mt-1">
                        $ {{ number_format($balanceActual, 0, ',', '.') }}
                    </h4>
                    <small class="text-muted">
                        Ingresos: $ {{ number_format($totalIngresos, 0, ',', '.') }}
                    </small>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="bg-light rounded-4 p-3 h-100 border-start border-4 border-success">
                    <small class="text-uppercase text-muted fw-bold d-block">Capacidad de Ahorro</small>
                    <h4 class="fw-bold text-success mb-1 mt-1">
                        $ {{ number_format($capacidadAhorro, 0, ',', '.') }}
                    </h4>
                    <small class="text-muted">Margen proyectado disponible</small>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="bg-light rounded-4 p-3 h-100 border-start border-4 border-danger">
                    <small class="text-uppercase text-muted fw-bold d-block">Endeudamiento Total</small>
                    <h4 class="fw-bold text-danger mb-1 mt-1">
                        $ {{ number_format($endeudamientoTotal, 0, ',', '.') }}
                    </h4>
                    <small class="text-muted">Equivale al {{ $ratioEndeudamiento }}% de ingresos</small>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="bg-light rounded-4 p-3 h-100 border-start border-4 border-warning">
                    <small class="text-uppercase text-muted fw-bold d-block">Consumo de Ingresos</small>
                    <h4 class="fw-bold mb-1 mt-1">{{ $porcentajeGasto }}%</h4>
                    <div class="progress" style="height: 8px;">
                        <div class="progress-bar {{ $porcentajeGasto > 85 ? 'bg-danger' : ($porcentajeGasto > 65 ? 'bg-warning' : 'bg-success') }}"
                             role="progressbar"
                             style="width: {{ min(100, $porcentajeGasto) }}%;">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<!-- ORIENTADOR DE FINANZAS PERSONALES -->
    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <div>
                <h5 class="fw-bold text-tecno-blue mb-1">
                    <i class="bi bi-compass me-2"></i> Orientador de Finanzas Personales
                </h5>
                <p class="text-muted small mb-0">
                    Guía práctica adaptada a tus números reales: distribución 50/30/20, estrategia de deudas y plan de acción.
                </p>
            </div>
            <span class="badge bg-tecno-blue px-3 py-2 rounded-pill">
                Asesoría Personalizada
            </span>
        </div>

        <div class="row g-4 mb-4">
            <!-- DISTRIBUCIÓN REGLA 50 / 30 / 20 -->
            <div class="col-lg-6">
                <div class="bg-light rounded-4 p-3 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="fw-bold text-tecno-blue mb-0">Distribución Sugerida (Regla 50 / 30 / 20)</h6>
                        <small class="text-muted">Ideal vs. Real</small>
                    </div>
                    <p class="small text-muted mb-3">
                        Compara cómo repartes tus ingresos frente al estándar recomendado de salud financiera.
                    </p>

                    <!-- 50% Necesidades -->
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="fw-semibold">50% Necesidades Básicas</span>
                            <span>
                                Real: <strong>{{ $pctNecesidades }}%</strong> ($ {{ number_format($gastosNecesidades, 0, ',', '.') }})
                                · Ideal: $ {{ number_format($ideal50, 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="progress" style="height: 9px;">
                            <div class="progress-bar {{ $pctNecesidades > 50 ? 'bg-danger' : 'bg-tecno-blue' }}"
                                 role="progressbar"
                                 style="width: {{ min(100, $pctNecesidades) }}%;">
                            </div>
                        </div>
                    </div>

                    <!-- 30% Estilo de Vida / Variables -->
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="fw-semibold">30% Estilo de Vida y Variables</span>
                            <span>
                                Real: <strong>{{ $pctDeseos }}%</strong> ($ {{ number_format($gastosDeseos, 0, ',', '.') }})
                                · Ideal: $ {{ number_format($ideal30, 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="progress" style="height: 9px;">
                            <div class="progress-bar {{ $pctDeseos > 30 ? 'bg-warning' : 'bg-info' }}"
                                 role="progressbar"
                                 style="width: {{ min(100, $pctDeseos) }}%;">
                            </div>
                        </div>
                    </div>

                    <!-- 20% Ahorro y Metas -->
                    <div>
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="fw-semibold">20% Ahorro y Metas</span>
                            <span>
                                Real: <strong>{{ $pctAhorroReal }}%</strong> ($ {{ number_format($ahorroDisponibleReal, 0, ',', '.') }})
                                · Ideal: $ {{ number_format($ideal20, 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="progress" style="height: 9px;">
                            <div class="progress-bar {{ $pctAhorroReal >= 20 ? 'bg-success' : 'bg-secondary' }}"
                                 role="progressbar"
                                 style="width: {{ min(100, $pctAhorroReal) }}%;">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ESTRATEGIA PRIORITARIA DE DEUDAS -->
            <div class="col-lg-6">
                <div class="bg-light rounded-4 p-3 h-100 d-flex flex-column justify-content-between">
                    <div>
                        <h6 class="fw-bold text-tecno-blue mb-2">Ruta Prioritaria para tus Compromisos</h6>
                        @if($deudasActivasLista->isNotEmpty())
                            <p class="small text-muted mb-3">
                                Tienes <strong>{{ $deudasActivasLista->count() }}</strong> deuda(s) activa(s) con cuotas de
                                <strong>$ {{ number_format($totalCuotasDeudas, 0, ',', '.') }} COP</strong>. Elige una estrategia de pago:
                            </p>

                            @if($deudaMayorInteres)
                                <div class="bg-white rounded-3 p-2 border-start border-4 border-danger mb-2 small">
                                    <div class="fw-bold text-danger">
                                        1. Prioridad por Interés (Avalancha): {{ $deudaMayorInteres->descripcion }}
                                    </div>
                                    <div class="text-muted">
                                        Entidad: {{ $deudaMayorInteres->entidad }} · Tasa: <strong>{{ $deudaMayorInteres->tasa_interes }}%</strong> ·
                                        Saldo: $ {{ number_format($deudaMayorInteres->saldo_pendiente, 0, ',', '.') }}
                                    </div>
                                </div>
                            @endif

                            @if($deudaMenorSaldo)
                                <div class="bg-white rounded-3 p-2 border-start border-4 border-primary small">
                                    <div class="fw-bold text-tecno-blue">
                                        2. Victoria Rápida (Bola de Nieve): {{ $deudaMenorSaldo->descripcion }}
                                    </div>
                                    <div class="text-muted">
                                        Menor saldo ($ {{ number_format($deudaMenorSaldo->saldo_pendiente, 0, ',', '.') }}).
                                        Al liquidarla liberas <strong>$ {{ number_format($deudaMenorSaldo->cuota, 0, ',', '.') }}</strong> de cuota.
                                    </div>
                                </div>
                            @endif
                        @else
                            <div class="bg-white rounded-3 p-3 border-start border-4 border-success small">
                                <div class="fw-bold text-success mb-1">
                                    <i class="bi bi-check-circle-fill me-1"></i> Libre de deudas activas
                                </div>
                                <p class="text-muted mb-0">
                                    No registras créditos pendientes. Aprovecha este margen para fortalecer tu Fondo de Emergencia o acelerar tus metas de ahorro.
                                </p>
                            </div>
                        @endif
                    </div>

                    <div class="text-end mt-3">
                        <a href="{{ route('cliente.deudas') }}" class="btn btn-sm btn-outline-primary fw-semibold">
                            Ver plan de deudas <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- CONSULTOR RÁPIDO POR TEMA (PESTAÑAS INTERACTIVAS) -->
        <div class="border rounded-4 p-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                <h6 class="fw-bold text-tecno-blue mb-0">
                    <i class="bi bi-chat-square-text me-1"></i> Consultor Rápido por Tema
                </h6>
                <ul class="nav nav-pills gap-1" id="orientadorTabs" role="tablist">
                    @foreach($guiasOrientacion as $index => $guia)
                        <li class="nav-item" role="presentation">
                            <button class="nav-link btn-sm py-1 px-3 fw-semibold {{ $index === 0 ? 'active' : '' }}"
                                    id="tab-{{ $guia['id'] }}"
                                    data-bs-toggle="pill"
                                    data-bs-target="#pane-{{ $guia['id'] }}"
                                    type="button"
                                    role="tab">
                                <i class="bi {{ $guia['icono'] }} me-1"></i> {{ $guia['titulo'] }}
                            </button>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="tab-content" id="orientadorTabsContent">
                @foreach($guiasOrientacion as $index => $guia)
                    <div class="tab-pane fade {{ $index === 0 ? 'show active' : '' }}"
                         id="pane-{{ $guia['id'] }}"
                         role="tabpanel">
                        <div class="bg-light rounded-3 p-3">
                            <p class="fw-semibold text-dark mb-2">{{ $guia['resumen'] }}</p>
                            <ul class="small text-muted mb-3">
                                @foreach($guia['pasos'] as $paso)
                                    <li class="mb-1">{{ $paso }}</li>
                                @endforeach
                            </ul>
                            <a href="{{ $guia['cta_ruta'] }}" class="btn btn-sm btn-tecno-yellow fw-bold">
                                {{ $guia['cta_texto'] }} <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    <!-- TENDENCIAS Y ESTADÍSTICAS FINANCIERAS -->
    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <div>
                <h5 class="fw-bold text-tecno-blue mb-1">
                    <i class="bi bi-graph-up-arrow me-2"></i> Tendencias y Estadísticas
                </h5>
                <p class="text-muted small mb-0">Comportamiento histórico de tus flujos, promedios mensuales e indicadores clave.</p>
            </div>
            @if(!is_null($variacionGastos))
                <span class="badge {{ $variacionGastos <= 0 ? 'bg-success' : 'bg-danger' }} rounded-pill px-3 py-2">
                    Gastos último mes: {{ $variacionGastos > 0 ? '+' : '' }}{{ $variacionGastos }}% vs. mes anterior
                </span>
            @endif
        </div>
<!-- ESTADÍSTICAS GLOBALES Y TENDENCIAS DE LA COMUNIDAD (ANONIMIZADAS) -->
    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <div>
                <h5 class="fw-bold text-tecno-blue mb-1">
                    <i class="bi bi-globe-americas me-2"></i> Estadísticas Globales y Tendencias de la Comunidad
                </h5>
                <p class="text-muted small mb-0">
                    Comparativa educativa basada en promedios anónimos de TecnoAhorro (protegidos bajo Ley 1581 de 2012).
                </p>
            </div>
            <span class="badge bg-light text-tecno-blue border px-3 py-2 rounded-pill">
                <i class="bi bi-shield-check me-1"></i> Datos 100% Anonimizados
            </span>
        </div>

        <!-- AVISO MOTIVACIONAL ESTILO DUOLINGO -->
        <div class="bg-light rounded-4 p-3 mb-4 border-start border-4 {{ $globales['logroComunidad']['color'] }} d-flex align-items-center gap-3">
            <div class="bg-white rounded-circle shadow-sm d-flex align-items-center justify-content-center flex-shrink-0" style="width: 54px; height: 54px;">
                <i class="bi {{ $globales['logroComunidad']['icono'] }} fs-3"></i>
            </div>
            <div>
                <span class="badge bg-tecno-yellow text-dark mb-1">{{ $globales['logroComunidad']['insignia'] }}</span>
                <h6 class="fw-bold text-dark mb-1">{{ $globales['logroComunidad']['titulo'] }}</h6>
                <p class="small text-muted mb-0">{{ $globales['logroComunidad']['detalle'] }}</p>
            </div>
        </div>

        <!-- 4 INDICADORES COMPARATIVOS (TÚ VS COMUNIDAD) -->
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3">
                <div class="border rounded-4 p-3 h-100">
                    <small class="text-muted fw-semibold d-block">Tasa de Ahorro Promedio</small>
                    <h4 class="fw-bold text-tecno-blue my-1">{{ $globales['tasaAhorroGlobal'] }}%</h4>
                    <small class="text-muted">Tu tasa actual: <strong>{{ $tasaAhorro }}%</strong></small>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="border rounded-4 p-3 h-100">
                    <small class="text-muted fw-semibold d-block">Gastos Hormiga (Global)</small>
                    <h4 class="fw-bold text-danger my-1">{{ $globales['incidenciaHormigaGlobal'] }}%</h4>
                    <small class="text-muted">Tu incidencia: <strong>{{ $porcentajeHormiga }}%</strong></small>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="border rounded-4 p-3 h-100">
                    <small class="text-muted fw-semibold d-block">Cumplimiento Presupuestos</small>
                    <h4 class="fw-bold text-success my-1">{{ $globales['cumplimientoPresupuestosGlobal'] }}%</h4>
                    <small class="text-muted">Presupuestos respetados en la app</small>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="border rounded-4 p-3 h-100">
                    <small class="text-muted fw-semibold d-block">Metas Logradas (Global)</small>
                    <h4 class="fw-bold text-warning my-1">{{ $globales['exitoMetasGlobal'] }}%</h4>
                    <small class="text-muted">Objetivos completados por usuarios</small>
                </div>
            </div>
        </div>

        <!-- GRÁFICOS DE TENDENCIA GLOBAL -->
        <div class="row g-4 align-items-center">
            <div class="col-lg-7">
                <div class="bg-light rounded-4 p-3">
                    <h6 class="fw-bold text-tecno-blue mb-3">Tendencia Mensual Comunidad (% Ahorro vs. % Gasto Hormiga)</h6>
                    <div style="position: relative; height: 250px;">
                        <canvas id="chartTendenciaGlobalCliente"></canvas>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="bg-light rounded-4 p-3 h-100">
                    <h6 class="fw-bold text-tecno-blue mb-3">Distribución Global de Gastos (%)</h6>
                    @forelse($globales['rankingCategorias']->take(5) as $catGlobal)
                        <div class="mb-2">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="fw-semibold">{{ $catGlobal->categoria }}</span>
                                <span class="text-muted">{{ $catGlobal->porcentaje }}%</span>
                            </div>
                            <div class="progress" style="height: 7px;">
                                <div class="progress-bar bg-tecno-blue" role="progressbar" style="width: {{ $catGlobal->porcentaje }}%;"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">Aún no hay suficientes registros globales.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
        <!-- 4 INDICADORES ESTADÍSTICOS -->
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3">
                <div class="border rounded-4 p-3 h-100">
                    <small class="text-muted fw-semibold d-block">Tasa de Ahorro Real</small>
                    <h4 class="fw-bold {{ $tasaAhorro >= 20 ? 'text-success' : ($tasaAhorro >= 0 ? 'text-tecno-blue' : 'text-danger') }} my-1">
                        {{ $tasaAhorro }}%
                    </h4>
                    <small class="text-muted">Meta saludable sugerida: ≥ 20%</small>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="border rounded-4 p-3 h-100">
                    <small class="text-muted fw-semibold d-block">Promedio Mensual</small>
                    <div class="small mt-1">
                        <span class="text-tecno-blue fw-bold">Ing: $ {{ number_format($promedioMensualIngresos, 0, ',', '.') }}</span><br>
                        <span class="text-danger fw-bold">Gas: $ {{ number_format($promedioMensualGastos, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="border rounded-4 p-3 h-100">
                    <small class="text-muted fw-semibold d-block">Gastos Hormiga</small>
                    <h4 class="fw-bold text-danger my-1">$ {{ number_format($totalGastosHormiga, 0, ',', '.') }}</h4>
                    <small class="text-muted">Representa el {{ $porcentajeHormiga }}% de tus gastos</small>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="border rounded-4 p-3 h-100">
                    <small class="text-muted fw-semibold d-block">Mayor Rubro de Gasto</small>
                    @if($categoriaMayorGasto)
                        <h5 class="fw-bold text-tecno-blue my-1 text-truncate">{{ $categoriaMayorGasto->categoria }}</h5>
                        <small class="text-muted">$ {{ number_format($categoriaMayorGasto->total, 0, ',', '.') }} acumulados</small>
                    @else
                        <h5 class="fw-bold text-muted my-1">Sin registros</h5>
                        <small class="text-muted">Aún no hay egresos</small>
                    @endif
                </div>
            </div>
        </div>

        <!-- GRÁFICOS INTERACTIVOS -->
        <div class="row g-4 align-items-center">
            <div class="col-lg-8">
                <div class="bg-light rounded-4 p-3">
                    <h6 class="fw-bold text-tecno-blue mb-3">Evolución Mensual: Ingresos, Gastos y Flujo Neto</h6>
                    @if(count($labelsTendencia) > 0)
                        <div style="position: relative; height: 280px;">
                            <canvas id="chartTendenciaMensual"></canvas>
                        </div>
                    @else
                        <p class="text-muted small text-center py-5 mb-0">
                            Registra ingresos o gastos para visualizar la gráfica de evolución mensual.
                        </p>
                    @endif
                </div>
            </div>

            <div class="col-lg-4">
                <div class="bg-light rounded-4 p-3 h-100">
                    <h6 class="fw-bold text-tecno-blue mb-3">Participación por Categoría</h6>
                    @if($gastosPorCategoria->isNotEmpty())
                        <div style="position: relative; height: 280px;">
                            <canvas id="chartCategoriasGasto"></canvas>
                        </div>
                    @else
                        <p class="text-muted small text-center py-5 mb-0">
                            Sin gastos registrados para calcular porcentajes por categoría.
                        </p>
                    @endif
                </div>
            </div>
        </div>
    </div>
<!-- MIS HÁBITOS FINANCIEROS -->
    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <div>
                <h5 class="fw-bold text-tecno-blue mb-1">
                    <i class="bi bi-clipboard2-pulse me-2"></i> Mis Hábitos Financieros
                </h5>
                <p class="text-muted small mb-0">Patrones de consumo, frecuencia de gastos hormiga y disciplina de ahorro.</p>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-light text-dark border px-3 py-2 rounded-pill">
                    Puntaje: <strong>{{ $puntajeHabitos }}/100</strong>
                </span>
                <span class="badge {{ $badgeHabitos }} fs-6 px-3 py-2 rounded-pill">
                    {{ $perfilHabitos }}
                </span>
            </div>
        </div>

        <!-- 4 MÉTRICAS DE HÁBITOS -->
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3">
                <div class="bg-light rounded-4 p-3 h-100">
                    <small class="text-muted fw-semibold d-block">Frecuencia Gasto Hormiga</small>
                    <h4 class="fw-bold {{ $frecuenciaHormiga > 25 ? 'text-danger' : 'text-tecno-blue' }} my-1">
                        {{ $cantidadHormiga }} compra(s)
                    </h4>
                    <small class="text-muted">{{ $frecuenciaHormiga }}% del total de gastos</small>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="bg-light rounded-4 p-3 h-100">
                    <small class="text-muted fw-semibold d-block">Ticket Promedio de Gasto</small>
                    <h4 class="fw-bold text-tecno-blue my-1">$ {{ number_format($ticketPromedioGasto, 0, ',', '.') }}</h4>
                    <small class="text-muted">En {{ $cantidadGastos }} egresos registrados</small>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="bg-light rounded-4 p-3 h-100">
                    <small class="text-muted fw-semibold d-block">Día de Mayor Consumo</small>
                    <h4 class="fw-bold text-tecno-blue my-1">
                        {{ $diaMayorGasto ? $diaMayorGasto->dia : 'Sin datos' }}
                    </h4>
                    <small class="text-muted">
                        {{ $diaMayorGasto ? '$ ' . number_format($diaMayorGasto->total, 0, ',', '.') . ' acumulados' : 'Registra egresos para analizar' }}
                    </small>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="bg-light rounded-4 p-3 h-100">
                    <small class="text-muted fw-semibold d-block">Patrón Predominante</small>
                    @if($tipoGastoPredominante)
                        <h4 class="fw-bold text-tecno-blue my-1">{{ $tipoGastoPredominante->tipo }}</h4>
                        <small class="text-muted">{{ $tipoGastoPredominante->cantidad }} movimientos ($ {{ number_format($tipoGastoPredominante->total, 0, ',', '.') }})</small>
                    @else
                        <h4 class="fw-bold text-success my-1">{{ $presupuestosCumplidos }}/{{ $presupuestosActivos->count() }}</h4>
                        <small class="text-muted">Presupuestos activos cumplidos</small>
                    @endif
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- CONSUMO POR DÍA DE LA SEMANA -->
            <div class="col-lg-6">
                <div class="border rounded-4 p-3 h-100">
                    <h6 class="fw-bold text-tecno-blue mb-3">Consumo por Día de la Semana</h6>
                    @foreach($habitosPorDia as $diaItem)
                        <div class="mb-2">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="fw-semibold">{{ $diaItem->dia }}</span>
                                <span class="text-muted">
                                    $ {{ number_format($diaItem->total, 0, ',', '.') }} ({{ $diaItem->porcentaje }}%)
                                </span>
                            </div>
                            <div class="progress" style="height: 7px;">
                                <div class="progress-bar {{ $diaMayorGasto && $diaMayorGasto->dia === $diaItem->dia ? 'bg-warning' : 'bg-tecno-blue' }}"
                                     role="progressbar"
                                     style="width: {{ $diaItem->porcentaje }}%;">
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- DIAGNÓSTICO DE COMPORTAMIENTO -->
            <div class="col-lg-6">
                <div class="border rounded-4 p-3 h-100">
                    <h6 class="fw-bold text-tecno-blue mb-3">Observaciones de tus Hábitos</h6>
                    @forelse($hallazgosHabitos as $hallazgo)
                        <div class="d-flex align-items-start gap-3 p-2 rounded-3 bg-light mb-2">
                            <i class="bi {{ $hallazgo['icono'] }} fs-4 mt-1"></i>
                            <div>
                                <div class="fw-bold small">{{ $hallazgo['titulo'] }}</div>
                                <small class="text-muted">{{ $hallazgo['detalle'] }}</small>
                            </div>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">
                            Registra ingresos, gastos, metas o presupuestos para generar tu perfil detallado de hábitos financieros.
                        </p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
    <!-- CONSULTA DE PERIODOS ANTERIORES (QUINCENALES O MENSUALES) -->
    <div id="periodos-anteriores" class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <div>
                <h5 class="fw-bold text-tecno-blue mb-1">
                    <i class="bi bi-calendar-range me-2"></i> Historial de Periodos (Mensuales y Quincenales)
                </h5>
                <p class="text-muted small mb-0">
                    Compara tus resultados de periodos anteriores y consulta el detalle de movimientos de cada corte.
                </p>
            </div>

            <div class="btn-group" role="group" aria-label="Tipo de periodo">
                <a href="{{ route('cliente.bienestar', ['tipo_periodo' => 'mensual']) }}#periodos-anteriores"
                   class="btn btn-sm fw-semibold {{ $tipoPeriodo === 'mensual' ? 'bg-tecno-blue text-white' : 'btn-outline-primary' }}">
                    <i class="bi bi-calendar-month me-1"></i> Mensuales
                </a>
                <a href="{{ route('cliente.bienestar', ['tipo_periodo' => 'quincenal']) }}#periodos-anteriores"
                   class="btn btn-sm fw-semibold {{ $tipoPeriodo === 'quincenal' ? 'bg-tecno-blue text-white' : 'btn-outline-primary' }}">
                    <i class="bi bi-calendar2-week me-1"></i> Quincenales
                </a>
            </div>
        </div>

        @php
            $listaPeriodos = $tipoPeriodo === 'quincenal' ? $periodosQuincenales : $periodosMensuales;
        @endphp

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Periodo</th>
                        <th>Rango de Fechas</th>
                        <th class="text-end">Ingresos</th>
                        <th class="text-end">Gastos</th>
                        <th class="text-end">Balance Neto</th>
                        <th class="text-center">Resultado</th>
                        <th class="text-center">Detalle</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($listaPeriodos as $per)
                        <tr>
                            <td>
                                <span class="fw-bold text-tecno-blue">{{ $per->etiqueta }}</span>
                                @if($per->es_actual)
                                    <span class="badge bg-tecno-yellow text-dark ms-1">Actual</span>
                                @else
                                    <span class="badge bg-light text-muted border ms-1">Anterior</span>
                                @endif
                            </td>
                            <td class="small text-muted">{{ $per->rango }}</td>
                            <td class="text-end fw-semibold text-tecno-blue">
                                $ {{ number_format($per->ingresos, 0, ',', '.') }}
                            </td>
                            <td class="text-end fw-semibold text-danger">
                                $ {{ number_format($per->gastos, 0, ',', '.') }}
                            </td>
                            <td class="text-end fw-bold {{ $per->balance >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ $per->balance >= 0 ? '+' : '' }}$ {{ number_format($per->balance, 0, ',', '.') }}
                            </td>
                            <td class="text-center">
                                @if($per->movimientos === 0)
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary">Sin movimientos</span>
                                @elseif($per->balance >= 0)
                                    <span class="badge bg-success bg-opacity-10 text-success">Superávit</span>
                                @else
                                    <span class="badge bg-danger bg-opacity-10 text-danger">Déficit</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <a href="{{ route('cliente.transacciones', ['fecha_desde' => $per->fecha_inicio, 'fecha_hasta' => $per->fecha_fin]) }}"
                                   class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye me-1"></i> Ver ({{ $per->movimientos }})
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <!-- DISTRIBUCIÓN DETALLADA Y COMPARATIVAS MENSUALES (VISTA SQL) -->
    <div class="row g-3 mb-4">
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white">
                <h5 class="fw-bold text-tecno-blue mb-3">
                    <i class="bi bi-pie-chart me-2"></i> Detalle de Gastos por Categoría
                </h5>
                @forelse($gastosPorCategoria as $cat)
                    @php
                        $pctCat = $totalGastos > 0 ? round(($cat->total / $totalGastos) * 100, 1) : 0;
                    @endphp
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small fw-semibold mb-1">
                            <span>{{ $cat->categoria }}</span>
                            <span>$ {{ number_format($cat->total, 0, ',', '.') }} ({{ $pctCat }}%)</span>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar bg-tecno-blue" role="progressbar" style="width: {{ $pctCat }}%;"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-muted small mb-0">Aún no tienes gastos registrados para analizar su distribución por categoría.</p>
                @endforelse
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white">
                <h5 class="fw-bold text-tecno-blue mb-3">
                    <i class="bi bi-bar-chart-line me-2"></i> Comparativas Financieras Mensuales
                </h5>
                @if($comparaciones->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    @foreach(array_keys((array) $comparaciones->first()) as $columna)
                                        @if(!in_array($columna, ['usuario_id', 'id_usuario']))
                                            <th class="text-uppercase small">
                                                {{ $columna === 'anio' ? 'año' : str_replace('_', ' ', $columna) }}
                                            </th>
                                        @endif
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($comparaciones as $fila)
                                    <tr>
                                        @foreach((array) $fila as $columna => $valor)
                                            @if(!in_array($columna, ['usuario_id', 'id_usuario']))
                                                <td>
                                                    @if(in_array($columna, ['anio', 'mes']))
                                                        {{ $valor }}
                                                    @elseif(is_numeric($valor))
                                                        $ {{ number_format((float) $valor, 0, ',', '.') }}
                                                    @else
                                                        {{ $valor }}
                                                    @endif
                                                </td>
                                            @endif
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-muted mb-0 small">
                        Registra movimientos en distintos periodos para visualizar tus comparativas mensuales desde la vista SQL.
                    </p>
                @endif
            </div>
        </div>
    </div>

    <!-- ALERTAS Y RECOMENDACIONES -->
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white">
                <h5 class="fw-bold text-danger mb-3">
                    <i class="bi bi-bell me-2"></i> Alertas Financieras ({{ $alertas->where('leida', false)->count() }} sin leer)
                </h5>
                @forelse($alertas as $alerta)
                    <div class="p-3 rounded-3 mb-2 border {{ $alerta->leida ? 'bg-light text-muted' : 'bg-danger bg-opacity-10 border-danger' }}">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <span class="badge bg-tecno-red mb-1">{{ $alerta->tipo }}</span>
                                <h6 class="fw-bold mb-1">{{ $alerta->titulo }}</h6>
                                <p class="small mb-1">{{ $alerta->mensaje }}</p>
                                <small class="text-muted">{{ $alerta->fecha_generacion }}</small>
                            </div>
                            @if(!$alerta->leida)
                                <form action="{{ route('cliente.alertas.leer', $alerta->id_alerta) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-outline-dark">Leída</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-muted small mb-0">No tienes alertas pendientes. Pulsa «Generar Diagnóstico Ahora» para evaluar tu cuenta.</p>
                @endforelse
            </div>
        </div>

        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white">
                <h5 class="fw-bold text-tecno-blue mb-3">
                    <i class="bi bi-stars me-2"></i> Recomendaciones Personalizadas
                </h5>
                @forelse($recomendaciones as $rec)
                    <div class="p-3 rounded-3 mb-2 bg-light border-start border-4 border-warning">
                        <div class="d-flex justify-content-between">
                            <span class="badge bg-tecno-blue mb-1">{{ $rec->tipo }}</span>
                            <small class="text-muted">{{ $rec->fecha_generacion }}</small>
                        </div>
                        <h6 class="fw-bold mb-1">{{ $rec->titulo }}</h6>
                        <p class="small text-muted mb-0">{{ $rec->descripcion }}</p>
                    </div>
                @empty
                    <p class="text-muted small mb-0">Aún no hay recomendaciones generadas para tu perfil.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- CONSEJOS Y CONTENIDO EDUCATIVO -->
    <div class="row g-3">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white">
                <h5 class="fw-bold text-tecno-blue mb-3">
                    <i class="bi bi-chat-quote me-2"></i> Consejos Financieros
                </h5>
                @forelse($consejos as $consejo)
                    <div class="border-bottom pb-3 mb-3">
                        <span class="badge bg-warning text-dark mb-1">{{ $consejo->categoria }}</span>
                        <h6 class="fw-bold mb-1">{{ $consejo->titulo }}</h6>
                        <p class="small text-muted mb-0">{{ $consejo->contenido }}</p>
                    </div>
                @empty
                    <p class="text-muted small mb-0">Pronto los administradores publicarán consejos de ahorro aquí.</p>
                @endforelse
            </div>
        </div>

        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white">
                <h5 class="fw-bold text-tecno-blue mb-3">
                    <i class="bi bi-book me-2"></i> Contenido Educativo
                </h5>
                @forelse($contenidos as $item)
                    <div class="border-bottom pb-3 mb-3 d-flex justify-content-between align-items-center">
                        <div>
                            <span class="badge bg-tecno-blue mb-1">{{ $item->tipo }} · {{ $item->categoria }}</span>
                            <h6 class="fw-bold mb-1">{{ $item->titulo }}</h6>
                            <p class="small text-muted mb-0">{{ $item->descripcion }}</p>
                        </div>
                        @if($item->url)
                            <a href="{{ $item->url }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary text-nowrap ms-2">
                                Ver recurso
                            </a>
                        @endif
                    </div>
                @empty
                    <p class="text-muted small mb-0">No hay guías o recursos educativos publicados todavía.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const formatoCOP = new Intl.NumberFormat('es-CO', {
            style: 'currency',
            currency: 'COP',
            maximumFractionDigits: 0
        });

        // 1. Gráfico de Tendencia Mensual
        const ctxTendencia = document.getElementById('chartTendenciaMensual');
        if (ctxTendencia) {
            new Chart(ctxTendencia, {
                type: 'bar',
                data: {
                    labels: @json($labelsTendencia),
                    datasets: [
                        {
                            label: 'Ingresos',
                            data: @json($serieIngresos),
                            backgroundColor: '#003399',
                            borderRadius: 6,
                            order: 2
                        },
                        {
                            label: 'Gastos',
                            data: @json($serieGastos),
                            backgroundColor: '#dc3545',
                            borderRadius: 6,
                            order: 2
                        },
                        {
                            type: 'line',
                            label: 'Flujo Neto',
                            data: @json($serieBalance),
                            borderColor: '#f5b800',
                            backgroundColor: 'rgba(245, 184, 0, 0.2)',
                            borderWidth: 3,
                            pointRadius: 5,
                            pointBackgroundColor: '#f5b800',
                            tension: 0.3,
                            order: 1
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'top' },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    return context.dataset.label + ': ' + formatoCOP.format(context.parsed.y);
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function (value) {
                                    return '$ ' + value.toLocaleString('es-CO');
                                }
                            }
                        }
                    }
                }
            });
        }

        // 2. Gráfico de Dona por Categoría
        const ctxCategorias = document.getElementById('chartCategoriasGasto');
        if (ctxCategorias) {
            new Chart(ctxCategorias, {
                type: 'doughnut',
                data: {
                    labels: @json($gastosPorCategoria->pluck('categoria')),
                    datasets: [{
                        data: @json($gastosPorCategoria->pluck('total')->map(fn($v) => (float) $v)),
                        backgroundColor: [
                            '#003399',
                            '#f5b800',
                            '#dc3545',
                            '#198754',
                            '#0dcaf0',
                            '#6f42c1',
                            '#fd7e14'
                        ],
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '62%',
                    plugins: {
                        legend: { position: 'bottom' },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    return context.label + ': ' + formatoCOP.format(context.parsed);
                                }
                            }
                        }
                    }
                }
            });
        }
    });
    // 3. Gráfico de Tendencia Global de la Comunidad (%)
        const ctxGlobalCliente = document.getElementById('chartTendenciaGlobalCliente');
        if (ctxGlobalCliente) {
            new Chart(ctxGlobalCliente, {
                type: 'line',
                data: {
                    labels: @json($globales['labelsTendenciaGlobal']),
                    datasets: [
                        {
                            label: '% Ahorro Promedio Comunidad',
                            data: @json($globales['serieAhorroGlobalPct']),
                            borderColor: '#003893',
                            backgroundColor: 'rgba(0, 56, 147, 0.12)',
                            borderWidth: 3,
                            fill: true,
                            tension: 0.35
                        },
                        {
                            label: '% Gastos Hormiga Comunidad',
                            data: @json($globales['serieHormigaGlobalPct']),
                            borderColor: '#CE1126',
                            backgroundColor: 'rgba(206, 17, 38, 0.1)',
                            borderWidth: 2,
                            borderDash: [5, 5],
                            tension: 0.35
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            ticks: {
                                callback: function (val) { return val + '%'; }
                            }
                        }
                    },
                    plugins: {
                        tooltip: {
                            callbacks: {
                                label: function (ctx) {
                                    return ctx.dataset.label + ': ' + ctx.parsed.y + '%';
                                }
                            }
                        }
                    }
                }
            });
        }
</script>
@endsection