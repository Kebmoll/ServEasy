@extends('layouts.app')

@section('contenido')

    @if (session('exito'))
        <x-alerta tipo="success">{{ session('exito') }}</x-alerta>
    @endif

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="fw-bold">Clientes</h2>
        <a href="{{ route('clientes.create') }}" class="btn btn-sv-verde">
            <i class="bi bi-plus-lg"></i> Nuevo cliente
        </a>
    </div>

    <form method="GET" class="row g-2 mb-3">
        <div class="col-auto">
            <input type="text" name="buscar" value="{{ request('buscar') }}" class="form-control" placeholder="Nombre o teléfono">
        </div>
    </form>

    <div class="card shadow-sm border-0">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Nombre</th>
                    <th>Teléfono</th>
                    <th>Dirección del cliente</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($clientes as $cliente)
                    <tr>
                        <td>{{ $cliente->nombre }}</td>
                        <td>{{ $cliente->telefono }}</td>
                        <td>{{ $cliente->direccion ?? '—' }}</td>
                        <td class="text-end">
                            <a href="{{ route('clientes.edit', $cliente) }}" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-pencil"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center text-muted py-4">No hay clientes registrados todavía.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">
        {{ $clientes->appends(request()->query())->links('pagination::bootstrap-5') }}
    </div>

@endsection