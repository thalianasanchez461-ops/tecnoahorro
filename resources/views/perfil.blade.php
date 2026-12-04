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

    <div class="mb-4">
        <h2 class="fw-bold text-tecno-blue mb-1">Mi Perfil</h2>
        <p class="text-muted mb-0">Actualiza tus datos personales o cambia tu contraseña de acceso.</p>
    </div>

    <div class="row g-4">
        <!-- DATOS PERSONALES -->
        <div class="col-lg-6">
            <form action="{{ route('perfil.update') }}" method="POST" class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
                @csrf
                @method('PUT')

                <h5 class="fw-bold text-tecno-blue mb-3">
                    <i class="bi bi-person-vcard me-2"></i> Información Personal
                </h5>

                <div class="mb-3">
                    <label class="form-label fw-semibold small">Nombre</label>
                    <input type="text" name="nombre" class="form-control" maxlength="50" value="{{ old('nombre', $usuario->nombre) }}" required>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold small">Apellido</label>
                    <input type="text" name="apellido" class="form-control" maxlength="50" value="{{ old('apellido', $usuario->apellido) }}" required>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold small">Correo Electrónico</label>
                    <input type="email" name="correo" class="form-control" maxlength="100" value="{{ old('correo', $usuario->correo) }}" required>
                </div>

                <div class="mb-4">
                    <small class="text-muted">
                        Rol asignado: <strong>{{ $usuario->esAdmin() ? 'Administrador' : 'Cliente' }}</strong> ·
                        Miembro desde: <strong>{{ $usuario->fecha_registro }}</strong>
                    </small>
                </div>

                <div class="mt-auto">
                    <button type="submit" class="btn btn-tecno-yellow fw-bold">
                        Guardar Cambios
                    </button>
                </div>
            </form>
        </div>

        <!-- CAMBIAR CONTRASEÑA -->
        <div class="col-lg-6">
            <form action="{{ route('perfil.password') }}" method="POST" class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
                @csrf
                @method('PUT')

                <h5 class="fw-bold text-tecno-blue mb-3">
                    <i class="bi bi-shield-lock me-2"></i> Seguridad y Contraseña
                </h5>

                <div class="mb-3">
                    <label class="form-label fw-semibold small">Contraseña Actual</label>
                    <input type="password" name="contrasena_actual" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold small">Nueva Contraseña</label>
                    <input type="password" name="nueva_contrasena" class="form-control" minlength="6" placeholder="Mínimo 6 caracteres" required>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold small">Confirmar Nueva Contraseña</label>
                    <input type="password" name="nueva_contrasena_confirmation" class="form-control" minlength="6" required>
                </div>

                <div class="mt-auto">
                    <button type="submit" class="btn bg-tecno-blue text-white fw-bold">
                        Actualizar Contraseña
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection