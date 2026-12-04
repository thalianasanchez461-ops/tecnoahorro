<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte Ejecutivo - TecnoAhorro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #fff; color: #1f2937; font-size: 0.92rem; }
        .text-tecno-blue { color: #003893; }
        .bg-tecno-blue { background-color: #003893; color: #fff; }
        @media print {
            .no-print { display: none !important; }
            body { margin: 0; }
        }
    </style>
</head>
<body class="p-4">
<div class="container">
    <!-- BARRA DE ACCIÓN SOLO EN PANTALLA -->
    <div class="d-flex justify-content-between align-items-center bg-light p-3 rounded-3 mb-4 no-print border">
        <span class="small text-muted">Usa el botón para imprimir o seleccionar <strong>«Guardar como PDF»</strong>.</span>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn bg-tecno-blue fw-bold">Imprimir / Guardar PDF</button>
            <button onclick="window.close()" class="btn btn-outline-secondary">Cerrar</button>
        </div>
    </div>

    <!-- ENCABEZADO INSTITUCIONAL -->
    <div class="d-flex justify-content-between align-items-center border-bottom border-3 pb-3 mb-4" style="border-color: #003893 !important;">
        <div class="d-flex align-items-center gap-3">
            <img src="{{ asset('images/logo.png') }}" alt="TecnoAhorro" style="height: 55px; width: auto;">
            <div>
                <h3 class="fw-bold text-tecno-blue mb-0">TecnoAhorro</h3>
                <small class="text-muted">Informe Ejecutivo de Gestión y Tendencias de la Plataforma</small>
            </div>
        </div>
        <div class="text-end small">
            <div><strong>Fecha de emisión:</strong> {{ date('Y-m-d H:i') }}</div>
            <div><strong>Generado por:</strong> {{ Auth::user()->nombre }} {{ Auth::user()->apellido }}</div>
            <span class="badge bg-tecno-blue mt-1">Ley 1581 de 2012 · Habeas Data</span>
        </div>
    </div>

    <!-- 1. INDICADORES OPERATIVOS -->
    <h6 class="fw-bold text-tecno-blue text-uppercase mb-2">1. Resumen Operativo y Adopción</h6>
    <table class="table table-bordered table-sm mb-4 text-center">
        <thead class="table-light">
            <tr>
                <th>Clientes Registrados</th>
                <th>Clientes Activos</th>
                <th>Administradores</th>
                <th>Movimientos Registrados</th>
                <th>Contenidos Publicados</th>
            </tr>
        </thead>
        <tbody>
            <tr class="fw-bold fs-6">
                <td>{{ $totalClientes }}</td>
                <td>{{ $clientesActivos }}</td>
                <td>{{ $totalAdmins }}</td>
                <td>{{ $totalMovimientos }}</td>
                <td>{{ $totalConsejos + $totalContenidos }}</td>
            </tr>
        </tbody>
    </table>

    <!-- 2. INDICADORES GLOBALES AGREGADOS -->
    <h6 class="fw-bold text-tecno-blue text-uppercase mb-2">2. Indicadores Porcentuales de la Comunidad</h6>
    <div class="alert alert-light border small mb-3">
        <strong>Diagnóstico global:</strong> {{ $globales['insightAdmin'] }}
    </div>
    <table class="table table-bordered table-sm mb-4">
        <thead class="table-light">
            <tr>
                <th>Indicador Agregado</th>
                <th class="text-end">Valor (%)</th>
                <th>Interpretación</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Usuarios en Superávit</td>
                <td class="text-end fw-bold">{{ $globales['pctClientesSuperavit'] }}%</td>
                <td>Porcentaje de clientes con balance positivo</td>
            </tr>
            <tr>
                <td>Tasa de Ahorro Promedio</td>
                <td class="text-end fw-bold">{{ $globales['tasaAhorroGlobal'] }}%</td>
                <td>Proporción media de ingresos no consumidos</td>
            </tr>
            <tr>
                <td>Incidencia de Gastos Hormiga</td>
                <td class="text-end fw-bold">{{ $globales['incidenciaHormigaGlobal'] }}%</td>
                <td>Peso de compras pequeñas sobre el gasto total</td>
            </tr>
            <tr>
                <td>Cumplimiento de Presupuestos</td>
                <td class="text-end fw-bold">{{ $globales['cumplimientoPresupuestosGlobal'] }}%</td>
                <td>Presupuestos activos dentro del tope definido</td>
            </tr>
            <tr>
                <td>Metas de Ahorro Completadas</td>
                <td class="text-end fw-bold">{{ $globales['exitoMetasGlobal'] }}%</td>
                <td>Tasa global de cumplimiento de objetivos</td>
            </tr>
        </tbody>
    </table>

    <!-- 3. ÚLTIMOS EVENTOS DE AUDITORÍA -->
    <h6 class="fw-bold text-tecno-blue text-uppercase mb-2">3. Últimos Registros de Auditoría del Sistema</h6>
    <table class="table table-bordered table-sm small mb-4">
        <thead class="table-light">
            <tr>
                <th>Fecha</th>
                <th>Administrador</th>
                <th>Acción</th>
                <th>Descripción</th>
            </tr>
        </thead>
        <tbody>
            @forelse($ultimasAuditorias as $aud)
                <tr>
                    <td>{{ $aud->fecha }}</td>
                    <td>{{ $aud->administrador->correo ?? 'ID #' . $aud->id_administrador }}</td>
                    <td>{{ $aud->accion }}</td>
                    <td>{{ $aud->descripcion }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-center text-muted">Sin eventos registrados.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="border-top pt-2 small text-muted">
        <strong>Nota de Confidencialidad:</strong> En cumplimiento de la Ley 1581 de 2012, este documento consolida únicamente métricas de uso, trazabilidad administrativa y porcentajes estadísticos agregados, omitiendo saldos y datos patrimoniales individuales.
    </div>
</div>
</body>
</html>