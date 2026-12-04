@extends('layouts.app')

@section('content')
@php
    $fallback_analisis = (object) [
        'balance' => 0,
        'total_ingresos' => 0,
        'total_gastos' => 0,
        'endeudamiento_total' => 0,
        'capacidad_ahorro' => 0,
    ];

    $data = $analisis ?? $fallback_analisis;
    $gastosList = $gastosRecientes ?? collect();
@endphp

<div class="container-fluid">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger rounded-3">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row mb-4 align-items-center">
        <div class="col-md-7">
            <h2 class="fw-bold text-tecno-blue">Gestión Financiera</h2>
            <p class="text-muted mb-0">Control integral de ingresos, gastos, presupuestos y metas de ahorro.</p>
        </div>
        <div class="col-md-5 d-flex flex-wrap justify-content-md-end gap-2 mt-3 mt-md-0">
            <button type="button" class="btn btn-tecno-yellow text-dark fw-bold" data-bs-toggle="modal" data-bs-target="#modalIngreso">
                + Registrar Ingreso
            </button>
            <button type="button" class="btn btn-tecno-red text-white fw-bold" data-bs-toggle="modal" data-bs-target="#modalGasto">
                + Registrar Gasto
            </button>
        </div>
    </div>

    <!-- TARJETAS DE MÉTRICAS -->
    <div class="row g-3 mb-4">
        <!-- Tarjeta Balance -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-3">
                <h6 class="text-uppercase text-muted fw-bold mb-3">Balance Total Disponible</h6>
                <h2 class="fw-bolder mb-1">$ {{ number_format($data->balance, 0, ',', '.') }} COP</h2>
                @if($data->balance >= 0)
                    <span class="badge bg-success bg-opacity-25 text-success rounded-pill px-3 align-self-start">
                        <i class="bi bi-arrow-up-right"></i> Estado Saludable
                    </span>
                @else
                    <span class="badge bg-danger bg-opacity-25 text-danger rounded-pill px-3 align-self-start">
                        <i class="bi bi-arrow-down-right"></i> Balance en Déficit
                    </span>
                @endif
            </div>
        </div>

        <!-- Tarjeta Gastos -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-danger bg-opacity-10 border border-danger border-opacity-25">
                <h6 class="text-uppercase text-danger fw-bold mb-3">Gastos Ejecutados</h6>
                <h2 class="text-danger fw-bolder mb-1">$ {{ number_format($data->total_gastos, 0, ',', '.') }} COP</h2>
                @if($data->total_gastos > 0)
                    <small class="text-danger">Revisa tus gastos hormiga del mes.</small>
                @else
                    <small class="text-muted">Sin gastos registrados aún.</small>
                @endif
            </div>
        </div>

        <!-- Tarjeta Ahorro -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-3 border-start border-4 border-warning">
                <h6 class="text-uppercase text-muted fw-bold mb-3">Capacidad de Ahorro Sugerida</h6>
                <h2 class="text-warning fw-bolder mb-1">$ {{ number_format($data->capacidad_ahorro, 0, ',', '.') }} COP</h2>
                <small class="text-muted">Basado en el 20% de dinero libre</small>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <!-- GRÁFICO (CHART.JS) -->
        <div class="col-md-7">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="fw-bold text-tecno-blue mb-0">Flujo de Caja Mensual</h5>
                        <small class="text-muted">Comparativa entre ingresos, gastos y balance disponible</small>
                    </div>
                </div>
                <div style="position: relative; height: 280px; width: 100%;">
                    <canvas id="flujoCajaChart"></canvas>
                </div>
            </div>
        </div>

        <!-- LISTA DE GASTOS RECIENTES -->
        <div class="col-md-5">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                <h5 class="fw-bold mb-4">Gastos Recientes</h5>
                <ul class="list-group list-group-flush">
                    @forelse($gastosList as $gasto)
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <div>
                                <h6 class="mb-0 fw-bold">{{ $gasto->descripcion }}</h6>
                                <small class="text-muted">{{ $gasto->categoria }} · {{ $gasto->fecha_gasto }}</small>
                                @if($gasto->es_gasto_hormiga)
                                    <span class="badge bg-tecno-red ms-1">Gasto Hormiga</span>
                                @endif
                            </div>
                            <span class="text-danger fw-bold">-$ {{ number_format($gasto->monto, 0, ',', '.') }}</span>
                        </li>
                    @empty
                        <li class="list-group-item text-muted text-center py-4 px-0 border-0">
                            Aún no tienes gastos registrados. Usa el botón <strong>+ Registrar Gasto</strong> para simular tu primer movimiento.
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: REGISTRAR GASTO -->
<div class="modal fade" id="modalGasto" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ url('/panel/gastos') }}" method="POST" class="modal-content rounded-4 border-0 shadow">
            @csrf
            <div class="modal-header bg-tecno-blue text-white">
                <h5 class="modal-title fw-bold">Registrar Nuevo Gasto</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Descripción</label>
                    <input type="text" name="descripcion" class="form-control" maxlength="100" placeholder="Ej. Almuerzo ejecutivo, Transporte..." required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Monto (COP)</label>
                        <input type="number" name="monto" class="form-control" step="0.01" min="0.01" placeholder="15000" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Fecha</label>
                        <input type="date" name="fecha_gasto" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Categoría</label>
                    <select name="categoria" class="form-select" required>
                        <option value="Alimentación">Alimentación</option>
                        <option value="Transporte">Transporte</option>
                        <option value="Servicios Públicos">Servicios Públicos</option>
                        <option value="Café & Salidas">Café & Salidas</option>
                        <option value="Educación">Educación</option>
                        <option value="Salud">Salud</option>
                        <option value="Otros">Otros</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Observaciones (opcional)</label>
                    <input type="text" name="observaciones" class="form-control" maxlength="150">
                </div>
                <div class="d-flex gap-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="es_gasto_hormiga" value="1" id="checkHormiga">
                        <label class="form-check-label small" for="checkHormiga">Es gasto hormiga</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="es_necesario" value="1" id="checkNecesario" checked>
                        <label class="form-check-label small" for="checkNecesario">Es gasto necesario</label>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-tecno-red fw-bold">Guardar Gasto</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: REGISTRAR INGRESO -->
<div class="modal fade" id="modalIngreso" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ url('/panel/ingresos') }}" method="POST" class="modal-content rounded-4 border-0 shadow">
            @csrf
            <div class="modal-header bg-tecno-yellow text-dark">
                <h5 class="modal-title fw-bold">Registrar Nuevo Ingreso</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Descripción</label>
                    <input type="text" name="descripcion" class="form-control" maxlength="100" placeholder="Ej. Salario quincenal, Proyecto freelance..." required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Monto (COP)</label>
                        <input type="number" name="monto" class="form-control" step="0.01" min="0.01" placeholder="1500000" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Fecha</label>
                        <input type="date" name="fecha_ingreso" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Categoría</label>
                        <select name="categoria" class="form-select" required>
                            <option value="Salario">Salario</option>
                            <option value="Freelance">Freelance / Honorarios</option>
                            <option value="Ventas">Ventas</option>
                            <option value="Inversiones">Inversiones</option>
                            <option value="Bonificaciones">Bonificaciones</option>
                            <option value="Otros">Otros</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Tipo de Ingreso</label>
                        <select name="tipo_ingreso" class="form-select" required>
                            <option value="Fijo">Fijo</option>
                            <option value="Variable">Variable</option>
                            <option value="Extra">Extra</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Observaciones (opcional)</label>
                    <input type="text" name="observaciones" class="form-control" maxlength="150">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-tecno-yellow fw-bold">Guardar Ingreso</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const ctx = document.getElementById('flujoCajaChart').getContext('2d');
        const formatoCOP = new Intl.NumberFormat('es-CO', {
            style: 'currency',
            currency: 'COP',
            maximumFractionDigits: 0
        });

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['Ingresos', 'Gastos', 'Balance'],
                datasets: [{
                    label: 'Monto',
                    data: [{{ $data->total_ingresos }}, {{ $data->total_gastos }}, {{ $data->balance }}],
                    backgroundColor: ['#003893', '#CE1126', '#FCD116'],
                    borderRadius: 8,
                    maxBarThickness: 58,
                    minBarLength: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return ' ' + formatoCOP.format(context.parsed.y);
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '$ ' + value.toLocaleString('es-CO');
                            }
                        }
                    }
                }
            }
        });
    });
</script>
@endsection