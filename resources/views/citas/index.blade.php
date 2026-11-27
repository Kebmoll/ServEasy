@extends('layouts.app')

@section('contenido')

    @php
        $dias = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
        $colores = ['pendiente' => 'warning', 'en_proceso' => 'primary', 'completada' => 'success'];
    @endphp

    @if (session('exito'))
        <x-alerta tipo="success">{{ session('exito') }}</x-alerta>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach</ul>
        </div>
    @endif

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="d-flex gap-3 align-items-center">
            <h2 class="fw-bold mb-0">Calendario</h2>
            @can('create', \App\Models\Cita::class)
                <button class="btn btn-sv-verde btn-sm" onclick="nuevaCita()">
                    <i class="bi bi-plus-lg"></i> Nueva cita
                </button>
            @endcan
        </div>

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

    @if (auth()->user()->rol === 'admin')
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
    @endif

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
                            <div class="border rounded p-2 mb-2 small" @can('update', $cita) role="button" onclick="editarCita(this)" @endcan
                                data-cita="{{ json_encode([
                                    'id' => $cita->id, 'cliente_id' => $cita->cliente_id, 'tecnico_id' => $cita->tecnico_id,
                                    'tipo_servicio' => $cita->tipo_servicio, 'direccion' => $cita->direccion, 'estado' => $cita->estado,
                                    'inicio' => $cita->inicio->format('Y-m-d\TH:i'), 'fin' => $cita->fin->format('Y-m-d\TH:i'),
                                ]) }}">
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

    {{--formulario aparte porque no se pueden anidar formularios; el botón de arriba lo envía con form="formOrden"--}}
    <form id="formOrden" method="POST">@csrf</form>
    {{--Modal único: sirve para crear (POST) y editar (PUT); el script cambia action y método--}}
    <div class="modal fade" id="modalCita" tabindex="-1">
        <div class="modal-dialog">
            <form id="formCita" onsubmit="revisarEmpalme(event)" method="POST" action="{{ route('citas.store') }}" class="modal-content">
                @csrf
                <input type="hidden" name="_method" id="metodo" value="POST">

                <div class="modal-header">
                    <h5 class="modal-title" id="tituloModal">Nueva cita</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    {{--elegir cliente existente o darlo de alta aquí mismo--}}
                    <div class="btn-group w-100 mb-3">
                        <input type="radio" class="btn-check" name="modo_cliente" id="modoExistente" value="existente" checked onchange="alternarCliente()">
                        <label class="btn btn-outline-secondary" for="modoExistente">Cliente existente</label>
                        <input type="radio" class="btn-check" name="modo_cliente" id="modoNuevo" value="nuevo" onchange="alternarCliente()">
                        <label class="btn btn-outline-secondary" for="modoNuevo">Cliente nuevo</label>
                    </div>

                    <div id="bloqueExistente" class="mb-3">
                        <label class="form-label small mb-0">Cliente</label>
                        <input type="text" id="buscarCliente" class="form-control mb-2" placeholder="Buscar cliente..." oninput="filtrarClientes()">
                        <select name="cliente_id" id="cliente_id" class="form-select">
                            @foreach (\App\Models\Cliente::orderBy('nombre')->get() as $c)
                                <option value="{{ $c->id }}">{{ $c->nombre }} - {{ $c->telefono }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div id="bloqueNuevo" class="mb-3 d-none">
                        <label class="form-label small mb-0">Nombre del cliente</label>
                        <input type="text" name="cliente_nombre" class="form-control mb-2" placeholder="Nombre completo">
                        <label class="form-label small mb-0 mt-2">Teléfono del cliente</label>
                        <input type="text" name="cliente_telefono" class="form-control" placeholder="Teléfono">
                    </div>

                    <label class="form-label small mb-0">Técnico que atenderá</label>
                    <select name="tecnico_id" id="tecnico_id" class="form-select mb-2">
                        @foreach ($tecnicos as $t)
                            <option value="{{ $t->id }}">{{ $t->usuario->nombre }}</option>
                        @endforeach
                    </select>

                    <label class="form-label small mb-0">Tipo de servicio</label>
                    <select name="tipo_servicio" id="tipo_servicio" class="form-select mb-2">
                        <option value="electrico">Eléctrico</option>
                        <option value="plomeria">Plomería</option>
                        <option value="mecanico">Mecánico</option>
                    </select>

                    <label class="form-label small mb-0">Inicio</label>
                    <input type="datetime-local" name="inicio" id="inicio" class="form-control mb-2">
                    <label class="form-label small mb-0">Fin</label>
                    <input type="datetime-local" name="fin" id="fin" class="form-control mb-2">

                    <label class="form-label small mb-0">Dirección del servicio</label>
                    <input type="text" name="direccion" id="direccion" class="form-control mb-2" placeholder="Dirección del servicio">

                    {{--el estado solo se muestra al editar--}}
                    <label class="form-label small mb-0 d-none" id="etiquetaEstado">Estado de la cita</label>
                    <select name="estado" id="estado" class="form-select d-none">
                        <option value="pendiente">Pendiente</option>
                        <option value="en_proceso">En proceso</option>
                        <option value="completada">Completada</option>
                    </select>
                </div>

                <div class="modal-footer">
                    {{--abre la orden de esta cita (o la crea); solo se muestra al editar--}}
                    <button type="submit" form="formOrden" id="btnOrden" class="btn btn-outline-secondary me-auto d-none">
                        <i class="bi bi-clipboard-check"></i> Orden de servicio
                    </button>
                    <button type="submit" class="btn btn-sv-verde">Guardar</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const modal = () => bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCita'));

        //detiene el envío, pregunta al servidor por empalmes y solo entonces guarda
        async function revisarEmpalme(e) {
            e.preventDefault();
            const f = e.target;

            //si falta algún dato se envía igual: el servidor muestra el error de validación
            if (!f.inicio.value || !f.fin.value) return f.submit();

            const params = new URLSearchParams({
                tecnico_id: f.tecnico_id.value,
                inicio: f.inicio.value,
                fin: f.fin.value,
                //al editar se manda el id de la cita para no compararla consigo misma
                ignorar: document.getElementById('metodo').value === 'PUT' ? f.action.split('/').pop() : '',
            });

            const r = await (await fetch("{{ route('citas.empalme') }}?" + params)).json();

            //f.submit() no vuelve a disparar onsubmit, así que no hay bucle
            if (!r.empalme || confirm(r.mensaje + '\n\n¿Agendar de todas formas?')) f.submit();
        }

        //muestra el bloque del cliente según el radio elegido
        function alternarCliente() {
            const nuevo = document.getElementById('modoNuevo').checked;
            document.getElementById('bloqueExistente').classList.toggle('d-none', nuevo);
            document.getElementById('bloqueNuevo').classList.toggle('d-none', !nuevo);
        }

        //búsqueda: oculta las opciones que no contienen el texto escrito
        function filtrarClientes() {
            const texto = document.getElementById('buscarCliente').value.toLowerCase();
            for (const o of document.getElementById('cliente_id').options) {
                o.hidden = !o.text.toLowerCase().includes(texto);
            }
        }

        function nuevaCita() {
            const f = document.getElementById('formCita');
            f.reset();
            f.action = "{{ route('citas.store') }}";
            document.getElementById('metodo').value = 'POST';
            document.getElementById('tituloModal').textContent = 'Nueva cita';
            document.getElementById('estado').classList.add('d-none');
            document.getElementById('etiquetaEstado').classList.add('d-none');
            document.getElementById('btnOrden').classList.add('d-none');
            alternarCliente();
            modal().show();
        }

        function editarCita(el) {
            const c = JSON.parse(el.dataset.cita);
            const f = document.getElementById('formCita');
            f.reset();
            //al editar el cliente ya existe: se fuerza ese modo
            f.action = "{{ url('citas') }}/" + c.id;
            document.getElementById('metodo').value = 'PUT';
            document.getElementById('tituloModal').textContent = 'Editar cita';
            for (const campo of ['cliente_id', 'tecnico_id', 'tipo_servicio', 'direccion', 'estado', 'inicio', 'fin']) {
                document.getElementById(campo).value = c[campo];
            }
            document.getElementById('estado').classList.remove('d-none');
            document.getElementById('btnOrden').classList.remove('d-none');
            document.getElementById('formOrden').action = "{{ url('citas') }}/" + c.id + "/orden";
            document.getElementById('etiquetaEstado').classList.remove('d-none');
            alternarCliente();
            modal().show();
        }
    </script>

@endsection