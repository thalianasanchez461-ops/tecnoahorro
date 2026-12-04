@extends('layouts.app')

@section('content')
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

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-tecno-blue mb-1">Presupuestos</h2>
            <p class="text-muted mb-0">Establece topes de gasto por periodo y compáralos contra tus egresos reales.</p>
        </div>
        <button type="button" class="btn btn-tecno-yellow fw-bold mt-2 mt-md-0" data-bs-toggle="modal" data-bs-target="#modalNuevoPresupuesto">
            + Nuevo Presupuesto
        </button>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 border-start border-4 border-primary">
                <small class="text-uppercase text-muted fw-bold">Tope Total Presupuestado (Activos)</small>
                <h3 class="fw-bold text-tecno-blue mb-0 mt-1">$ {{ number_format($totalPresupuestado, 0, ',', '.') }} COP</h3>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 border-start border-4 border-danger">
                <small class="text-uppercase text-muted fw-bold">Gasto Ejecutado en Periodos Activos</small>
                <h3 class="fw-bold text-danger mb-0 mt-1">$ {{ number_format($totalEjecutado, 0, ',', '.') }} COP</h3>
            </div>
        </div>
    </div>

    <div class="row g-3">
        @forelse($presupuestos as $p)
            <div class="col-md-6 col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100 d-flex flex-column justify-content-between bg-white">
                    <div>
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <h5 class="fw-bold text-tecno-blue mb-0">{{ $p->nombre }}</h5>
                                <small class="text-muted">{{ $p->periodo }} · {{ $p->fecha_inicio }} al {{ $p->fecha_fin }}</small>
                            </div>
                            <span class="badge {{ $p->estado ? 'bg-success' : 'bg-secondary' }} rounded-pill">
                                {{ $p->estado ? 'Activo' : 'Inactivo' }}
                            </span>
                        </div>

                        <div class="d-flex justify-content-between small fw-semibold mt-3 mb-1">
                            <span>Consumo: {{ $p->porcentaje }}%</span>
                            @if($p->excedido)
                                <span class="text-danger fw-bold">¡Presupuesto excedido!</span>
                            @endif
                        </div>

                        <div class="progress mb-3" style="height: 12px;">
                            <div class="progress-bar {{ $p->excedido ? 'bg-tecno-red' : ($p->porcentaje >= 80 ? 'bg-warning' : 'bg-tecno-blue') }}"
                                 role="progressbar"
                                 style="width: {{ $p->porcentaje }}%;">
                            </div>
                        </div>

                        <div class="bg-light rounded-3 p-2 mb-3 small">
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Límite asignado:</span>
                                <span class="fw-bold">$ {{ number_format($p->monto_total, 0, ',', '.') }}</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Gastos en el rango:</span>
                                <span class="fw-bold text-danger">$ {{ number_format($p->gastado, 0, ',', '.') }}</span>
                            </div>
                            <div class="d-flex justify-content-between border-top mt-1 pt-1">
                                <span class="text-muted">Disponible:</span>
                                <span class="fw-bold {{ $p->disponible >= 0 ? 'text-success' : 'text-danger' }}">
                                    $ {{ number_format($p->disponible, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                        <div class="d-flex gap-1">
                            <button type="button"
                                    class="btn btn-sm btn-outline-primary"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalEditarPresupuesto{{ $p->id_presupuesto }}">
                                <i class="bi bi-pencil"></i> Editar
                            </button>
                            <form action="{{ route('cliente.presupuestos.toggle', $p->id_presupuesto) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-sm btn-outline-secondary">
                                    {{ $p->estado ? 'Pausar' : 'Activar' }}
                                </button>
                            </form>
                        </div>
                        <form action="{{ route('cliente.presupuestos.destroy', $p->id_presupuesto) }}" method="POST"
                              data-confirm="¿Eliminar el presupuesto «{{ $p->nombre }}»?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-link btn-sm text-danger text-decoration-none p-0">
                                <i class="bi bi-trash"></i> Eliminar
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card border-0 shadow-sm rounded-4 p-5 text-center bg-white">
                    <h5 class="fw-bold text-tecno-blue">Aún no has definido presupuestos</h5>
                    <p class="text-muted mb-3">Crea un límite mensual o quincenal para vigilar automáticamente cuánto llevas gastado.</p>
                    <div>
                        <button type="button" class="btn btn-tecno-yellow fw-bold" data-bs-toggle="modal" data-bs-target="#modalNuevoPresupuesto">
                            + Crear mi primer presupuesto
                        </button>
                    </div>
                </div>
            </div>
        @endforelse
    </div>
</div>

<!-- MODAL: NUEVO PRESUPUESTO -->
<div class="modal fade" id="modalNuevoPresupuesto" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('cliente.presupuestos.store') }}" method="POST" class="modal-content rounded-4 border-0 shadow">
            @csrf
            <div class="modal-header bg-tecno-blue text-white">
                <h5 class="modal-title fw-bold">Nuevo Presupuesto</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Nombre del presupuesto</label>
                    <input type="text" name="nombre" class="form-control" maxlength="50" placeholder="Ej. Presupuesto Noviembre, Gastos Fijos..." required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Monto Límite (COP)</label>
                        <input type="number" name="monto_total" class="form-control" step="0.01" min="1" placeholder="1200000" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Periodo</label>
                        <select name="periodo" class="form-select" required>
                            <option value="Mensual">Mensual</option>
                            <option value="Quincenal">Quincenal</option>
                            <option value="Semanal">Semanal</option>
                            <option value="Anual">Anual</option>
                        </select>
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Fecha Inicio</label>
                        <input type="date" name="fecha_inicio" class="form-control" value="{{ date('Y-m-01') }}" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Fecha Fin</label>
                        <input type="date" name="fecha_fin" class="form-control" value="{{ date('Y-m-t') }}" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-tecno-yellow fw-bold">Guardar Presupuesto</button>
            </div>
        </form>
    </div>
</div>

<!-- MODALES: EDITAR PRESUPUESTO -->
@php
    $periodosPresupuesto = ['Mensual', 'Quincenal', 'Semanal', 'Anual'];
@endphp
@foreach($presupuestos as $p)
    <div class="modal fade" id="modalEditarPresupuesto{{ $p->id_presupuesto }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form action="{{ route('cliente.presupuestos.update', $p->id_presupuesto) }}" method="POST" class="modal-content rounded-4 border-0 shadow">
                @csrf
                @method('PUT')
                <div class="modal-header bg-tecno-blue text-white">
                    <h5 class="modal-title fw-bold">Editar Presupuesto</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Nombre del presupuesto</label>
                        <input type="text" name="nombre" class="form-control" maxlength="50" value="{{ $p->nombre }}" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Monto Límite (COP)</label>
                            <input type="number" name="monto_total" class="form-control" step="0.01" min="1" max="99999999.99" value="{{ (float) $p->monto_total }}" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Periodo</label>
                            <select name="periodo" class="form-select" required>
                                @if(!in_array($p->periodo, $periodosPresupuesto))
                                    <option value="{{ $p->periodo }}" selected>{{ $p->periodo }}</option>
                                @endif
                                @foreach($periodosPresupuesto as $per)
                                    <option value="{{ $per }}" {{ $p->periodo === $per ? 'selected' : '' }}>{{ $per }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Fecha Inicio</label>
                            <input type="date" name="fecha_inicio" class="form-control" value="{{ \Illuminate\Support\Str::substr($p->fecha_inicio, 0, 10) }}" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Fecha Fin</label>
                            <input type="date" name="fecha_fin" class="form-control" value="{{ \Illuminate\Support\Str::substr($p->fecha_fin, 0, 10) }}" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-tecno-yellow fw-bold">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
@endforeach
@endsection