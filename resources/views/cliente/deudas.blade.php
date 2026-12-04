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
            <h2 class="fw-bold text-tecno-blue mb-1">Control de Deudas</h2>
            <p class="text-muted mb-0">Administra tus créditos, cuotas periódicas y registra abonos a saldo.</p>
        </div>
        <button type="button" class="btn btn-tecno-red fw-bold mt-2 mt-md-0" data-bs-toggle="modal" data-bs-target="#modalNuevaDeuda">
            + Registrar Deuda
        </button>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-3 border-start border-4 border-danger">
                <small class="text-uppercase text-muted fw-bold">Saldo Total Pendiente</small>
                <h3 class="fw-bold text-danger mb-0 mt-1">$ {{ number_format($saldoTotalPendiente, 0, ',', '.') }} COP</h3>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-3 border-start border-4 border-warning">
                <small class="text-uppercase text-muted fw-bold">Compromiso en Cuotas</small>
                <h3 class="fw-bold mb-0 mt-1">$ {{ number_format($cuotasMensuales, 0, ',', '.') }} COP</h3>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-3 border-start border-4 border-success">
                <small class="text-uppercase text-muted fw-bold">Obligaciones Liquidadas</small>
                <h3 class="fw-bold text-success mb-0 mt-1">{{ $deudasPagadas }} / {{ $deudas->count() }}</h3>
            </div>
        </div>
    </div>

    <div class="row g-3">
        @forelse($deudas as $d)
            @php $pagada = $d->estado === 'Pagada' || $d->saldo_pendiente <= 0; @endphp
            <div class="col-md-6 col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100 d-flex flex-column justify-content-between bg-white">
                    <div>
                        <div class="d-flex justify-content-between align-items-start mb-1">
                            <h5 class="fw-bold text-tecno-blue mb-0">{{ $d->descripcion }}</h5>
                            <span class="badge {{ $pagada ? 'bg-success' : 'bg-tecno-red' }} rounded-pill">
                                {{ $pagada ? 'Pagada' : 'Activa' }}
                            </span>
                        </div>
                        <p class="text-muted small mb-3">
                            <i class="bi bi-bank me-1"></i> {{ $d->entidad }} · Interés: <strong>{{ $d->tasa_interes }}%</strong>
                        </p>

                        <div class="d-flex justify-content-between small fw-semibold mb-1">
                            <span>Amortizado: {{ $d->porcentaje_pagado }}%</span>
                            <span class="text-muted">Vence: {{ $d->fecha_vencimiento }}</span>
                        </div>
                        <div class="progress mb-3" style="height: 10px;">
                            <div class="progress-bar {{ $pagada ? 'bg-success' : 'bg-tecno-blue' }}"
                                 role="progressbar"
                                 style="width: {{ $d->porcentaje_pagado }}%;">
                            </div>
                        </div>

                        <div class="bg-light rounded-3 p-2 mb-3 small">
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Monto original:</span>
                                <span class="fw-bold">$ {{ number_format($d->monto_original, 0, ',', '.') }}</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Cuota pactada:</span>
                                <span class="fw-bold text-tecno-blue">$ {{ number_format($d->cuota, 0, ',', '.') }}</span>
                            </div>
                            <div class="d-flex justify-content-between border-top mt-1 pt-1">
                                <span class="text-muted">Saldo pendiente:</span>
                                <span class="fw-bold text-danger">$ {{ number_format($d->saldo_pendiente, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </div>

                    <div>
                        @if(!$pagada)
                            <form action="{{ route('cliente.deudas.abonar', $d->id_deuda) }}" method="POST" class="d-flex gap-2 mb-3">
                                @csrf
                                <input type="number" name="monto_pago" class="form-control form-control-sm" step="0.01" min="0.01" value="{{ $d->cuota > 0 ? $d->cuota : '' }}" placeholder="Valor pago" required>
                                <button type="submit" class="btn btn-sm bg-tecno-blue text-white fw-semibold text-nowrap">
                                    Abonar
                                </button>
                            </form>
                        @endif

                        <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                            <button type="button"
                                    class="btn btn-sm btn-outline-primary"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalEditarDeuda{{ $d->id_deuda }}">
                                <i class="bi bi-pencil"></i> Editar
                            </button>

                            <form action="{{ route('cliente.deudas.destroy', $d->id_deuda) }}" method="POST"
                                  data-confirm="¿Eliminar la deuda «{{ $d->descripcion }}» ({{ $d->entidad }})?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-link btn-sm text-danger text-decoration-none p-0">
                                    <i class="bi bi-trash"></i> Eliminar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card border-0 shadow-sm rounded-4 p-5 text-center bg-white">
                    <h5 class="fw-bold text-tecno-blue">Sin deudas registradas</h5>
                    <p class="text-muted mb-3">Registra préstamos, tarjetas de crédito o compromisos financieros para simular su pago.</p>
                    <div>
                        <button type="button" class="btn btn-tecno-red fw-bold" data-bs-toggle="modal" data-bs-target="#modalNuevaDeuda">
                            + Registrar mi primera deuda
                        </button>
                    </div>
                </div>
            </div>
        @endforelse
    </div>
</div>

<!-- MODAL: NUEVA DEUDA -->
<div class="modal fade" id="modalNuevaDeuda" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('cliente.deudas.store') }}" method="POST" class="modal-content rounded-4 border-0 shadow">
            @csrf
            <div class="modal-header bg-tecno-red text-white">
                <h5 class="modal-title fw-bold">Registrar Nueva Deuda</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3">
                    <div class="col-7">
                        <label class="form-label fw-semibold small">Descripción</label>
                        <input type="text" name="descripcion" class="form-control" maxlength="100" placeholder="Ej. Tarjeta de crédito, Crédito estudio" required>
                    </div>
                    <div class="col-5">
                        <label class="form-label fw-semibold small">Entidad</label>
                        <input type="text" name="entidad" class="form-control" maxlength="50" placeholder="Ej. Bancolombia, Nequi" required>
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Monto Original (COP)</label>
                        <input type="number" name="monto_original" class="form-control" step="0.01" min="1" placeholder="3000000" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Saldo Pendiente Actual</label>
                        <input type="number" name="saldo_pendiente" class="form-control" step="0.01" min="0" placeholder="Igual al original si es nueva">
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Cuota Periódica (COP)</label>
                        <input type="number" name="cuota" class="form-control" step="0.01" min="0" placeholder="250000" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Tasa de Interés (%)</label>
                        <input type="number" name="tasa_interes" class="form-control" step="0.01" min="0" max="99.99" value="0">
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Fecha Inicio</label>
                        <input type="date" name="fecha_inicio" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Fecha Vencimiento</label>
                        <input type="date" name="fecha_vencimiento" class="form-control" value="{{ date('Y-m-d', strtotime('+1 year')) }}" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-tecno-red fw-bold">Guardar Deuda</button>
            </div>
        </form>
    </div>
</div>

<!-- MODALES: EDITAR DEUDA -->
@foreach($deudas as $d)
    <div class="modal fade" id="modalEditarDeuda{{ $d->id_deuda }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form action="{{ route('cliente.deudas.update', $d->id_deuda) }}" method="POST" class="modal-content rounded-4 border-0 shadow">
                @csrf
                @method('PUT')
                <div class="modal-header bg-tecno-blue text-white">
                    <h5 class="modal-title fw-bold">Editar Deuda</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2 mb-3">
                        <div class="col-7">
                            <label class="form-label fw-semibold small">Descripción</label>
                            <input type="text" name="descripcion" class="form-control" maxlength="100" value="{{ $d->descripcion }}" required>
                        </div>
                        <div class="col-5">
                            <label class="form-label fw-semibold small">Entidad</label>
                            <input type="text" name="entidad" class="form-control" maxlength="50" value="{{ $d->entidad }}" required>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Monto Original (COP)</label>
                            <input type="number" name="monto_original" class="form-control" step="0.01" min="1" max="99999999.99" value="{{ (float) $d->monto_original }}" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Saldo Pendiente (COP)</label>
                            <input type="number" name="saldo_pendiente" class="form-control" step="0.01" min="0" max="99999999.99" value="{{ (float) $d->saldo_pendiente }}" required>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Cuota Periódica (COP)</label>
                            <input type="number" name="cuota" class="form-control" step="0.01" min="0" max="99999999.99" value="{{ (float) $d->cuota }}" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Tasa de Interés (%)</label>
                            <input type="number" name="tasa_interes" class="form-control" step="0.01" min="0" max="99.99" value="{{ (float) $d->tasa_interes }}">
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Fecha Inicio</label>
                            <input type="date" name="fecha_inicio" class="form-control" value="{{ \Illuminate\Support\Str::substr($d->fecha_inicio, 0, 10) }}" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Fecha Vencimiento</label>
                            <input type="date" name="fecha_vencimiento" class="form-control" value="{{ \Illuminate\Support\Str::substr($d->fecha_vencimiento, 0, 10) }}" required>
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