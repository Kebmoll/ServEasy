@extends('layouts.app')

@section('contenido')

    @if (session('exito'))
        <x-alerta tipo="success">{{ session('exito') }}</x-alerta>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach</ul>
        </div>
    @endif

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="fw-bold">Inventario</h2>
        <a href="{{ route('inventario.create') }}" class="btn btn-sv-verde">
            <i class="bi bi-plus-lg"></i> Nuevo artículo
        </a>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card shadow-sm border-0"><div class="card-body">
                <div class="text-muted small">Total de artículos</div>
                <div class="fs-3 fw-bold">{{ $resumen['total'] }}</div>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0"><div class="card-body">
                <div class="text-muted small">Stock bajo</div>
                <div class="fs-3 fw-bold {{ $resumen['bajo'] > 0 ? 'text-danger' : '' }}">{{ $resumen['bajo'] }}</div>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0"><div class="card-body">
                <div class="text-muted small">Valor del inventario</div>
                <div class="fs-3 fw-bold">${{ number_format($resumen['valor'], 2) }}</div>
            </div></div>
        </div>
    </div>

    <form method="GET" class="row g-2 mb-3">
        <div class="col-auto">
            <input type="text" name="buscar" value="{{ request('buscar') }}" class="form-control" placeholder="Buscar artículo">
        </div>
        <div class="col-auto">
            <select name="tipo" class="form-select" onchange="this.form.submit()">
                <option value="">Todos los tipos</option>
                <option value="material" @selected(request('tipo') === 'material')>Material</option>
                <option value="herramienta" @selected(request('tipo') === 'herramienta')>Herramienta</option>
            </select>
        </div>
        <div class="col-auto">
            <select name="estado" class="form-select" onchange="this.form.submit()">
                <option value="">Todo el stock</option>
                <option value="bajo" @selected(request('estado') === 'bajo')>Stock bajo</option>
                <option value="ok" @selected(request('estado') === 'ok')>Stock suficiente</option>
            </select>
        </div>
    </form>

    <div class="card shadow-sm border-0">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Nombre</th>
                    <th>Categoría</th>
                    <th>Tipo de artículo</th>
                    <th>Stock actual</th>
                    <th>Stock mínimo</th>
                    <th>Costo unitario</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($materiales as $m)
                @php $bajo = $m->tipo === 'material' && $m->stock < $m->stock_minimo; @endphp
                    <tr>
                        <td>{{ $m->nombre }}</td>
                        <td>{{ $m->categoria }}</td>
                        <td>{{ ucfirst($m->tipo) }}</td>
                        {{--+ 0 quita los ceros sobrantes del decimal (20.00 se muestra 20)--}}
                        <td class="{{ $bajo ? 'text-danger fw-bold' : '' }}">
                            {{ $m->stock + 0 }} {{ $m->unidad }}
                            @if ($bajo) <span class="badge bg-danger">Bajo</span> @endif
                        </td>
                        <td>{{ $m->stock_minimo + 0 }}</td>
                        <td>${{ number_format($m->costo_unitario, 2) }}</td>
                        <td class="text-end">
                            {{--entrada de stock: solo materiales; la cantidad se suma al stock actual--}}
                            @if ($m->tipo === 'material')
                                <form action="{{ route('inventario.entrada', $m) }}" method="POST" class="d-inline-flex gap-1 me-2" data-titulo="Registrar entrada" data-validar data-confirmar="Se sumará la cantidad al stock de este artículo." data-boton="Registrar" data-tipo="normal">
                                    @csrf
                                    <input type="number" step="0.01" min="0.01" name="cantidad" class="form-control form-control-sm" style="width: 80px;" placeholder="+ cant." required>
                                    <button type="submit" class="btn btn-sm btn-outline-success" title="Registrar entrada"><i class="bi bi-box-arrow-in-down"></i></button>
                                </form>
                            @endif
                            <a href="{{ route('inventario.edit', $m) }}" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <form action="{{ route('inventario.destroy', $m) }}" method="POST" class="d-inline"
                                  data-titulo="Eliminar artículo" data-confirmar="Esta acción no se puede deshacer." data-boton="Eliminar">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">No hay artículos registrados todavía.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">
        {{ $materiales->appends(request()->query())->links('pagination::bootstrap-5') }}
    </div>

@endsection