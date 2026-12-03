@extends('layouts.app')

@section('contenido')

    @if (session('exito'))
        <x-alerta tipo="success">{{ session('exito') }}</x-alerta>
    @endif

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="fw-bold">Técnicos</h2>

        {{--@can revisa el mismo Gate: si el usuario actual no pasa la prueba, Blade ni siquiera pone el boton--}}
        @can('gestionar-tecnicos')
            <a href="{{ route('tecnicos.create') }}" class="btn btn-sv-verde">
                <i class="bi bi-plus-lg"></i> Nuevo técnico
            </a>
        @endcan
    </div>

    {{--filtro simple por especialidad. GET para que quede en la URL y se pueda recargar sin perder el filtro--}}
    <form method="GET" class="row g-2 mb-3">
        <div class="col-auto">
            <input type="text" name="buscar" value="{{ request('buscar') }}" class="form-control" placeholder="Buscar técnico">
        </div>
        <div class="col-auto">
            <select name="especialidad" class="form-select" onchange="this.form.submit()">
                <option value="">Todas las especialidades</option>
                <option value="electricista" @selected(request('especialidad') == 'electricista')>Electricista</option>
                <option value="plomero" @selected(request('especialidad') == 'plomero')>Plomero</option>
                <option value="mecanico" @selected(request('especialidad') == 'mecanico')>Mecánico</option>
            </select>
        </div>
    </form>

    <div class="card shadow-sm border-0">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th><a href="{{ request()->fullUrlWithQuery(['orden' => 'nombre', 'dir' => request('dir') === 'asc' ? 'desc' : 'asc']) }}" class="text-decoration-none text-dark">Nombre <i class="bi bi-arrow-down-up"></i></a></th>
                    <th><a href="{{ request()->fullUrlWithQuery(['orden' => 'especialidad', 'dir' => request('dir') === 'asc' ? 'desc' : 'asc']) }}" class="text-decoration-none text-dark">Especialidad <i class="bi bi-arrow-down-up"></i></a></th>
                    <th>Teléfono</th>
                    <th>Correo</th>
                    <th>Puede agendar citas</th>
                    <th>Cuenta</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                {{--@forelse en vez de @foreach: mostrar un mensaje distinto cuando la lista viene vacía--}}
                @forelse ($tecnicos as $tecnico)
                    <tr>
                        <td>{{ $tecnico->usuario->nombre }}</td>
                        <td class="text-capitalize">{{ $tecnico->especialidad }}</td>
                        <td>{{ $tecnico->telefono ?? '—' }}</td>
                        <td>{{ $tecnico->correo ?? '—' }}</td>
                        <td>
                            @if ($tecnico->puede_agendar)
                                <span class="badge bg-success">Sí</span>
                            @else
                                <span class="badge bg-secondary">No</span>
                            @endif
                        </td>
                        <td>
                            @if ($tecnico->usuario->activo)
                                <span class="badge bg-success">Activo</span>
                            @else
                                <span class="badge bg-secondary">Inactivo</span>
                            @endif
                        </td>
                        <td class="text-end">
                            @can('gestionar-tecnicos')
                                <a href="{{ route('tecnicos.edit', $tecnico) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                {{--el mismo botón alterna: desactiva si está activo, reactiva si no--}}
                                <form action="{{ route('tecnicos.destroy', $tecnico) }}" method="POST" class="d-inline"
                                    data-titulo="Cambiar estado" data-confirmar="El técnico se activará o se desactivará. Su historial se conserva." data-boton="Sí, cambiar" data-tipo="normal">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm {{ $tecnico->usuario->activo ? 'btn-outline-danger' : 'btn-outline-success' }}">
                                        <i class="bi {{ $tecnico->usuario->activo ? 'bi-person-x' : 'bi-person-check' }}"></i>
                                    </button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">No hay técnicos registrados todavía.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{--links() trae los botones de paginación de Bootstrap armados--}}
    <div class="mt-3">
        {{ $tecnicos->appends(request()->query())->links('pagination::bootstrap-5') }}
    </div>

@endsection