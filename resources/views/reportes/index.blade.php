@extends('layouts.app')

@section('contenido')

    @php
        $nombresServicio = ['electrico' => 'Eléctrico', 'plomeria' => 'Plomería', 'mecanico' => 'Mecánico'];
    @endphp

    <h2 class="fw-bold mb-3">Reportes</h2>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach</ul>
        </div>
    @endif

    <form method="GET" class="row g-2 align-items-end mb-4">
        <div class="col-auto">
            <label class="form-label small mb-0">Desde</label>
            <input type="date" name="desde" value="{{ $desde->toDateString() }}" class="form-control">
        </div>
        <div class="col-auto">
            <label class="form-label small mb-0">Hasta</label>
            <input type="date" name="hasta" value="{{ $hasta->toDateString() }}" class="form-control">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-sv-verde">Filtrar</button>
            {{--conserva el filtro de la URL actual y agrega formato=pdf--}}
            <a href="{{ request()->fullUrlWithQuery(['formato' => 'pdf']) }}" class="btn btn-outline-danger">
                <i class="bi bi-file-earmark-pdf"></i> PDF
            </a>
            <a href="{{ request()->fullUrlWithQuery(['formato' => 'excel']) }}" class="btn btn-outline-success">
                <i class="bi bi-file-earmark-excel"></i> Excel
            </a>
        </div>
    </form>

    <div class="row g-3">

        {{--1) ingresos del periodo--}}
        <div class="col-md-4">
            <div class="card shadow-sm border-0 h-100"><div class="card-body">
                <h5 class="fw-bold mb-0">Ingresos del periodo</h5>
                <small class="text-muted d-block mb-2">Pagos recibidos entre las fechas elegidas (por fecha de pago)</small>
                <div class="fs-2 fw-bold text-success mb-2">${{ number_format($ingresosTotal, 2) }}</div>
                @forelse ($porMetodo as $metodo => $total)
                    <div class="d-flex justify-content-between small">
                        <span>{{ \App\Models\Pago::METODOS[$metodo] }}</span>
                        <span>${{ number_format($total, 2) }}</span>
                    </div>
                @empty
                    <p class="text-muted small mb-0">Sin pagos en este periodo.</p>
                @endforelse
            </div></div>
        </div>

        {{--2) servicios más pedidos--}}
        <div class="col-md-4">
            <div class="card shadow-sm border-0 h-100"><div class="card-body">
                <h5 class="fw-bold mb-0">Servicios más pedidos</h5>
                <small class="text-muted d-block mb-2">Citas agendadas en el periodo, de cualquier estado</small>
                @forelse ($servicios as $tipo => $total)
                    <div class="d-flex justify-content-between">
                        <span>{{ $nombresServicio[$tipo] }}</span>
                        <span class="fw-bold">{{ $total }}</span>
                    </div>
                @empty
                    <p class="text-muted small mb-0">Sin citas en este periodo.</p>
                @endforelse
            </div></div>
        </div>

        {{--3) por técnico--}}
        <div class="col-md-4">
            <div class="card shadow-sm border-0 h-100"><div class="card-body">
                <h5 class="fw-bold mb-0">Por técnico</h5>
                <small class="text-muted d-block mb-2">Citas del periodo e ingresos cobrados de sus órdenes</small>
                <table class="table table-sm mb-0">
                    <thead><tr><th>Técnico</th><th>Citas agendadas</th><th class="text-end">Ingresos</th></tr></thead>
                    <tbody>
                        @foreach ($tecnicos as $t)
                            <tr>
                                <td>{{ $t['nombre'] }}</td>
                                <td>{{ $t['servicios'] }}</td>
                                <td class="text-end">${{ number_format($t['ingresos'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div></div>
        </div>

    </div>

    {{--4) clientes con pagos pendientes: no depende del rango de fechas--}}
    <div class="card shadow-sm border-0 mt-3">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h5 class="fw-bold mb-0">Clientes con pagos pendientes</h5>
                <span class="fw-bold text-danger">Total por cobrar: ${{ number_format($deudores->sum('saldo'), 2) }}</span>
            </div>

            <table class="table table-sm mb-0">
                <thead>
                    <tr><th>Cliente</th><th>Teléfono</th><th>Órdenes</th><th class="text-end">Saldo pendiente</th></tr>
                </thead>
                <tbody>
                    @forelse ($deudores as $d)
                        <tr>
                            <td>{{ $d['cliente']->nombre }}</td>
                            <td>{{ $d['cliente']->telefono }}</td>
                            <td>{{ $d['ordenes'] }}</td>
                            <td class="text-end text-danger fw-bold">${{ number_format($d['saldo'], 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-muted small">Ningún cliente tiene saldo pendiente.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@endsection