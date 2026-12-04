<!DOCTYPE html>
<html lang="es">
<head>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TecnoAhorro - Gestión Financiera</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --tecno-blue: #003893;
            --tecno-yellow: #FCD116;
            --tecno-red: #CE1126;
        }
        body {
            background-color: #F4F6F9;
            min-height: 100vh;
        }
        .sidebar {
            width: 250px;
            min-height: 100vh;
            background-color: var(--tecno-blue);
            color: #fff;
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
            flex-shrink: 0;
        }
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.85);
            border-radius: 0.5rem;
            padding: 0.65rem 1rem;
            margin-bottom: 0.35rem;
            font-weight: 500;
        }
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background-color: rgba(255, 255, 255, 0.16);
            color: #fff;
        }
        main {
            min-width: 0;
        }
        .bg-tecno-blue { background-color: var(--tecno-blue) !important; }
        .text-tecno-blue { color: var(--tecno-blue) !important; }
        .bg-tecno-yellow { background-color: var(--tecno-yellow) !important; }
        .btn-tecno-yellow { background-color: var(--tecno-yellow); color: #111; border: none; }
        .btn-tecno-yellow:hover { filter: brightness(0.95); color: #111; }
        .bg-tecno-red { background-color: var(--tecno-red) !important; }
        .btn-tecno-red { background-color: var(--tecno-red); color: #fff; border: none; }
        .btn-tecno-red:hover { background-color: #a80d1e; color: #fff; }
    </style>
</head>
<body>
<div class="d-flex">
    <!-- BARRA LATERAL INSTITUCIONAL FIJA -->
    <aside class="sidebar d-flex flex-column justify-content-between p-3 shadow">
        <div>
            <div class="d-flex align-items-center gap-2 px-2 py-3 mb-3 border-bottom border-white border-opacity-25">
                <img src="{{ asset('images/logo.png') }}"
                     alt="Logo TecnoAhorro"
                     class="rounded-3 bg-white p-1 shadow-sm"
                     style="width: 38px; height: 38px; object-fit: contain;">
                <span class="fs-4 fw-bold text-white">TecnoAhorro</span>
            </div>

            @auth
                <div class="px-2 mb-3">
                    <small class="text-white-50 d-block">Bienvenido,</small>
                    <span class="fw-semibold text-white">{{ Auth::user()->nombre }} {{ Auth::user()->apellido }}</span>
                </div>

                <nav class="nav flex-column">
                    @if(Auth::user()->esAdmin())
                        <a href="{{ route('admin.dashboard') }}"
                           class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                            <i class="bi bi-shield-lock me-2"></i> Panel Administrador
                        </a>
                    @else
                        <a href="{{ route('cliente.dashboard') }}"
                           class="nav-link {{ request()->routeIs('cliente.dashboard') ? 'active' : '' }}">
                            <i class="bi bi-speedometer2 me-2"></i> Dashboard
                        </a>
                        <a href="{{ route('cliente.transacciones') }}"
                           class="nav-link {{ request()->routeIs('cliente.transacciones') ? 'active' : '' }}">
                            <i class="bi bi-arrow-left-right me-2"></i> Transacciones
                        </a>
                        <a href="{{ route('cliente.metas') }}"
                           class="nav-link {{ request()->routeIs('cliente.metas') ? 'active' : '' }}">
                            <i class="bi bi-piggy-bank me-2"></i> Metas de Ahorro
                        </a>
                        <a href="{{ route('cliente.presupuestos') }}"
                           class="nav-link {{ request()->routeIs('cliente.presupuestos') ? 'active' : '' }}">
                            <i class="bi bi-wallet2 me-2"></i> Presupuestos
                        </a>
                        <a href="{{ route('cliente.deudas') }}"
                           class="nav-link {{ request()->routeIs('cliente.deudas') ? 'active' : '' }}">
                            <i class="bi bi-credit-card-2-back me-2"></i> Deudas
                        </a>
                        <a href="{{ route('cliente.bienestar') }}"
                           class="nav-link {{ request()->routeIs('cliente.bienestar') ? 'active' : '' }}">
                            <i class="bi bi-lightbulb me-2"></i> Análisis y Educación
                        </a>

                        @php
                            $sinLeer = \App\Models\Notificacion::where('id_usuario', Auth::id())->where('leida', false)->count();
                        @endphp
                        <a href="{{ route('cliente.notificaciones') }}"
                           class="nav-link d-flex justify-content-between align-items-center {{ request()->routeIs('cliente.notificaciones') ? 'active' : '' }}">
                            <span><i class="bi bi-bell me-2"></i> Notificaciones</span>
                            @if($sinLeer > 0)
                                <span class="badge bg-tecno-yellow text-dark rounded-pill">{{ $sinLeer }}</span>
                            @endif
                        </a>
                    @endif

                    <hr class="border-light opacity-25 my-2">
                    <a href="{{ route('perfil.edit') }}"
                       class="nav-link {{ request()->routeIs('perfil.edit') ? 'active' : '' }}">
                        <i class="bi bi-person-gear me-2"></i> Mi Perfil
                    </a>
                </nav>
            @endauth
        </div>

        <!-- BOTÓN CERRAR SESIÓN SIEMPRE ANCLADO ABAJO -->
        <div class="pt-3 border-top border-white border-opacity-25">
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-outline-light w-100 fw-semibold d-flex align-items-center justify-content-center gap-2">
                    <i class="bi bi-box-arrow-left"></i> Cerrar Sesión
                </button>
            </form>
        </div>
    </aside>

    <!-- CONTENIDO PRINCIPAL -->
    <main class="flex-grow-1 p-4">
        @yield('content')
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- MODAL GLOBAL DE CONFIRMACIÓN -->
<div class="modal fade" id="modalConfirmarEliminacion" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-body text-center p-4">
                <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle bg-danger bg-opacity-10" style="width: 60px; height: 60px;">
                    <i class="bi bi-exclamation-triangle-fill text-danger fs-3"></i>
                </div>
                <h5 class="fw-bold text-tecno-blue mb-2">Confirmar eliminación</h5>
                <p id="confirmModalMensaje" class="text-dark mb-1">¿Estás seguro de eliminar este registro?</p>
                <small class="text-muted d-block mb-4">Esta acción no se puede deshacer.</small>
                <div class="d-flex justify-content-center gap-2">
                    <button type="button" class="btn btn-light border px-4 fw-semibold" data-bs-dismiss="modal">
                        Cancelar
                    </button>
                    <button type="button" id="btnConfirmarEliminacion" class="btn btn-danger px-4 fw-bold">
                        Sí, eliminar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modalEl = document.getElementById('modalConfirmarEliminacion');
        if (!modalEl) return;

        const modal = new bootstrap.Modal(modalEl);
        const mensajeEl = document.getElementById('confirmModalMensaje');
        const btnConfirmar = document.getElementById('btnConfirmarEliminacion');
        let formularioPendiente = null;

        document.addEventListener('submit', function (e) {
            const form = e.target;
            const mensaje = form.getAttribute('data-confirm');
            if (mensaje) {
                e.preventDefault();
                formularioPendiente = form;
                mensajeEl.textContent = mensaje;
                modal.show();
            }
        });

        btnConfirmar.addEventListener('click', function () {
            if (formularioPendiente) {
                const form = formularioPendiente;
                formularioPendiente = null;
                form.submit();
            }
        });
    });
</script>
</body>
</html>