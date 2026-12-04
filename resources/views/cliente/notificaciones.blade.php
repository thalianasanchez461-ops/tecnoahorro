@extends('layouts.app')

@section('content')
<div class="container-fluid">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @php
        $sinLeer = $notificaciones->where('leida', false)->count();
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h2 class="fw-bold text-tecno-blue mb-1">
                Centro de Notificaciones
                @if($sinLeer > 0)
                    <span class="badge bg-tecno-red rounded-pill fs-6 align-middle ms-1">{{ $sinLeer }} nueva(s)</span>
                @endif
            </h2>
            <p class="text-muted mb-0">Avisos automáticos sobre metas cumplidas, pagos registrados, vencimientos y presupuestos.</p>
        </div>

        <div class="d-flex gap-2">
            @if($sinLeer > 0)
                <form action="{{ route('cliente.notificaciones.leer-todas') }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-tecno-yellow fw-bold">
                        <i class="bi bi-check2-all me-1"></i> Marcar todas como leídas
                    </button>
                </form>
            @endif
            <a href="{{ route('cliente.bienestar') }}" class="btn btn-outline-primary fw-semibold">
                Ir a Análisis y Educación
            </a>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
        @forelse($notificaciones as $n)
            @php
                $badgeClass = match($n->tipo) {
                    'Meta Cumplida', 'Deuda Liquidada' => 'bg-success',
                    'Pago Registrado', 'Ahorro' => 'bg-tecno-blue',
                    'Presupuesto', 'Vencimiento' => 'bg-warning text-dark',
                    default => 'bg-secondary',
                };
                $icono = match($n->tipo) {
                    'Meta Cumplida' => 'bi-trophy-fill text-success',
                    'Deuda Liquidada' => 'bi-patch-check-fill text-success',
                    'Pago Registrado' => 'bi-cash-coin text-tecno-blue',
                    'Ahorro' => 'bi-piggy-bank-fill text-tecno-blue',
                    'Presupuesto' => 'bi-exclamation-triangle-fill text-warning',
                    'Vencimiento' => 'bi-calendar-event-fill text-warning',
                    default => 'bi-bell-fill text-primary',
                };
            @endphp

            <div class="p-3 rounded-3 mb-2 border d-flex justify-content-between align-items-center gap-3 {{ $n->leida ? 'bg-light text-muted' : 'bg-primary bg-opacity-10 border-primary' }}">
                <div class="d-flex align-items-start gap-3">
                    <i class="bi {{ $icono }} fs-4 mt-1"></i>
                    <div>
                        <span class="badge {{ $badgeClass }} mb-1">{{ $n->tipo }}</span>
                        <h6 class="fw-bold mb-1">{{ $n->titulo }}</h6>
                        <p class="small mb-1">{{ $n->mensaje }}</p>
                        <small class="text-muted">{{ $n->fecha_envio }}</small>
                    </div>
                </div>

                @if(!$n->leida)
                    <form action="{{ route('cliente.notificaciones.leer', $n->id_notificacion) }}" method="POST" class="text-nowrap">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-sm bg-tecno-blue text-white fw-semibold">
                            Marcar leída
                        </button>
                    </form>
                @endif
            </div>
        @empty
            <p class="text-muted text-center py-4 mb-0">
                No tienes notificaciones registradas. Cuando abones a una meta, pagues una deuda o registres gastos, verás tus avisos aquí.
            </p>
        @endforelse
    </div>
</div>
@endsection