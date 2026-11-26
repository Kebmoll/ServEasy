@extends('layouts.app')

@section('contenido')

    @php
        $dias = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
        $colores = ['pendiente' => 'warning', 'en_proceso' => 'primary', 'completada' => 'success'];
    @endphp

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="fw-bold">Calendario</h2>

        <div class="d-flex gap-2 align-items-center">
            {{--fullUrlWithQuery conserva el técnico elegido al cambiar de semana--}}
            <a href="{{ request()->fullUrlWithQuery(['semana' => $lunes->copy()->subWeek()->toDateString()]) }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-chevron-left"></i>
            </a>
            <span class="fw-semibold">{{ $lunes->format('d/m') }} - {{ $lunes->copy()->endOfWeek()->format('d/m/Y') }}</span>
            <a href="{{ request()->fullUrlWithQuery(['semana' => $lunes->copy()->addWeek()->toDateString()]) }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-chevron-right"></i>
            </a>
        </div>
    </div>

    <form method="GET" class="mb-3">
        <input type="hidden" name="semana" value="{{ $lunes->toDateString() }}">
        <select name="tecnico" class="form-select w-auto" onchange="this.form.submit()">
            <option value="">Todos los técnicos</option>
            @foreach ($tecnicos as $tecnico)
                <option value="{{ $tecnico->id }}" @selected(request('tecnico') == $tecnico->id)>
                    {{ $tecnico->usuario->nombre }}
                </option>
            @endforeach
        </select>
    </form>

    <div class="row row-cols-1 row-cols-md-4 row-cols-xl-7 g-2">
        @foreach ($dias as $i => $nombreDia)
            @php
                $dia = $lunes->copy()->addDays($i);
                //?? collect(): si ese día no tiene citas, la lista queda vacía en vez de dar error
                $citasDia = $citas[$dia->toDateString()] ?? collect();
            @endphp

            <div class="col">
                {{--el día de hoy se resalta con borde verde--}}
                <div class="card h-100 shadow-sm {{ $dia->isToday() ? 'border-success' : 'border-0' }}">
                    <div class="card-header bg-white fw-semibold small">
                        {{ $nombreDia }} {{ $dia->format('d') }}
                    </div>
                    <div class="card-body p-2">
                        @forelse ($citasDia as $cita)
                            <div class="border rounded p-2 mb-2 small">
                                <span class="badge bg-{{ $colores[$cita->estado] }}">{{ $cita->inicio->format('H:i') }} - {{ $cita->fin->format('H:i') }}</span>
                                <div class="fw-semibold mt-1">{{ $cita->cliente->nombre }}</div>
                                <div class="text-muted">{{ $cita->tecnico->usuario->nombre }}</div>
                            </div>
                        @empty
                            <div class="text-muted small">Sin citas</div>
                        @endforelse
                    </div>
                </div>
            </div>
        @endforeach
    </div>

@endsection