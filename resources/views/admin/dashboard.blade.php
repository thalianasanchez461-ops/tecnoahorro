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
            <h2 class="fw-bold text-tecno-blue mb-1">Panel de Administración</h2>
            <p class="text-muted mb-0">Control de usuarios, publicación de contenido financiero y auditoría del sistema.</p>
        </div>
        <button type="button" class="btn btn-tecno-yellow fw-bold mt-2 mt-md-0" data-bs-toggle="modal" data-bs-target="#modalNuevoAdmin">
            + Crear Administrador
        </button>
    </div>

    <!-- MÉTRICAS GLOBALES -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 border-start border-4 border-primary">
                <small class="text-uppercase text-muted fw-bold">Clientes Registrados</small>
                <h3 class="fw-bold text-tecno-blue mb-0 mt-1">{{ $totalClientes }}</h3>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 border-start border-4 border-success">
                <small class="text-uppercase text-muted fw-bold">Clientes Activos</small>
                <h3 class="fw-bold text-success mb-0 mt-1">
                    {{ $clientesActivos }} <small class="fs-6 text-muted fw-normal">/ {{ $totalClientes }}</small>
                </h3>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 border-start border-4 border-warning">
                <small class="text-uppercase text-muted fw-bold">Administradores</small>
                <h3 class="fw-bold mb-0 mt-1">{{ $totalAdmins }}</h3>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 border-start border-4 border-info">
                <small class="text-uppercase text-muted fw-bold">Movimientos Registrados</small>
                <h3 class="fw-bold text-tecno-blue mb-0 mt-1">{{ $totalMovimientos }}</h3>
            </div>
        </div>
    </div>
    <!-- PESTAÑAS DE GESTIÓN -->
    <ul class="nav nav-pills mb-3 gap-2" id="adminTabs" role="tablist">
        <li class="nav-item">
            <button class="nav-link active fw-semibold" data-bs-toggle="pill" data-bs-target="#tab-usuarios" type="button">
                Usuarios ({{ $usuarios->count() }})
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link fw-semibold" data-bs-toggle="pill" data-bs-target="#tab-consejos" type="button">
                Consejos Financieros ({{ $consejos->count() }})
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link fw-semibold" data-bs-toggle="pill" data-bs-target="#tab-contenido" type="button">
                Contenido Educativo ({{ $contenidos->count() }})
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link fw-semibold" data-bs-toggle="pill" data-bs-target="#tab-auditoria" type="button">
                Auditoría ({{ $auditorias->count() }})
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link fw-semibold" id="btn-tab-estadisticas" data-bs-toggle="pill" data-bs-target="#tab-estadisticas" type="button">
                Estadísticas Globales
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link fw-semibold" data-bs-toggle="pill" data-bs-target="#tab-reportes" type="button">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i> Reportes
            </button>
        </li>
    </ul>

    <div class="tab-content">
        <!-- TAB 1: USUARIOS -->
        <div class="tab-pane fade show active" id="tab-usuarios">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">ID</th>
                                <th>Nombre</th>
                                <th>Correo</th>
                                <th>Rol</th>
                                <th>Estado</th>
                                <th class="text-center pe-4">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($usuarios as $u)
                                <tr>
                                    <td class="ps-4 text-muted">{{ $u->id_usuario }}</td>
                                    <td class="fw-semibold">{{ $u->nombre }} {{ $u->apellido }}</td>
                                    <td>{{ $u->correo }}</td>
                                    <td>
                                        <span class="badge {{ $u->id_rol === 1 ? 'bg-tecno-blue' : 'bg-light text-dark border' }}">
                                            {{ $u->rol->nombre ?? ($u->id_rol === 1 ? 'Administrador' : 'Cliente') }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge {{ $u->estado ? 'bg-success' : 'bg-danger' }}">
                                            {{ $u->estado ? 'Activo' : 'Inactivo' }}
                                        </span>
                                    </td>
                                    <td class="text-center pe-4">
                                        <div class="d-inline-flex align-items-center justify-content-center gap-1">
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-primary"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#modalDetalleUsuario{{ $u->id_usuario }}"
                                                    title="Consultar ficha de usuario">
                                                <i class="bi bi-eye me-1"></i> Ver
                                            </button>

                                            @if($u->id_usuario !== Auth::id())
                                                <form action="{{ route('admin.usuarios.toggle', $u->id_usuario) }}" method="POST" class="m-0">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="btn btn-sm {{ $u->estado ? 'btn-outline-danger' : 'btn-outline-success' }}">
                                                        {{ $u->estado ? 'Desactivar' : 'Activar' }}
                                                    </button>
                                                </form>
                                            @else
                                                <small class="text-muted ms-1">Tu sesión</small>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 2: CONSEJOS FINANCIEROS -->
        <div class="tab-pane fade" id="tab-consejos">
            <div class="row g-3">
                <div class="col-md-5">
                    <form action="{{ route('admin.consejos.store') }}" method="POST" class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                        @csrf
                        <h5 class="fw-bold text-tecno-blue mb-3">Publicar Nuevo Consejo</h5>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Título</label>
                            <input type="text" name="titulo" class="form-control" maxlength="100" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Categoría</label>
                            <select name="categoria" class="form-select" required>
                                <option value="Ahorro">Ahorro</option>
                                <option value="Presupuesto">Presupuesto</option>
                                <option value="Deudas">Deudas</option>
                                <option value="Gastos Hormiga">Gastos Hormiga</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Contenido del consejo</label>
                            <textarea name="contenido" rows="3" class="form-control" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-tecno-yellow fw-bold">Publicar Consejo</button>
                    </form>
                </div>
                <div class="col-md-7">
                    <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                        <h5 class="fw-bold text-tecno-blue mb-3">Consejos Publicados</h5>
                        @forelse($consejos as $c)
                            <div class="border-bottom pb-3 mb-3 d-flex justify-content-between align-items-start">
                                <div>
                                    <span class="badge bg-warning text-dark mb-1">{{ $c->categoria }}</span>
                                    <h6 class="fw-bold mb-1">{{ $c->titulo }}</h6>
                                    <p class="small text-muted mb-0">{{ $c->contenido }}</p>
                                </div>
                                <form action="{{ route('admin.consejos.destroy', $c->id_consejo) }}" method="POST" onsubmit="return confirm('¿Eliminar consejo?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger ms-2"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        @empty
                            <p class="text-muted small mb-0">No hay consejos publicados aún.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 3: CONTENIDO EDUCATIVO -->
        <div class="tab-pane fade" id="tab-contenido">
            <div class="row g-3">
                <div class="col-md-5">
                    <form action="{{ route('admin.contenidos.store') }}" method="POST" class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                        @csrf
                        <h5 class="fw-bold text-tecno-blue mb-3">Agregar Recurso Educativo</h5>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Título</label>
                            <input type="text" name="titulo" class="form-control" maxlength="100" required>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Tipo</label>
                                <select name="tipo" class="form-select" required>
                                    <option value="Artículo">Artículo</option>
                                    <option value="Guía">Guía</option>
                                    <option value="Video">Video</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Categoría</label>
                                <input type="text" name="categoria" class="form-control" maxlength="30" placeholder="Ej. Finanzas Básicas" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Descripción corta</label>
                            <input type="text" name="descripcion" class="form-control" maxlength="150" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">URL del recurso (opcional)</label>
                            <input type="url" name="url" class="form-control" placeholder="https://...">
                        </div>
                        <button type="submit" class="btn bg-tecno-blue text-white fw-bold">Guardar Recurso</button>
                    </form>
                </div>
                <div class="col-md-7">
                    <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                        <h5 class="fw-bold text-tecno-blue mb-3">Recursos Publicados</h5>
                        @forelse($contenidos as $item)
                            <div class="border-bottom pb-3 mb-3 d-flex justify-content-between align-items-start">
                                <div>
                                    <span class="badge bg-tecno-blue mb-1">{{ $item->tipo }} · {{ $item->categoria }}</span>
                                    <h6 class="fw-bold mb-1">{{ $item->titulo }}</h6>
                                    <p class="small text-muted mb-0">{{ $item->descripcion }}</p>
                                </div>
                                <form action="{{ route('admin.contenidos.destroy', $item->id_contenido) }}" method="POST" onsubmit="return confirm('¿Eliminar recurso?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger ms-2"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        @empty
                            <p class="text-muted small mb-0">No hay recursos educativos registrados.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 4: REGISTROS DE AUDITORÍA -->
        <div class="tab-pane fade" id="tab-auditoria">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Fecha</th>
                                <th>Administrador</th>
                                <th>Acción</th>
                                <th>Tabla</th>
                                <th>Descripción</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($auditorias as $aud)
                                <tr>
                                    <td class="ps-4 small text-muted">{{ $aud->fecha }}</td>
                                    <td class="fw-semibold">{{ $aud->administrador->correo ?? 'ID #' . $aud->id_administrador }}</td>
                                    <td><span class="badge bg-tecno-blue">{{ $aud->accion }}</span></td>
                                    <td class="small">{{ $aud->tabla_afectada }}</td>
                                    <td class="small">{{ $aud->descripcion }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">Aún no hay eventos registrados en la auditoría.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 5: ESTADÍSTICAS GLOBALES Y TENDENCIAS -->
        <div class="tab-pane fade" id="tab-estadisticas">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                    <div>
                        <h5 class="fw-bold text-tecno-blue mb-1">
                            <i class="bi bi-bar-chart-steps me-2"></i> Tendencias Globales de la Plataforma
                        </h5>
                        <p class="text-muted small mb-0">
                            Indicadores agregados y anonimizados para orientar la publicación de consejos y contenido educativo.
                        </p>
                    </div>
                    <span class="badge bg-tecno-blue px-3 py-2 rounded-pill">Habeas Data · Datos Agregados</span>
                </div>

                <!-- INSIGHT ESTRATÉGICO PARA EL ADMINISTRADOR -->
                <div class="alert alert-warning border-0 rounded-4 d-flex align-items-center gap-3 mb-4">
                    <i class="bi bi-lightbulb-fill fs-3 text-dark"></i>
                    <div class="small">
                        <strong>Pulso de la Comunidad:</strong> {{ $globales['insightAdmin'] }}
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-sm-6 col-xl-3">
                        <div class="bg-light rounded-4 p-3 h-100 border-start border-4 border-primary">
                            <small class="text-muted fw-bold text-uppercase d-block">Usuarios en Superávit</small>
                            <h3 class="fw-bold text-tecno-blue my-1">{{ $globales['pctClientesSuperavit'] }}%</h3>
                            <small class="text-muted">Ahorro medio: {{ $globales['tasaAhorroGlobal'] }}%</small>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="bg-light rounded-4 p-3 h-100 border-start border-4 border-danger">
                            <small class="text-muted fw-bold text-uppercase d-block">Incidencia Hormiga</small>
                            <h3 class="fw-bold text-danger my-1">{{ $globales['incidenciaHormigaGlobal'] }}%</h3>
                            <small class="text-muted">Sobre el total de gastos</small>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="bg-light rounded-4 p-3 h-100 border-start border-4 border-success">
                            <small class="text-muted fw-bold text-uppercase d-block">Presupuestos Cumplidos</small>
                            <h3 class="fw-bold text-success my-1">{{ $globales['cumplimientoPresupuestosGlobal'] }}%</h3>
                            <small class="text-muted">Dentro del límite activo</small>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="bg-light rounded-4 p-3 h-100 border-start border-4 border-warning">
                            <small class="text-muted fw-bold text-uppercase d-block">Metas Completadas</small>
                            <h3 class="fw-bold text-warning my-1">{{ $globales['exitoMetasGlobal'] }}%</h3>
                            <small class="text-muted">Tasa global de logro</small>
                        </div>
                    </div>
                </div>

                <div class="row g-4">
                    <div class="col-lg-7">
                        <div class="border rounded-4 p-3">
                            <h6 class="fw-bold text-tecno-blue mb-3">Evolución Mensual (% Ahorro vs. % Gasto Hormiga)</h6>
                            <div style="position: relative; height: 260px;">
                                <canvas id="chartTendenciaGlobalAdmin"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-5">
                        <div class="border rounded-4 p-3 h-100">
                            <h6 class="fw-bold text-tecno-blue mb-3">Rubros de Consumo Predominantes (%)</h6>
                            @forelse($globales['rankingCategorias'] as $cat)
                                <div class="mb-2">
                                    <div class="d-flex justify-content-between small mb-1">
                                        <span class="fw-semibold">{{ $cat->categoria }}</span>
                                        <span class="text-muted">{{ $cat->porcentaje }}%</span>
                                    </div>
                                    <div class="progress" style="height: 7px;">
                                        <div class="progress-bar bg-tecno-blue" style="width: {{ $cat->porcentaje }}%;"></div>
                                    </div>
                                </div>
                            @empty
                                <p class="text-muted small mb-0">Sin datos globales suficientes.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- TAB 6: REPORTES DEL SISTEMA -->
        <div class="tab-pane fade" id="tab-reportes">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                    <div>
                        <h5 class="fw-bold text-tecno-blue mb-1">
                            <i class="bi bi-file-earmark-bar-graph me-2"></i> Centro de Reportes del Sistema
                        </h5>
                        <p class="text-muted small mb-0">
                            Genera informes tabulares y exportables en Excel (CSV) o PDF respetando la confidencialidad de datos (Ley 1581 de 2012).
                        </p>
                    </div>
                    <a href="{{ route('admin.reportes.ejecutivo') }}" target="_blank" class="btn btn-tecno-yellow fw-bold">
                        <i class="bi bi-printer me-1"></i> Reporte Ejecutivo (PDF / Imprimir)
                    </a>
                </div>

                <!-- FORMULARIO DE EXPORTACIÓN CSV CON FILTRO DE FECHAS -->
                <form action="{{ route('admin.reportes.csv') }}" method="GET" class="row g-3 align-items-end bg-light p-3 rounded-4 mb-4">
                    <div class="col-md-4">
                        <label class="form-label small fw-bold text-tecno-blue">Tipo de Reporte Tabular</label>
                        <select name="tipo" class="form-select" required>
                            <option value="usuarios">Adopción y Actividad de Usuarios (Conteos)</option>
                            <option value="auditoria">Bitácora de Auditoría del Sistema</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Desde (opcional)</label>
                        <input type="date" name="desde" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Hasta (opcional)</label>
                        <input type="date" name="hasta" class="form-control">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn bg-tecno-blue text-white fw-bold w-100">
                            <i class="bi bi-download me-1"></i> Exportar CSV
                        </button>
                    </div>
                </form>

                <!-- VISTA PREVIA TABULAR CONSOLIDADA -->
                <h6 class="fw-bold text-tecno-blue mb-3">Vista Previa Tabular: Resumen Operativo Actual</h6>
                <div class="table-responsive">
                    <table class="table table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Módulo / Indicador</th>
                                <th>Métrica Consolidada</th>
                                <th>Detalle Operativo</th>
                                <th>Cumplimiento Habeas Data</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="fw-semibold">Cuentas de Clientes</td>
                                <td>{{ $totalClientes }} registrados</td>
                                <td>{{ $clientesActivos }} activos / {{ $totalClientes - $clientesActivos }} inactivos</td>
                                <td><span class="badge bg-success">Sin datos patrimoniales</span></td>
                            </tr>
                            <tr>
                                <td class="fw-semibold">Actividad Transaccional</td>
                                <td>{{ $totalMovimientos }} movimientos</td>
                                <td>Conteo acumulado de ingresos y gastos registrados</td>
                                <td><span class="badge bg-success">Montos en pesos ocultos</span></td>
                            </tr>
                            <tr>
                                <td class="fw-semibold">Salud Financiera Global</td>
                                <td>{{ $globales['pctClientesSuperavit'] }}% en superávit</td>
                                <td>Ahorro medio: {{ $globales['tasaAhorroGlobal'] }}% · Incidencia hormiga: {{ $globales['incidenciaHormigaGlobal'] }}%</td>
                                <td><span class="badge bg-success">Datos 100% agregados</span></td>
                            </tr>
                            <tr>
                                <td class="fw-semibold">Educación y Contenidos</td>
                                <td>{{ $consejos->count() + $contenidos->count() }} publicaciones</td>
                                <td>{{ $consejos->count() }} consejos financieros · {{ $contenidos->count() }} recursos educativos</td>
                                <td><span class="badge bg-primary">Acceso público interno</span></td>
                            </tr>
                            <tr>
                                <td class="fw-semibold">Trazabilidad Administrativa</td>
                                <td>{{ $auditorias->count() }} eventos auditados</td>
                                <td>Registro automático de cambios y exportaciones</td>
                                <td><span class="badge bg-primary">Control interno activo</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: CREAR NUEVO ADMINISTRADOR -->
<div class="modal fade" id="modalNuevoAdmin" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('admin.crear_admin') }}" method="POST" class="modal-content rounded-4 border-0 shadow">
            @csrf
            <div class="modal-header bg-tecno-blue text-white">
                <h5 class="modal-title fw-bold">Registrar Nuevo Administrador</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Nombre</label>
                        <input type="text" name="nombre" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Apellido</label>
                        <input type="text" name="apellido" class="form-control" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Correo Institucional</label>
                    <input type="email" name="correo" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Contraseña Temporal</label>
                    <input type="password" name="contrasena" class="form-control" minlength="6" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-tecno-yellow fw-bold">Crear Administrador</button>
            </div>
        </form>
    </div>
</div>

<!-- MODALES: INFORMACIÓN ÉTICA DE USUARIO (AUDITORÍA Y USO) -->
@foreach($usuarios as $u)
    @php
        $uso = $u->uso_plataforma ?? (object) [
            'movimientos' => 0,
            'ingresos' => 0,
            'gastos' => 0,
            'metas_completadas' => 0,
            'metas_total' => 0,
            'presupuestos' => 0,
            'deudas' => 0,
            'notificaciones_sin_leer' => 0,
        ];
    @endphp
    <div class="modal fade" id="modalDetalleUsuario{{ $u->id_usuario }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header bg-tecno-blue text-white">
                    <h5 class="modal-title fw-bold">
                        <i class="bi bi-person-badge me-2"></i> Ficha de Usuario #{{ $u->id_usuario }}
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-4">
                    <!-- 1. DATOS DE CUENTA Y AUDITORÍA -->
                    <h6 class="fw-bold text-tecno-blue mb-3">Información de Cuenta</h6>
                    <div class="row g-3 bg-light rounded-4 p-3 mb-4 small">
                        <div class="col-md-6">
                            <span class="text-muted d-block">Nombre Completo</span>
                            <strong class="fs-6 text-dark">{{ $u->nombre }} {{ $u->apellido }}</strong>
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted d-block">Correo Electrónico</span>
                            <strong class="fs-6 text-dark">{{ $u->correo }}</strong>
                        </div>
                        <div class="col-md-4">
                            <span class="text-muted d-block">Rol en el Sistema</span>
                            <span class="badge {{ $u->id_rol == 1 ? 'bg-tecno-blue' : 'bg-secondary' }} mt-1">
                                {{ $u->rol->nombre ?? ($u->id_rol == 1 ? 'Administrador' : 'Cliente') }}
                            </span>
                        </div>
                        <div class="col-md-4">
                            <span class="text-muted d-block">Estado de Cuenta</span>
                            <span class="badge {{ $u->estado ? 'bg-success' : 'bg-danger' }} mt-1">
                                {{ $u->estado ? 'Activo' : 'Inactivo' }}
                            </span>
                        </div>
                        <div class="col-md-4">
                            <span class="text-muted d-block">Fecha de Registro</span>
                            <strong>{{ $u->fecha_registro ?? 'No disponible' }}</strong>
                        </div>
                    </div>

                    <!-- 2. MÉTRICAS DE USO EN LA PLATAFORMA (SIN CIFRAS PRIVADAS) -->
                    <h6 class="fw-bold text-tecno-blue mb-3">Actividad en la Plataforma (Conteos de Uso)</h6>
                    <div class="row g-2 mb-3 text-center">
                        <div class="col-6 col-md-3">
                            <div class="border rounded-4 p-3 h-100">
                                <h4 class="fw-bold text-tecno-blue mb-0">{{ $uso->movimientos }}</h4>
                                <small class="text-muted d-block">Movimientos</small>
                                <small class="text-muted" style="font-size: 0.72rem;">
                                    ({{ $uso->ingresos }} ing / {{ $uso->gastos }} gas)
                                </small>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="border rounded-4 p-3 h-100">
                                <h4 class="fw-bold text-success mb-0">
                                    {{ $uso->metas_completadas }}/{{ $uso->metas_total }}
                                </h4>
                                <small class="text-muted d-block">Metas Cumplidas</small>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="border rounded-4 p-3 h-100">
                                <h4 class="fw-bold text-warning mb-0">{{ $uso->presupuestos }}</h4>
                                <small class="text-muted d-block">Presupuestos</small>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="border rounded-4 p-3 h-100">
                                <h4 class="fw-bold text-danger mb-0">{{ $uso->deudas }}</h4>
                                <small class="text-muted d-block">Deudas Registradas</small>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center bg-light rounded-3 px-3 py-2 small mb-3">
                        <span class="text-muted">
                            <i class="bi bi-bell me-1"></i> Notificaciones pendientes por leer:
                        </span>
                        <span class="badge bg-tecno-blue rounded-pill">
                            {{ $uso->notificaciones_sin_leer }}
                        </span>
                    </div>

                    <!-- 3. AVISO DE CONFIDENCIALIDAD (LEY 1581 DE 2012) -->
                    <div class="alert alert-secondary border-0 rounded-3 small mb-0 d-flex align-items-start gap-2">
                        <i class="bi bi-shield-lock-fill text-tecno-blue fs-5"></i>
                        <div>
                            <strong>Protección de Datos Personales (Habeas Data - Ley 1581 de 2012):</strong>
                            Por confidencialidad patrimonial, los saldos, ingresos, montos de deudas, descripciones de movimientos y credenciales individuales están protegidos y ocultos para el rol administrador.
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light border fw-semibold" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
@endforeach

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const ctxAdminGlobal = document.getElementById('chartTendenciaGlobalAdmin');
        let chartAdminInstance = null;

        if (ctxAdminGlobal) {
            chartAdminInstance = new Chart(ctxAdminGlobal, {
                type: 'bar',
                data: {
                    labels: @json($globales['labelsTendenciaGlobal']),
                    datasets: [
                        {
                            label: '% Ahorro Promedio',
                            data: @json($globales['serieAhorroGlobalPct']),
                            backgroundColor: '#003893',
                            borderRadius: 6
                        },
                        {
                            label: '% Gastos Hormiga',
                            data: @json($globales['serieHormigaGlobalPct']),
                            backgroundColor: '#CE1126',
                            borderRadius: 6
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
                    }
                }
            });

            const tabBtn = document.getElementById('btn-tab-estadisticas');
            if (tabBtn) {
                tabBtn.addEventListener('shown.bs.tab', function () {
                    chartAdminInstance.resize();
                });
            }
        }
    });
</script>
@endsection