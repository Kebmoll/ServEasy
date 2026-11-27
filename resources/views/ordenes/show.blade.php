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

    <h2 class="fw-bold mb-1">Orden #{{ $orden->id }}</h2>
    <p class="text-muted">
        {{ $orden->cita->cliente->nombre }} · {{ $orden->cita->tecnico->usuario->nombre }}
        · {{ $orden->cita->direccion }} · {{ $orden->fecha->format('d/m/Y') }}
    </p>

    <div class="card shadow-sm border-0 mb-4" style="max-width: 700px;">
        <div class="card-body">
            <form action="{{ route('ordenes.update', $orden) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label class="form-label">Estado de la orden</label>
                    <select name="estado_orden" class="form-select">
                        @foreach (\App\Models\OrdenServicio::ESTADOS as $clave => $texto)
                            <option value="{{ $clave }}" @selected(old('estado_orden', $orden->estado_orden) === $clave)>{{ $texto }}</option>
                        @endforeach
                    </select>
                </div>

                {{--solo servicios mecánicos piden datos del vehículo--}}
                @if ($orden->cita->tipo_servicio === 'mecanico')
                    <div class="row g-2 mb-3">
                        @foreach (['vehiculo_marca' => 'Marca', 'vehiculo_modelo' => 'Modelo', 'vehiculo_anio' => 'Año', 'vehiculo_placas' => 'Placas'] as $campo => $etiqueta)
                            <div class="col-md-6">
                                <label class="form-label">{{ $etiqueta }} del vehículo</label>
                                <input type="text" name="{{ $campo }}" value="{{ old($campo, $orden->$campo) }}"
                                       class="form-control @error($campo) is-invalid @enderror">
                                @error($campo) <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="mb-3">
                    <label class="form-label">Descripción del trabajo realizado</label>
                    <textarea name="descripcion_trabajo" rows="4" class="form-control">{{ old('descripcion_trabajo', $orden->descripcion_trabajo) }}</textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Mano de obra ($)</label>
                    <input type="number" step="0.01" min="0" name="mano_obra" value="{{ old('mano_obra', $orden->mano_obra) }}" class="form-control">
                </div>

                <p class="fw-semibold">Total: ${{ number_format($orden->total, 2) }}</p>

                <button type="submit" class="btn btn-sv-verde">Guardar</button>
                <a href="{{ route('ordenes.index') }}" class="btn btn-outline-secondary">Volver</a>
            </form>
        </div>
    </div>

    {{--las fotos van en otra tarjeta porque no se pueden anidar formularios--}}
    <div class="card shadow-sm border-0" style="max-width: 700px;">
        <div class="card-body">
            <h5 class="fw-bold mb-3">Fotos del trabajo</h5>

            {{--enctype multipart: sin esto el navegador no envía el archivo--}}
            <form action="{{ route('ordenes.fotos.store', $orden) }}" method="POST" enctype="multipart/form-data" class="row g-2 mb-4">
                @csrf
                <div class="col-md-3">
                    <select name="tipo" class="form-select">
                        <option value="antes">Antes</option>
                        <option value="despues">Después</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <input type="file" name="foto" accept="image/*" class="form-control">
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-sv-verde w-100">Subir foto</button>
                </div>
            </form>

            <div class="row">
                @foreach (['antes' => 'Antes', 'despues' => 'Después'] as $tipo => $titulo)
                    <div class="col-md-6">
                        <h6 class="text-muted">{{ $titulo }}</h6>
                        @forelse ($orden->fotos->where('tipo', $tipo) as $foto)
                            <div class="mb-3">
                                {{--asset('storage/...') pasa por el enlace creado con storage:link--}}
                                <img src="{{ asset('storage/' . $foto->ruta) }}" class="img-fluid rounded mb-1">
                                <form action="{{ route('ordenes.fotos.destroy', $foto) }}" method="POST"
                                      onsubmit="return confirm('¿Eliminar esta foto?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        @empty
                            <p class="text-muted small">Sin fotos.</p>
                        @endforelse
                    </div>
                @endforeach
            </div>
        </div>
    </div>

@endsection