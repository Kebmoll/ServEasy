@extends('layouts.app')

@section('contenido')

    <h2 class="fw-bold">{{ now()->hour < 12 ? 'Buenos días' : (now()->hour < 19 ? 'Buenas tardes' : 'Buenas noches') }}, {{ auth()->user()->nombre }}</h2>
    <p class="text-muted">{{ ucfirst(now()->locale('es')->translatedFormat('l j \d\e F \d\e Y')) }}</p>

    <div class="row g-3 mt-2">
        <div class="col-md-3">
            <x-stat-card titulo="Citas de hoy" :valor="$citasHoyTotal" color="azul"
                :detalle="$citasHoyCompletadas . ' completadas, ' . ($citasHoyTotal - $citasHoyCompletadas) . ' pendientes'" />
        </div>
        <div class="col-md-3">
            <x-stat-card titulo="Ingresos del mes" :valor="'$' . number_format($ingresosMes, 2)" color="verde" detalle="Pagos recibidos este mes" />
        </div>
        <div class="col-md-3">
            <x-stat-card titulo="Por cobrar" :valor="'$' . number_format($porCobrar, 2)" color="rojo" :detalle="$clientesConSaldo . ' clientes con saldo en órdenes completadas'" />
        </div>
        <div class="col-md-3">
            <x-stat-card titulo="Órdenes pendientes" :valor="$ordenesPendientes" color="azul" detalle="Cotización, confirmada o en proceso" />
        </div>
    </div>

    @php
        //colores de las etiquetas de estado (los mismos del calendario y de las órdenes)
        $coloresCita = ['pendiente' => 'warning', 'en_proceso' => 'primary', 'completada' => 'success'];
        $coloresOrden = ['cotizacion' => 'secondary', 'confirmada' => 'info', 'en_proceso' => 'primary', 'completada' => 'success', 'cancelada' => 'danger'];
    @endphp

    <div class="row g-3 mt-1">

        {{--agenda de hoy--}}
        <div class="col-lg-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h5 class="fw-bold mb-0">Agenda de hoy</h5>
                        <a href="/calendario" class="small text-decoration-none">Ver calendario</a>
                    </div>
                    @forelse ($agendaHoy as $c)
                        <div class="d-flex justify-content-between align-items-center border-top py-2">
                            <div>
                                <div class="fw-semibold">{{ $c->inicio->format('H:i') }} · {{ $c->cliente->nombre }}</div>
                                <small class="text-muted">{{ $c->tecnico->usuario->nombre }} · {{ ucfirst($c->tipo_servicio) }}</small>
                            </div>
                            <span class="badge bg-{{ $coloresCita[$c->estado] }}">{{ ucfirst(str_replace('_', ' ', $c->estado)) }}</span>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">No hay citas para hoy.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{--órdenes pendientes: al hacer clic abre la orden--}}
        <div class="col-lg-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h5 class="fw-bold mb-0">Órdenes pendientes</h5>
                        <a href="/ordenes" class="small text-decoration-none">Ver todas</a>
                    </div>
                    @forelse ($ordenesLista as $o)
                        <a href="{{ route('ordenes.show', $o) }}" class="d-flex justify-content-between align-items-center border-top py-2 text-decoration-none text-dark">
                            <div>
                                <div class="fw-semibold">#{{ $o->id }} · {{ $o->cita->cliente->nombre }}</div>
                                {{--diffForHumans: "hace 3 días", "hace 19 horas"--}}
                                <small class="text-muted">{{ ucfirst($o->cita->tipo_servicio) }} · Servicio: {{ $o->cita->inicio->format('d/m/Y') }} ({{ $o->cita->inicio->diffForHumans() }})</small>
                            </div>
                            <span class="badge bg-{{ $coloresOrden[$o->estado_orden] }}">{{ \App\Models\OrdenServicio::ESTADOS[$o->estado_orden] }}</span>
                        </a>
                    @empty
                        <p class="text-muted small mb-0">No hay órdenes pendientes.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{--stock bajo--}}
        <div class="col-lg-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h5 class="fw-bold mb-0">Stock bajo</h5>
                        <a href="/inventario?estado=bajo" class="small text-decoration-none">Ver inventario</a>
                    </div>
                    @forelse ($stockBajo as $m)
                        <div class="d-flex justify-content-between align-items-center border-top py-2">
                            <div class="fw-semibold">{{ $m->nombre }}</div>
                            <span class="text-danger fw-bold">{{ $m->stock + 0 }} / {{ $m->stock_minimo + 0 }} {{ $m->unidad }}</span>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">Todo el inventario está por encima del mínimo.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{--últimos pagos--}}
        <div class="col-lg-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h5 class="fw-bold mb-2">Últimos pagos</h5>
                    @forelse ($ultimosPagos as $p)
                        <a href="{{ route('ordenes.show', $p->orden_id) }}" class="d-flex justify-content-between align-items-center border-top py-2 text-decoration-none text-dark">
                            <div>
                                <div class="fw-semibold">{{ $p->orden->cita->cliente->nombre }}</div>
                                <small class="text-muted">Pagado el {{ $p->fecha->format('d/m/Y') }} · {{ \App\Models\Pago::METODOS[$p->metodo] }}</small>
                            </div>
                            <span class="fw-bold text-success">${{ number_format($p->monto, 2) }}</span>
                        </a>
                    @empty
                        <p class="text-muted small mb-0">Aún no hay pagos registrados.</p>
                    @endforelse
                </div>
            </div>
        </div>

    </div>

@endsection