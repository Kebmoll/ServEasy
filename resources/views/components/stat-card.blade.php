{{--tarjetas de resumen del dashboard (citas de hoy, ingresos, cobrar), reutilizables con cambiar las props.--}}
@props(['titulo', 'valor', 'color' => 'azul', 'detalle' => null])

<div class="card shadow-sm border-0">
    <div class="card-body">
        <p class="text-muted mb-1">{{ $titulo }}</p>
        {{--$color decide la clase de color del texto grande, sin tener que escribir una tarjeta distinta por cada color--}}
        <h2 class="fw-bold text-{{ $color === 'verde' ? 'success' : ($color === 'rojo' ? 'danger' : 'primary') }}">
            {{ $valor }}
        </h2>
        @if ($detalle)
            <small class="text-muted">{{ $detalle }}</small>
        @endif
    </div>
</div>