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
            <h2 class="fw-bold text-tecno-blue mb-1">Historial de Transacciones</h2>
            <p class="text-muted mb-0">Consulta, filtra y administra todos tus ingresos y gastos simulados.</p>
        </div>
        <a href="{{ route('cliente.dashboard') }}" class="btn btn-outline-primary fw-semibold mt-2 mt-md-0">
            <i class="bi bi-arrow-left me-1"></i> Volver al Dashboard
        </a>
    </div>

    <!-- RESUMEN DEL FILTRO ACTUAL -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-3 border-start border-4 border-primary">
                <small class="text-uppercase text-muted fw-bold">Ingresos Filtrados</small>
                <h4 class="fw-bold text-tecno-blue mb-0 mt-1">$ {{ number_format($totalIngresos, 0, ',', '.') }} COP</h4>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-3 border-start border-4 border-danger">
                <small class="text-uppercase text-muted fw-bold">Gastos Filtrados</small>
                <h4 class="fw-bold text-danger mb-0 mt-1">$ {{ number_format($totalGastos, 0, ',', '.') }} COP</h4>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-3 border-start border-4 border-warning">
                <small class="text-uppercase text-muted fw-bold">Flujo Neto del Filtro</small>
                <h4 class="fw-bold mb-0 mt-1">$ {{ number_format($totalIngresos - $totalGastos, 0, ',', '.') }} COP</h4>
            </div>
        </div>
    </div>

    <!-- BARRA DE FILTROS -->
    <div class="card border-0 shadow-sm rounded-4 p-3 mb-4 bg-white">
        <form id="formFiltrosTransacciones" action="{{ route('cliente.transacciones') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Periodo rápido (Mes / Quincena)</label>
                @php
                    $opcionesPeriodos = [];
                    $mesesNombres = [
                        '01' => 'Ene', '02' => 'Feb', '03' => 'Mar', '04' => 'Abr',
                        '05' => 'May', '06' => 'Jun', '07' => 'Jul', '08' => 'Ago',
                        '09' => 'Sep', '10' => 'Oct', '11' => 'Nov', '12' => 'Dic',
                    ];
                    for ($i = 0; $i < 6; $i++) {
                        $m = \Carbon\Carbon::today()->subMonths($i);
                        $mNum = $m->format('m');
                        $yNum = $m->format('Y');
                        $mNom = $mesesNombres[$mNum] ?? $mNum;
                        $iniMes = $m->copy()->startOfMonth()->toDateString();
                        $finMes = $m->copy()->endOfMonth()->toDateString();
                        $iniQ1 = $m->copy()->day(1)->toDateString();
                        $finQ1 = $m->copy()->day(15)->toDateString();
                        $iniQ2 = $m->copy()->day(16)->toDateString();

                        $opcionesPeriodos[] = ['label' => "Mes: {$mNom} {$yNum}", 'desde' => $iniMes, 'hasta' => $finMes];
                        $opcionesPeriodos[] = ['label' => "2da Quincena {$mNom} {$yNum}", 'desde' => $iniQ2, 'hasta' => $finMes];
                        $opcionesPeriodos[] = ['label' => "1ra Quincena {$mNom} {$yNum}", 'desde' => $iniQ1, 'hasta' => $finQ1];
                    }
                @endphp
                <select id="selectorPeriodoRapido" class="form-select">
                    <option value="">Personalizado / Todos</option>
                    @foreach($opcionesPeriodos as $op)
                        <option value="{{ $op['desde'] }}|{{ $op['hasta'] }}"
                            {{ ($fechaDesde === $op['desde'] && $fechaHasta === $op['hasta']) ? 'selected' : '' }}>
                            {{ $op['label'] }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Buscar</label>
                <input type="text" name="buscar" value="{{ $buscar }}" class="form-control" placeholder="Salario, Comida...">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Tipo</label>
                <select name="tipo" class="form-select">
                    <option value="todos" {{ $tipo === 'todos' ? 'selected' : '' }}>Todos</option>
                    <option value="ingreso" {{ $tipo === 'ingreso' ? 'selected' : '' }}>Solo Ingresos</option>
                    <option value="gasto" {{ $tipo === 'gasto' ? 'selected' : '' }}>Solo Gastos</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Desde</label>
                <input type="date" id="filtroFechaDesde" name="fecha_desde" value="{{ $fechaDesde }}" class="form-control">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Hasta</label>
                <input type="date" id="filtroFechaHasta" name="fecha_hasta" value="{{ $fechaHasta }}" class="form-control">
            </div>
            <div class="col-md-1 d-flex gap-1">
                <button type="submit" class="btn bg-tecno-blue text-white fw-semibold w-100" title="Filtrar">
                    <i class="bi bi-funnel"></i>
                </button>
                <a href="{{ route('cliente.transacciones') }}" class="btn btn-light border" title="Limpiar">
                    <i class="bi bi-x-lg"></i>
                </a>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const selector = document.getElementById('selectorPeriodoRapido');
            if (!selector) return;

            selector.addEventListener('change', function () {
                if (!this.value) return;
                const [desde, hasta] = this.value.split('|');
                document.getElementById('filtroFechaDesde').value = desde;
                document.getElementById('filtroFechaHasta').value = hasta;
                document.getElementById('formFiltrosTransacciones').submit();
            });
        });
    </script>

    <!-- TABLA DE MOVIMIENTOS -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Fecha</th>
                        <th>Tipo</th>
                        <th>Descripción</th>
                        <th>Categoría</th>
                        <th>Clasificación</th>
                        <th class="text-end">Monto (COP)</th>
                        <th class="text-center pe-4">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transacciones as $mov)
                        <tr>
                            <td class="ps-4 text-muted small">{{ $mov->fecha }}</td>
                            <td>
                                @if($mov->tipo === 'ingreso')
                                    <span class="badge bg-tecno-blue">Ingreso</span>
                                @else
                                    <span class="badge bg-tecno-red">Gasto</span>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $mov->descripcion }}</div>
                                @if($mov->observaciones)
                                    <small class="text-muted">{{ $mov->observaciones }}</small>
                                @endif
                            </td>
                            <td>{{ $mov->categoria }}</td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $mov->etiqueta }}</span>
                            </td>
                            <td class="text-end fw-bold {{ $mov->tipo === 'ingreso' ? 'text-tecno-blue' : 'text-danger' }}">
                                {{ $mov->tipo === 'ingreso' ? '+' : '-' }}$ {{ number_format($mov->monto, 0, ',', '.') }}
                            </td>
                            <td class="text-center pe-4">
                                @if($mov->tipo === 'ingreso')
                                    <div class="d-flex justify-content-center gap-1">
                                        <button type="button"
                                                class="btn btn-sm btn-outline-primary"
                                                title="Editar ingreso"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalEditarIngreso{{ $mov->id }}">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <form action="{{ route('cliente.ingresos.destroy', $mov->id) }}" method="POST"
                                        data-confirm="¿Eliminar el ingreso «{{ $mov->descripcion }}» por $ {{ number_format($mov->monto, 0, ',', '.') }}?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Eliminar">
                                            <i class="bi bi-trash"></i>
                                        </button>
</form>
                                    </div>
                                @else
                                    <form action="{{ route('cliente.gastos.destroy', $mov->id) }}" method="POST"
                                data-confirm="¿Eliminar el gasto «{{ $mov->descripcion }}» por $ {{ number_format($mov->monto, 0, ',', '.') }}?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Eliminar">
                                    <i class="bi bi-trash"></i>
                                </button>
</form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                No se encontraron transacciones con los filtros seleccionados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODALES DE EDICIÓN DE INGRESOS -->
    <datalist id="categoriasIngresoList">
        <option value="Salario">
        <option value="Freelance">
        <option value="Inversiones">
        <option value="Ventas">
        <option value="Bonos">
        <option value="Otros">
    </datalist>

    @foreach($transacciones->where('tipo', 'ingreso') as $mov)
        <div class="modal fade" id="modalEditarIngreso{{ $mov->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form action="{{ route('cliente.ingresos.update', $mov->id) }}" method="POST" class="modal-content rounded-4 border-0 shadow">
                    @csrf
                    @method('PUT')
                    <div class="modal-header bg-tecno-blue text-white">
                        <h5 class="modal-title fw-bold">Editar Ingreso</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Descripción</label>
                            <input type="text" name="descripcion" class="form-control" maxlength="100" value="{{ $mov->descripcion }}" required>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Monto (COP)</label>
                                <input type="number" name="monto" step="0.01" min="0.01" max="99999999.99" class="form-control" value="{{ (float) $mov->monto }}" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Fecha</label>
                                <input type="date" name="fecha_ingreso" class="form-control" value="{{ \Illuminate\Support\Str::substr($mov->fecha, 0, 10) }}" required>
                            </div>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Categoría</label>
                                <input type="text" name="categoria" list="categoriasIngresoList" class="form-control" maxlength="30" value="{{ $mov->categoria }}" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Tipo de Ingreso</label>
                                @php
                                    $tiposIngreso = ['Fijo', 'Variable', 'Extra', 'Ocasional'];
                                @endphp
                                <select name="tipo_ingreso" class="form-select" required>
                                    @if(!in_array($mov->etiqueta, $tiposIngreso))
                                        <option value="{{ $mov->etiqueta }}" selected>{{ $mov->etiqueta }}</option>
                                    @endif
                                    @foreach($tiposIngreso as $ti)
                                        <option value="{{ $ti }}" {{ $mov->etiqueta === $ti ? 'selected' : '' }}>{{ $ti }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Observaciones (opcional)</label>
                            <input type="text" name="observaciones" class="form-control" maxlength="150" value="{{ $mov->observaciones }}">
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
</div>
@endsection