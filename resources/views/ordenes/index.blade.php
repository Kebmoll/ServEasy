@extends('layouts.app')

@section('contenido')

    @php
        $colores = ['cotizacion' => 'secondary', 'confirmada' => 'info', 'en_proceso' => 'primary', 'completada' => 'success', 'cancelada' => 'danger'];
    @endphp

    <h2 class="fw-bold mb-3">Órdenes de servicio</h2>

    <div class="card shadow-sm border-0">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Cliente</th>
                    <th>Técnico</th>
                    <th>Fecha del servicio</th>
                    <th>Estado de la orden</th>
                    <th>Total de la orden</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($ordenes as $orden)
                    <tr>
                        <td>{{ $orden->id }}</td>
                        <td>{{ $orden->cita->cliente->nombre }}</td>
                        <td>{{ $orden->cita->tecnico->usuario->nombre }}</td>
                        <td>{{ $orden->cita->inicio->format('d/m/Y H:i') }}</td>
                        <td><span class="badge bg-{{ $colores[$orden->estado_orden] }}">{{ \App\Models\OrdenServicio::ESTADOS[$orden->estado_orden] }}</span></td>
                        <td>${{ number_format($orden->total, 2) }}</td>
                        <td class="text-end">
                            <a href="{{ route('ordenes.show', $orden) }}" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-eye"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Aún no hay órdenes. Se crean desde una cita del calendario.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">
        {{ $ordenes->links('pagination::bootstrap-5') }}
    </div>

@endsection