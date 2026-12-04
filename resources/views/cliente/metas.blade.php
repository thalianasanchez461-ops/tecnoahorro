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
            <h2 class="fw-bold text-tecno-blue mb-1">Metas de Ahorro</h2>
            <p class="text-muted mb-0">Define tus objetivos financieros, recibe recomendaciones y haz seguimiento a cada abono.</p>
        </div>
        <button type="button" class="btn btn-tecno-yellow fw-bold mt-2 mt-md-0" data-bs-toggle="modal" data-bs-target="#modalNuevaMeta">
            + Nueva Meta de Ahorro
        </button>
    </div>

    <!-- TARJETAS DE RESUMEN -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-3 border-start border-4 border-primary">
                <small class="text-uppercase text-muted fw-bold">Total Ahorrado en Metas</small>
                <h3 class="fw-bold text-tecno-blue mb-0 mt-1">$ {{ number_format($totalAhorrado, 0, ',', '.') }} COP</h3>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-3 border-start border-4 border-warning">
                <small class="text-uppercase text-muted fw-bold">Objetivo Global Acumulado</small>
                <h3 class="fw-bold mb-0 mt-1">$ {{ number_format($totalObjetivo, 0, ',', '.') }} COP</h3>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-3 border-start border-4 border-success">
                <small class="text-uppercase text-muted fw-bold">Metas Completadas</small>
                <h3 class="fw-bold text-success mb-0 mt-1">{{ $metasCompletadas }} / {{ $metas->count() }}</h3>
            </div>
        </div>
    </div>

    <!-- RECOMENDACIONES INTELIGENTES DE METAS Y AHORRO -->
    @if(count($recomendacionesAhorro) > 0)
        <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                <div>
                    <h5 class="fw-bold text-tecno-blue mb-1">
                        <i class="bi bi-lightbulb-fill text-warning me-2"></i> Recomendaciones de Metas y Ahorro
                    </h5>
                    <p class="text-muted small mb-0">Sugerencias calculadas automáticamente según tus ingresos, gastos y plazos activos.</p>
                </div>
                @if($capacidadAhorro > 0)
                    <span class="badge bg-success bg-opacity-10 text-success border border-success px-3 py-2 rounded-pill">
                        Ahorro mensual sugerido: <strong>$ {{ number_format($capacidadAhorro, 0, ',', '.') }} COP</strong>
                    </span>
                @endif
            </div>

            <div class="row g-3">
                @foreach($recomendacionesAhorro as $rec)
                    <div class="col-md-6">
                        <div class="bg-light rounded-4 p-3 h-100 border-start border-4 border-warning d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge {{ $rec['badge'] }}">{{ $rec['tipo'] }}</span>
                                    <i class="bi {{ $rec['icono'] }} fs-5"></i>
                                </div>
                                <h6 class="fw-bold text-tecno-blue mb-1">{{ $rec['titulo'] }}</h6>
                                <p class="small text-muted mb-2">{{ $rec['descripcion'] }}</p>
                            </div>

                            @if(!empty($rec['accion']))
                                <div class="pt-1">
                                    @if($rec['accion']['tipo'] === 'prefill')
                                        <button type="button"
                                                class="btn btn-sm btn-tecno-yellow fw-bold btn-prefill-meta"
                                                data-nombre="{{ $rec['accion']['nombre'] }}"
                                                data-descripcion="{{ $rec['accion']['descripcion'] }}"
                                                data-monto="{{ $rec['accion']['monto'] }}"
                                                data-fecha="{{ $rec['accion']['fecha'] }}">
                                            {{ $rec['accion']['texto'] }}
                                        </button>
                                    @elseif($rec['accion']['tipo'] === 'modal')
                                        <button type="button"
                                                class="btn btn-sm btn-outline-primary fw-semibold"
                                                data-bs-toggle="modal"
                                                data-bs-target="{{ $rec['accion']['target'] }}">
                                            <i class="bi bi-calendar-check me-1"></i> {{ $rec['accion']['texto'] }}
                                        </button>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- LISTADO DE METAS -->
    <div class="row g-3">
        @forelse($metas as $meta)
            <div class="col-md-6 col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100 d-flex flex-column justify-content-between bg-white">
                    <div>
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h5 class="fw-bold text-tecno-blue mb-0">{{ $meta->nombre }}</h5>
                            <span class="badge {{ $meta->completada ? 'bg-success' : ($meta->vencida ? 'bg-danger' : 'bg-tecno-yellow text-dark') }} rounded-pill">
                                {{ $meta->completada ? 'Completada' : ($meta->vencida ? 'Plazo vencido' : 'Activa') }}
                            </span>
                        </div>

                        @if($meta->descripcion)
                            <p class="text-muted small mb-3">{{ $meta->descripcion }}</p>
                        @endif

                        <div class="d-flex justify-content-between small fw-semibold mb-1">
                            <span>Progreso: {{ $meta->porcentaje }}%</span>
                            <span class="text-muted">Meta: {{ $meta->fecha_objetivo }}</span>
                        </div>

                        <div class="progress mb-3" style="height: 12px;">
                            <div class="progress-bar {{ $meta->completada ? 'bg-success' : 'bg-tecno-blue' }}"
                                 role="progressbar"
                                 style="width: {{ $meta->porcentaje }}%;"
                                 aria-valuenow="{{ $meta->porcentaje }}"
                                 aria-valuemin="0"
                                 aria-valuemax="100">
                            </div>
                        </div>

                        <div class="bg-light rounded-3 p-2 mb-3 small">
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Ahorrado:</span>
                                <span class="fw-bold text-tecno-blue">$ {{ number_format($meta->monto_actual, 0, ',', '.') }}</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Objetivo:</span>
                                <span class="fw-bold">$ {{ number_format($meta->monto_objetivo, 0, ',', '.') }}</span>
                            </div>
                            <div class="d-flex justify-content-between border-top mt-1 pt-1">
                                <span class="text-muted">Faltante:</span>
                                <span class="fw-bold text-danger">$ {{ number_format($meta->faltante, 0, ',', '.') }}</span>
                            </div>
                        </div>

                        @if(!$meta->completada)
                            <div class="rounded-3 p-2 mb-3 small bg-primary bg-opacity-10 border border-primary border-opacity-25">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="text-tecno-blue fw-semibold">
                                        <i class="bi bi-stars me-1"></i> Cuota sugerida:
                                    </span>
                                    <button type="button"
                                            class="btn btn-link btn-sm p-0 text-decoration-none fw-bold btn-usar-cuota"
                                            data-target="inputAbono{{ $meta->id_meta }}"
                                            data-valor="{{ $meta->cuota_quincenal_sugerida }}">
                                        Usar quincenal
                                    </button>
                                </div>
                                <div class="text-muted mt-1">
                                    <strong>$ {{ number_format($meta->cuota_quincenal_sugerida, 0, ',', '.') }}</strong> /quincena ·
                                    <strong>$ {{ number_format($meta->cuota_mensual_sugerida, 0, ',', '.') }}</strong> /mes
                                </div>
                            </div>
                        @endif
                    </div>

                    <div>
                        <!-- FORMULARIO RÁPIDO DE ABONO -->
                        <form action="{{ route('cliente.metas.abonar', $meta->id_meta) }}" method="POST" class="d-flex gap-2 mb-3">
                            @csrf
                            <input type="number" id="inputAbono{{ $meta->id_meta }}" name="monto_abono" class="form-control form-control-sm" step="0.01" min="0.01" placeholder="Monto a abonar (COP)" required>
                            <button type="submit" class="btn btn-sm bg-tecno-blue text-white fw-semibold text-nowrap">
                                + Abonar
                            </button>
                        </form>

                        <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                            <button type="button"
                                    class="btn btn-sm btn-outline-primary"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalEditarMeta{{ $meta->id_meta }}">
                                <i class="bi bi-pencil"></i> Editar
                            </button>

                            <form action="{{ route('cliente.metas.destroy', $meta->id_meta) }}" method="POST"
                                  data-confirm="¿Eliminar la meta de ahorro «{{ $meta->nombre }}»?">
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
                    <h5 class="fw-bold text-tecno-blue">Aún no tienes metas de ahorro registradas</h5>
                    <p class="text-muted mb-3">Crea tu primer objetivo (fondo de emergencia, viaje, equipo) y empieza a simular tus abonos.</p>
                    <div>
                        <button type="button" class="btn btn-tecno-yellow fw-bold" data-bs-toggle="modal" data-bs-target="#modalNuevaMeta">
                            + Crear mi primera meta
                        </button>
                    </div>
                </div>
            </div>
        @endforelse
    </div>
</div>

<!-- MODAL: NUEVA META DE AHORRO -->
<div class="modal fade" id="modalNuevaMeta" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('cliente.metas.store') }}" method="POST" class="modal-content rounded-4 border-0 shadow">
            @csrf
            <div class="modal-header bg-tecno-blue text-white">
                <h5 class="modal-title fw-bold">Crear Nueva Meta de Ahorro</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Nombre de la meta</label>
                    <input type="text" id="nuevaMetaNombre" name="nombre" class="form-control" maxlength="50" placeholder="Ej. Fondo de emergencia, Portátil nuevo..." required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Descripción (opcional)</label>
                    <input type="text" id="nuevaMetaDescripcion" name="descripcion" class="form-control" maxlength="150" placeholder="Detalle corto del objetivo">
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Monto Objetivo (COP)</label>
                        <input type="number" id="nuevaMetaMonto" name="monto_objetivo" class="form-control" step="0.01" min="1" placeholder="2000000" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Ahorro Inicial (COP)</label>
                        <input type="number" name="monto_actual" class="form-control" step="0.01" min="0" value="0">
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Fecha de Inicio</label>
                        <input type="date" name="fecha_inicio" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold small">Fecha Objetivo</label>
                        <input type="date" id="nuevaMetaFecha" name="fecha_objetivo" class="form-control" value="{{ date('Y-m-d', strtotime('+3 months')) }}" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-tecno-yellow fw-bold">Guardar Meta</button>
            </div>
        </form>
    </div>
</div>

<!-- MODALES: EDITAR META DE AHORRO -->
@foreach($metas as $meta)
    <div class="modal fade" id="modalEditarMeta{{ $meta->id_meta }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form action="{{ route('cliente.metas.update', $meta->id_meta) }}" method="POST" class="modal-content rounded-4 border-0 shadow">
                @csrf
                @method('PUT')
                <div class="modal-header bg-tecno-blue text-white">
                    <h5 class="modal-title fw-bold">Editar Meta de Ahorro</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Nombre de la meta</label>
                        <input type="text" name="nombre" class="form-control" maxlength="50" value="{{ $meta->nombre }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Descripción (opcional)</label>
                        <input type="text" name="descripcion" class="form-control" maxlength="150" value="{{ $meta->descripcion }}">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Monto Objetivo (COP)</label>
                            <input type="number" name="monto_objetivo" class="form-control" step="0.01" min="1" max="99999999.99" value="{{ (float) $meta->monto_objetivo }}" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Monto Ahorrado Actual (COP)</label>
                            <input type="number" name="monto_actual" class="form-control" step="0.01" min="0" max="99999999.99" value="{{ (float) $meta->monto_actual }}" required>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Fecha de Inicio</label>
                            <input type="date" name="fecha_inicio" class="form-control" value="{{ \Illuminate\Support\Str::substr($meta->fecha_inicio, 0, 10) }}" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Fecha Objetivo</label>
                            <input type="date" name="fecha_objetivo" class="form-control" value="{{ \Illuminate\Support\Str::substr($meta->fecha_objetivo, 0, 10) }}" required>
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

<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Prellenar modal de nueva meta desde una recomendación sugerida
        document.querySelectorAll('.btn-prefill-meta').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.getElementById('nuevaMetaNombre').value = this.dataset.nombre || '';
                document.getElementById('nuevaMetaDescripcion').value = this.dataset.descripcion || '';
                document.getElementById('nuevaMetaMonto').value = this.dataset.monto || '';
                document.getElementById('nuevaMetaFecha').value = this.dataset.fecha || '';

                const modalEl = document.getElementById('modalNuevaMeta');
                if (modalEl) {
                    bootstrap.Modal.getOrCreateInstance(modalEl).show();
                }
            });
        });

        // Rellenar input de abono con la cuota quincenal recomendada en un clic
        document.querySelectorAll('.btn-usar-cuota').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const input = document.getElementById(this.dataset.target);
                if (input) {
                    input.value = this.dataset.valor;
                    input.focus();
                }
            });
        });
    });
</script>
@endsection