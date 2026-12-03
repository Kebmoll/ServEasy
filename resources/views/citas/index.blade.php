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

    <style>
        /* 7 columnas siempre en una fila; si no caben, scroll horizontal en vez de bajar los días */
        .calendario-semana { display: grid; grid-template-columns: repeat(7, minmax(140px, 1fr)); gap: .5rem; overflow-x: auto; padding-bottom: .5rem; }
        /* min-width 0: sin esto el texto largo estira la columna en vez de cortarse */
        .calendario-semana > div { min-width: 0; }
        .calendario-semana .card-body { min-height: 220px; }
        .calendario-semana .border-success .card-header { background: #e8f5e9 !important; }

        .cita-card { border: 1px solid #e5e7eb; border-left: 4px solid #adb5bd; border-radius: .5rem; padding: .5rem; background: #fff; }
        .cita-card div { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .cita-card.estado-pendiente { border-left-color: #ffc107; }
        .cita-card.estado-en_proceso { border-left-color: #0d6efd; }
        .cita-card.estado-completada { border-left-color: #198754; }
        .cita-card[role=button]:hover { box-shadow: 0 2px 8px rgba(0, 0, 0, .12); }
    </style>

    {{--leyenda: el color de la barra izquierda de cada cita es el estado de la cita (no el de su orden)--}}
    <div class="small text-muted mb-2 d-flex gap-3">
        <span><span class="badge bg-warning">&nbsp;</span> Cita pendiente</span>
        <span><span class="badge bg-primary">&nbsp;</span> Cita en proceso</span>
        <span><span class="badge bg-success">&nbsp;</span> Cita completada</span>
    </div>

    <div class="calendario-semana">
        @foreach ($dias as $i => $nombreDia)
            @php
                $dia = $lunes->copy()->addDays($i);
                //?? collect(): si ese día no tiene citas, la lista queda vacía en vez de dar error
                $citasDia = $citas[$dia->toDateString()] ?? collect();
            @endphp

            <div>
                {{--el día de hoy se resalta con borde verde--}}
                <div class="card h-100 shadow-sm {{ $dia->isToday() ? 'border-success' : 'border-0' }}">
                    <div class="card-header bg-white fw-semibold small">
                        <span class="text-muted text-uppercase" style="font-size: .7rem;">{{ mb_substr($nombreDia, 0, 3) }}</span>
                        <div class="fs-5 fw-bold lh-1">{{ $dia->format('d') }}</div>
                    </div>
                    <div class="card-body p-2">
                        @forelse ($citasDia as $cita)
                            <div class="cita-card mb-2 small estado-{{ $cita->estado }}" @can('update', $cita) role="button" onclick="editarCita(this)" @endcan
                                data-cita="{{ json_encode([
                                    'id' => $cita->id, 'cliente_id' => $cita->cliente_id, 'tecnico_id' => $cita->tecnico_id,
                                    'tipo_servicio' => $cita->tipo_servicio, 'direccion' => $cita->direccion,'latitud' => $cita->latitud, 'longitud' => $cita->longitud,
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
    {{--Leaflet: librería gratuita de mapas, se carga desde un CDN--}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.js"></script>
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
                    {{--aquí se muestran los errores de validación sin salir del modal--}}
                    <div id="erroresCita" class="alert alert-danger d-none"><ul class="mb-0"></ul></div>
                    {{--elegir cliente existente o darlo de alta aquí mismo--}}
                    <div class="btn-group w-100 mb-3">
                        <input type="radio" class="btn-check" name="modo_cliente" id="modoExistente" value="existente" checked onchange="alternarCliente()">
                        <label class="btn btn-outline-secondary" for="modoExistente">Cliente existente</label>
                        <input type="radio" class="btn-check" name="modo_cliente" id="modoNuevo" value="nuevo" onchange="alternarCliente()">
                        <label class="btn btn-outline-secondary" for="modoNuevo">Cliente nuevo</label>
                    </div>

                    <div id="bloqueExistente" class="mb-3 position-relative">
                        <label class="form-label small mb-0">Cliente</label>
                        <input type="text" id="buscarCliente" class="form-control" placeholder="Escribe el nombre o el teléfono..."
                            autocomplete="off" oninput="filtrarClientes()" onfocus="mostrarClientes()">
                        {{--aquí queda el id del cliente elegido; es lo que se envía al servidor--}}
                        <input type="hidden" name="cliente_id" id="cliente_id">
                        <div id="listaClientes" class="list-group position-absolute w-100 shadow d-none" style="z-index: 5; max-height: 220px; overflow-y: auto;"></div>
                        <div id="estadoCliente" class="small mt-1"></div>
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

                    <label class="form-label small mb-0">Inicio de la cita</label>
                    <input type="datetime-local" name="inicio" id="inicio" class="form-control mb-2">
                    <label class="form-label small mb-0">Fin de la cita</label>
                    <input type="datetime-local" name="fin" id="fin" class="form-control mb-2">

                    <label class="form-label small mb-0">Dirección del servicio</label>
                    {{--Enter busca la dirección en vez de enviar el formulario--}}
                    <div class="input-group mb-1">
                        <input type="text" name="direccion" id="direccion" class="form-control" placeholder="Dirección del servicio"
                            onkeydown="if (event.key === 'Enter') { event.preventDefault(); buscarDireccion(); }">
                        <button type="button" class="btn btn-outline-secondary" onclick="buscarDireccion()">
                            <i class="bi bi-search"></i> Buscar
                        </button>
                    </div>
                    <input type="hidden" name="latitud" id="latitud">
                    <input type="hidden" name="longitud" id="longitud">
                    <div id="resultadosDireccion" class="list-group mb-1"></div>
                    <div id="estadoDireccion" class="small mb-2"></div>
                    {{--mapa con pin movible; empieza oculto y solo aparece cuando hay coordenadas--}}
                    <div id="mapaCita" class="rounded border mb-2 d-none" style="height: 220px; z-index: 0;"></div>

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
            if (!f.inicio.value || !f.fin.value) return enviarCita(f);

            const params = new URLSearchParams({
                tecnico_id: f.tecnico_id.value,
                inicio: f.inicio.value,
                fin: f.fin.value,
                //al editar se manda el id de la cita para no compararla consigo misma
                ignorar: document.getElementById('metodo').value === 'PUT' ? f.action.split('/').pop() : '',
            });

            const r = await (await fetch("{{ route('citas.empalme') }}?" + params)).json();

            //f.submit() no vuelve a disparar onsubmit, así que no hay bucle
            if (r.empalme) {
                //se cierra el modal de la cita (esperando a que termine de cerrarse) para que el de confirmación quede solo
                await new Promise((listo) => {
                    document.getElementById('modalCita').addEventListener('hidden.bs.modal', listo, { once: true });
                    modal().hide();
                });

                const ok = await confirmar({
                    titulo: 'Horario ocupado',
                    mensaje: r.mensaje + ' ¿Agendar de todas formas?',
                    boton: 'Sí, agendar',
                    tipo: 'normal',
                });

                //el modal de la cita se vuelve a abrir con todo lo que se había escrito
                modal().show();

                if (!ok) return;
            }

            enviarCita(f);
        }

        //envía el formulario sin recargar la página: si hay errores se muestran en el modal, si no, se recarga el calendario
        async function enviarCita(f) {
            limpiarErrores();

            //FormData ya incluye el _token y el _method (PUT al editar); Accept JSON hace que Laravel responda errores en JSON
            const r = await fetch(f.action, {
                method: 'POST',
                headers: { 'Accept': 'application/json' },
                body: new FormData(f),
            });

            if (r.ok) return location.reload();

            if (r.status === 422) return mostrarErrores((await r.json()).errors);

            mostrarErrores({ general: ['No se pudo guardar la cita (error ' + r.status + ').'] });
        }

        //lista los mensajes en la alerta del modal y marca en rojo cada campo con error
        function mostrarErrores(errores) {
            const caja = document.getElementById('erroresCita');
            const lista = caja.querySelector('ul');

            for (const [campo, mensajes] of Object.entries(errores)) {
                mensajes.forEach(m => lista.insertAdjacentHTML('beforeend', '<li>' + m + '</li>'));
                document.getElementById('formCita').elements[campo]?.classList?.add('is-invalid');
            }

            caja.classList.remove('d-none');
            caja.scrollIntoView({ block: 'nearest' });
        }

        function limpiarErrores() {
            const caja = document.getElementById('erroresCita');
            caja.classList.add('d-none');
            caja.querySelector('ul').innerHTML = '';
            document.querySelectorAll('#formCita .is-invalid').forEach(el => el.classList.remove('is-invalid'));
        }

        //al cerrar el modal se borran los errores para que no aparezcan la próxima vez que se abra
        document.getElementById('modalCita').addEventListener('hidden.bs.modal', limpiarErrores);

        //muestra el bloque del cliente según el radio elegido
        function alternarCliente() {
            const nuevo = document.getElementById('modoNuevo').checked;
            document.getElementById('bloqueExistente').classList.toggle('d-none', nuevo);
            document.getElementById('bloqueNuevo').classList.toggle('d-none', !nuevo);
        }

        //todos los clientes se mandan una vez al abrir la página; la búsqueda se hace aquí, sin pedirle nada al servidor
        const clientes = @json(\App\Models\Cliente::orderBy('nombre')->get(['id', 'nombre', 'telefono']));

        //arma la lista de sugerencias según lo escrito (máximo 8, para que no se haga enorme)
        function mostrarClientes() {
            const texto = document.getElementById('buscarCliente').value.trim().toLowerCase();
            const lista = document.getElementById('listaClientes');
            lista.innerHTML = '';

            const coincidencias = clientes.filter(c => (c.nombre + ' ' + c.telefono).toLowerCase().includes(texto));

            if (!coincidencias.length) {
                lista.innerHTML = '<div class="list-group-item small text-muted">Sin resultados. Usa "Cliente nuevo" para darlo de alta.</div>';
            }

            //botones creados con textContent para que un nombre raro nunca se interprete como HTML
            for (const c of coincidencias.slice(0, 8)) {
                const boton = document.createElement('button');
                boton.type = 'button';
                boton.className = 'list-group-item list-group-item-action small';
                boton.textContent = c.nombre + ' - ' + c.telefono;
                boton.onclick = () => elegirCliente(c);
                lista.appendChild(boton);
            }

            if (coincidencias.length > 8) {
                lista.insertAdjacentHTML('beforeend', '<div class="list-group-item small text-muted">Hay más resultados: sigue escribiendo para acotar.</div>');
            }

            lista.classList.remove('d-none');
        }

        //al escribir, la elección anterior se borra: así nunca se guarda un cliente que ya no corresponde al texto
        function filtrarClientes() {
            document.getElementById('cliente_id').value = '';
            document.getElementById('estadoCliente').textContent = '';
            mostrarClientes();
        }

        function elegirCliente(c) {
            document.getElementById('cliente_id').value = c.id;
            document.getElementById('buscarCliente').value = c.nombre + ' - ' + c.telefono;
            document.getElementById('listaClientes').classList.add('d-none');

            const estado = document.getElementById('estadoCliente');
            estado.className = 'small mt-1 text-success';
            estado.textContent = 'Cliente seleccionado.';
        }

        //se usa al abrir "Nueva cita": reset() no vacía los campos ocultos
        function limpiarCliente() {
            document.getElementById('cliente_id').value = '';
            document.getElementById('buscarCliente').value = '';
            document.getElementById('listaClientes').classList.add('d-none');
            document.getElementById('estadoCliente').textContent = '';
        }

        //un clic fuera del campo cierra la lista
        document.addEventListener('click', (e) => {
            if (!e.target.closest('#bloqueExistente')) {
                document.getElementById('listaClientes').classList.add('d-none');
            }
        });

        //mapa del modal: se crea una sola vez y después solo se mueve el pin
        let mapaCita = null;
        let pinCita = null;

        function mostrarMapa(lat, lon) {
            const caja = document.getElementById('mapaCita');
            caja.classList.remove('d-none');

            if (!mapaCita) {
                mapaCita = L.map(caja).setView([lat, lon], 18);
                L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap',
                }).addTo(mapaCita);

                //draggable: el pin se arrastra; tocar el mapa también lo mueve
                pinCita = L.marker([lat, lon], { draggable: true }).addTo(mapaCita);
                pinCita.on('dragend', () => moverPin(pinCita.getLatLng()));
                mapaCita.on('click', (e) => {
                    pinCita.setLatLng(e.latlng);
                    moverPin(e.latlng);
                });
            }

            pinCita.setLatLng([lat, lon]);

            //el mapa se creó con el contenedor oculto o recién abierto; invalidateSize le avisa su tamaño real
            setTimeout(() => {
                mapaCita.invalidateSize();
                mapaCita.setView([lat, lon], 18);
            }, 200);
        }

        //al mover el pin se actualizan las coordenadas que se guardan con la cita
        function moverPin(punto) {
            document.getElementById('latitud').value = punto.lat.toFixed(7);
            document.getElementById('longitud').value = punto.lng.toFixed(7);

            const estado = document.getElementById('estadoDireccion');
            estado.className = 'small mb-2 text-success';
            estado.textContent = 'Ubicación ajustada con el pin.';
        }

        //cada vez que el modal termina de abrirse: si la cita ya tiene coordenadas se muestra el mapa, si no se oculta
        document.getElementById('modalCita').addEventListener('shown.bs.modal', () => {
            const lat = parseFloat(document.getElementById('latitud').value);
            const lon = parseFloat(document.getElementById('longitud').value);

            if (!isNaN(lat) && !isNaN(lon)) {
                mostrarMapa(lat, lon);
                const estado = document.getElementById('estadoDireccion');
                estado.className = 'small mb-2 text-success';
                estado.textContent = 'Ubicación guardada. Si no es exacta, mueve el pin.';
            } else {
                document.getElementById('mapaCita').classList.add('d-none');
            }
        });

        //busca la dirección en Nominatim (API REST de OpenStreetMap) directo desde el navegador, así no depende del
        //certificado SSL de PHP. Es un botón y no autocompletado porque Nominatim prohíbe consultar con cada tecla
        async function buscarDireccion() {
            const texto = document.getElementById('direccion').value.trim();
            const lista = document.getElementById('resultadosDireccion');
            const estado = document.getElementById('estadoDireccion');
            lista.innerHTML = '';

            if (texto.length < 4) {
                estado.className = 'small mb-2 text-muted';
                estado.textContent = 'Escribe al menos 4 caracteres.';
                return;
            }

            estado.className = 'small mb-2 text-muted';
            estado.textContent = 'Buscando...';

            try {
                const params = new URLSearchParams({ q: texto, format: 'json', limit: 5, countrycodes: 'mx' });
                const lugares = await (await fetch('https://nominatim.openstreetmap.org/search?' + params, {
                    headers: { 'Accept-Language': 'es' },
                })).json();

                if (!lugares.length) {
                    estado.className = 'small mb-2 text-danger';
                    estado.textContent = 'No se encontró. Prueba con calle, número y ciudad.';
                    return;
                }

                estado.textContent = 'Elige la dirección correcta:';

                //botones creados con textContent (no innerHTML) para que el texto de la API nunca se interprete como HTML
                for (const lugar of lugares) {
                    const boton = document.createElement('button');
                    boton.type = 'button';
                    boton.className = 'list-group-item list-group-item-action small';
                    boton.textContent = lugar.display_name;
                    boton.onclick = () => elegirDireccion(lugar);
                    lista.appendChild(boton);
                }
            } catch (e) {
                //sin internet o API caída: la dirección escrita a mano se puede guardar igual
                estado.className = 'small mb-2 text-danger';
                estado.textContent = 'No se pudo consultar el mapa. Puedes guardar la dirección escrita.';
            }
        }

        //al elegir un resultado se llenan la dirección y las coordenadas ocultas
        function elegirDireccion(lugar) {
            document.getElementById('latitud').value = Number(lugar.lat).toFixed(7);
            document.getElementById('longitud').value = Number(lugar.lon).toFixed(7);
            document.getElementById('resultadosDireccion').innerHTML = '';

            const estado = document.getElementById('estadoDireccion');
            estado.className = 'small mb-2 text-success';
            estado.textContent = 'Zona encontrada: ' + lugar.display_name + '. Mueve el pin hasta la casa exacta.';
            mostrarMapa(Number(lugar.lat), Number(lugar.lon));
        }

        //si se edita el texto después de elegir, las coordenadas ya no corresponden y se borran
        function direccionEditada() {
            document.getElementById('latitud').value = '';
            document.getElementById('longitud').value = '';
            document.getElementById('mapaCita').classList.add('d-none');
            document.getElementById('estadoDireccion').textContent = '';
        }

        //reset() no vacía los campos ocultos, por eso se limpian a mano al abrir el modal
        function limpiarUbicacion() {
            direccionEditada();
            document.getElementById('resultadosDireccion').innerHTML = '';
        }

        function nuevaCita() {
            const f = document.getElementById('formCita');
            f.reset();
            f.action = "{{ route('citas.store') }}";
            document.getElementById('metodo').value = 'POST';
            document.getElementById('tituloModal').textContent = 'Nueva cita';
            limpiarUbicacion();
            limpiarCliente();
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
            document.getElementById('resultadosDireccion').innerHTML = '';
            document.getElementById('estadoDireccion').textContent = '';
            for (const campo of ['cliente_id', 'tecnico_id', 'tipo_servicio', 'direccion', 'latitud', 'longitud', 'estado', 'inicio', 'fin']) {
                document.getElementById(campo).value = c[campo];
            }
            document.getElementById('estado').classList.remove('d-none');
            //el campo muestra el nombre del cliente de la cita y la lista queda cerrada
            const cliente = clientes.find(x => x.id == c.cliente_id);
            document.getElementById('buscarCliente').value = cliente ? cliente.nombre + ' - ' + cliente.telefono : '';
            document.getElementById('listaClientes').classList.add('d-none');
            document.getElementById('estadoCliente').textContent = '';
            document.getElementById('btnOrden').classList.remove('d-none');
            document.getElementById('formOrden').action = "{{ url('citas') }}/" + c.id + "/orden";
            document.getElementById('etiquetaEstado').classList.remove('d-none');
            alternarCliente();
            modal().show();
        }
    </script>

@endsection