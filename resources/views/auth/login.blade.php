<!DOCTYPE html>
<html lang="es">
<head>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso - TecnoAhorro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --tecno-blue: #003893;
            --tecno-yellow: #FCD116;
            --tecno-red: #CE1126;
        }
        body { background-color: #F4F6F9; min-height: 100vh; display: flex; align-items: center; }
        .bg-tecno-blue { background-color: var(--tecno-blue) !important; }
        .text-tecno-blue { color: var(--tecno-blue) !important; }
        .btn-tecno-blue { background-color: var(--tecno-blue); color: #fff; border: none; }
        .btn-tecno-blue:hover { background-color: #00296b; color: #fff; }
        .btn-tecno-yellow { background-color: var(--tecno-yellow); color: #111; border: none; }
        .btn-tecno-yellow:hover { filter: brightness(0.95); }
        .top-flag-bar { height: 6px; background: linear-gradient(90deg, #FCD116 50%, #003893 50%, #003893 75%, #CE1126 75%); }
    </style>
</head>
<body>
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="top-flag-bar"></div>
                <div class="card-body p-4 p-md-5 bg-white">
                    <div class="text-center mb-4">
                        <img src="{{ asset('images/logo.png') }}"
                             alt="Logo TecnoAhorro"
                             class="mb-2"
                             style="max-height: 75px; width: auto; object-fit: contain;">
                        <h2 class="fw-bold text-tecno-blue mb-1">TecnoAhorro</h2>
                        <p class="text-muted small mb-0">Simulador inteligente de finanzas personales</p>
                    </div>

                    @if ($errors->any())
                        <div class="alert alert-danger py-2 small">
                            <ul class="mb-0 ps-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <ul class="nav nav-pills nav-justified mb-4" id="authTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active fw-semibold" id="login-tab" data-bs-toggle="pill" data-bs-target="#login-pane" type="button">Iniciar Sesión</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-semibold" id="register-tab" data-bs-toggle="pill" data-bs-target="#register-pane" type="button">Crear Cuenta</button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <!-- Formulario Login -->
                        <div class="tab-pane fade show active" id="login-pane">
                            <form action="{{ route('login') }}" method="POST">
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label fw-semibold small">Correo electrónico</label>
                                    <input type="email" name="correo" value="{{ old('correo') }}" class="form-control" placeholder="ejemplo@correo.com" required>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label fw-semibold small">Contraseña</label>
                                    <input type="password" name="contrasena" class="form-control" placeholder="••••••••" required>
                                </div>
                                <button type="submit" class="btn btn-tecno-blue w-100 py-2 fw-bold">Ingresar</button>
                            </form>
                        </div>

                        <!-- Formulario Registro Cliente -->
                        <div class="tab-pane fade" id="register-pane">
                            <form action="{{ route('register') }}" method="POST">
                                @csrf
                                <div class="row g-2 mb-3">
                                    <div class="col-6">
                                        <label class="form-label fw-semibold small">Nombre</label>
                                        <input type="text" name="nombre" value="{{ old('nombre') }}" class="form-control" maxlength="50" required>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label fw-semibold small">Apellido</label>
                                        <input type="text" name="apellido" value="{{ old('apellido') }}" class="form-control" maxlength="50" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold small">Correo electrónico</label>
                                    <input type="email" name="correo" value="{{ old('correo') }}" class="form-control" maxlength="100" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold small">Teléfono (opcional)</label>
                                    <input type="text" name="telefono" value="{{ old('telefono') }}" class="form-control" maxlength="15">
                                </div>
                                <div class="mb-4">
                                    <label class="form-label fw-semibold small">Contraseña</label>
                                    <input type="password" name="contrasena" class="form-control" minlength="6" required>
                                </div>
                                <button type="submit" class="btn btn-tecno-yellow w-100 py-2 fw-bold">Registrarme como Cliente</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>