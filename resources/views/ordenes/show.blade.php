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
        Cliente: {{ $orden->cita->cliente->nombre }} · Técnico: {{ $orden->cita->tecnico->usuario->nombre }}
        · Lugar del servicio: {{ $orden->cita->direccion }} · Fecha del servicio: {{ $orden->cita->inicio->format('d/m/Y H:i') }}
    </p>

    <div class="card shadow-sm border-0 mb-4" style="max-width: 700px;">
        <div class="card-body">
            <form action="{{ route('ordenes.update', $orden) }}" method="POST" data-confirmar-si="estado_orden=cancelada" data-titulo="Cancelar orden" data-validar data-confirmar="Se devolverá el stock de los materiales y la orden no se podrá reactivar." data-boton="Sí, cancelar">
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

                <p class="fw-semibold">Total de la orden (mano de obra + materiales): ${{ number_format($orden->total, 2) }}</p>

                <button type="submit" class="btn btn-sv-verde">Guardar</button>
                <a href="{{ route('ordenes.index') }}" class="btn btn-outline-secondary">Volver</a>
            </form>
        </div>
    </div>

    {{--mapa del servicio: coordenadas obtenidas de la API Nominatim; sin ellas la tarjeta no se muestra--}}
    @if ($ubicacion)
        <div class="card shadow-sm border-0 mb-4" style="max-width: 700px;">
            <div class="card-body">
                <h5 class="fw-bold mb-1">Ubicación del servicio</h5>
                <p class="text-muted small">{{ $orden->cita->direccion }}</p>

                {{--mapa incrustado de OpenStreetMap: bbox es el recuadro que se ve, marker es el pin--}}
                <iframe class="w-100 rounded border mb-3" height="300" loading="lazy"
                    src="https://www.openstreetmap.org/export/embed.html?bbox={{ $ubicacion['lon'] - 0.005 }}%2C{{ $ubicacion['lat'] - 0.003 }}%2C{{ $ubicacion['lon'] + 0.005 }}%2C{{ $ubicacion['lat'] + 0.003 }}&layer=mapnik&marker={{ $ubicacion['lat'] }}%2C{{ $ubicacion['lon'] }}">
                </iframe>

                {{--en el celular este enlace abre la app de mapas con la ruta lista--}}
                <a href="https://www.google.com/maps/dir/?api=1&destination={{ $ubicacion['lat'] }},{{ $ubicacion['lon'] }}"
                target="_blank" class="btn btn-sv-verde">
                    <i class="bi bi-geo-alt"></i> Cómo llegar
                </a>
            </div>
        </div>
    @endif

    {{--materiales usados: aquí se descuenta el stock--}}
    <div class="card shadow-sm border-0 mb-4" style="max-width: 700px;">
        <div class="card-body">
            <h5 class="fw-bold mb-3">Materiales y herramientas usados</h5>

            @if ($orden->estado_orden !== 'cancelada')
                <form action="{{ route('ordenes.materiales.store', $orden) }}" method="POST" class="row g-2 mb-3">
                    @csrf
                    <div class="col-md-6">
                        <select name="material_id" class="form-select">
                            @foreach ($materiales as $m)
                                <option value="{{ $m->id }}">
                                    {{ $m->nombre }} ({{ $m->tipo === 'material' ? $m->stock . ' ' . $m->unidad . ' en stock' : 'herramienta' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <input type="number" step="0.01" min="0.01" name="cantidad" class="form-control" placeholder="Cantidad">
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-sv-verde w-100">Agregar</button>
                    </div>
                </form>
            @else
                <p class="text-muted small">Orden cancelada: ya no se pueden modificar los materiales.</p>
            @endif

            <table class="table table-sm mb-0">
                <thead>
                    <tr><th>Material</th><th>Cantidad</th><th>Costo unitario</th><th>Subtotal</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($orden->materialesUsados as $u)
                        <tr>
                            <td>{{ $u->material->nombre }}</td>
                            <td>{{ $u->cantidad + 0 }} {{ $u->material->unidad }}</td>
                            <td>${{ number_format($u->costo_unitario_al_momento, 2) }}</td>
                            <td>${{ number_format($u->cantidad * $u->costo_unitario_al_momento, 2) }}</td>
                            <td class="text-end">
                                @if ($orden->estado_orden !== 'cancelada')
                                    <form action="{{ route('ordenes.materiales.destroy', $u) }}" method="POST"
                                        data-titulo="Quitar material" data-confirmar="Se devolverá la cantidad al stock." data-boton="Quitar">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-muted small">Sin materiales registrados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{--cobros: solo el admin los ve y los registra--}}
    @if (auth()->user()->rol === 'admin')
        <div class="card shadow-sm border-0 mb-4" style="max-width: 700px;">
            <div class="card-body">
                <h5 class="fw-bold mb-3">Cobros</h5>

                <div class="d-flex gap-4 mb-3">
                    <div><div class="text-muted small">Total de la orden</div><div class="fw-bold">${{ number_format($orden->total, 2) }}</div></div>
                    <div><div class="text-muted small">Total pagado</div><div class="fw-bold">${{ number_format($orden->total - $orden->saldo, 2) }}</div></div>
                    <div>
                        <div class="text-muted small">Saldo pendiente</div>
                        <div class="fw-bold {{ $orden->saldo > 0 ? 'text-danger' : 'text-success' }}">${{ number_format($orden->saldo, 2) }}</div>
                    </div>
                </div>

                @if ($orden->estado_orden !== 'cancelada' && $orden->saldo > 0)
                    <form action="{{ route('pagos.store', $orden) }}" method="POST" class="row g-2 mb-3" data-titulo="Registrar pago" data-validar data-confirmar="Se registrará el cobro y bajará el saldo de la orden." data-boton="Registrar" data-tipo="normal">
                        @csrf
                        <div class="col-md-3">
                            <label class="form-label small mb-0">Monto a pagar ($)</label>
                            <input type="number" step="0.01" min="0.01" name="monto" class="form-control" placeholder="Monto" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-0">Método de pago</label>
                            <select name="metodo" class="form-select">
                                @foreach (\App\Models\Pago::METODOS as $clave => $texto)
                                    <option value="{{ $clave }}">{{ $texto }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-0">Fecha de pago</label>
                            <input type="date" name="fecha" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" class="form-control" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-0">&nbsp;</label>
                            <button type="submit" class="btn btn-sv-verde w-100">Registrar pago</button>
                        </div>
                    </form>
                @endif

                <table class="table table-sm mb-0">
                    <thead><tr><th>Fecha de pago</th><th>Método</th><th>Monto</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($orden->pagos as $p)
                            <tr>
                                <td>{{ $p->fecha->format('d/m/Y') }}</td>
                                <td>{{ \App\Models\Pago::METODOS[$p->metodo] }}</td>
                                <td>${{ number_format($p->monto, 2) }}</td>
                                <td class="text-end">
                                    <form action="{{ route('pagos.destroy', $p) }}" method="POST" data-titulo="Eliminar pago" data-confirmar="El saldo de la orden volverá a subir." data-boton="Eliminar">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted small">Sin pagos registrados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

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
                                      data-titulo="Eliminar foto" data-confirmar="La foto se borrará de forma permanente." data-boton="Eliminar">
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