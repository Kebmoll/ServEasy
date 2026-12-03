{{--modal de confirmación reutilizable: se incluye una sola vez en el layout.
    En un formulario: data-confirmar="mensaje" data-titulo="Título" data-boton="Texto del botón" data-tipo="peligro|normal".
    En JavaScript: if (await confirmar({ titulo, mensaje, boton, tipo })) { ... }--}}
<div class="modal fade" id="modalConfirmar" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 420px;">
        <div class="modal-content border-0 shadow">
            <div class="modal-body text-center p-4">
                <div class="mb-3"><i data-icono class="bi fs-1"></i></div>
                <h5 class="fw-bold" data-titulo></h5>
                <p class="text-muted mb-4" data-mensaje></p>
                <div class="d-flex gap-2 justify-content-center">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn" data-aceptar></button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    (() => {
        const el = document.getElementById('modalConfirmar');
        const aceptar = el.querySelector('[data-aceptar]');
        let resolver = null;
        let decision = false;

        //abre el modal y devuelve una promesa: true si se confirma, false si se cancela o se cierra
        window.confirmar = ({ titulo = '¿Estás seguro?', mensaje = '', boton = 'Confirmar', tipo = 'peligro' } = {}) =>
            new Promise((resolve) => {
                resolver = resolve;
                decision = false;

                el.querySelector('[data-titulo]').textContent = titulo;
                el.querySelector('[data-mensaje]').textContent = mensaje;
                aceptar.textContent = boton;

                //peligro: rojo con triángulo; normal: verde con signo de pregunta
                const peligro = tipo === 'peligro';
                aceptar.className = 'btn ' + (peligro ? 'btn-danger' : 'btn-sv-verde');
                el.querySelector('[data-icono]').className = 'bi fs-1 ' + (peligro ? 'bi-exclamation-triangle text-danger' : 'bi-question-circle text-success');

                bootstrap.Modal.getOrCreateInstance(el).show();
            });

        aceptar.addEventListener('click', () => {
            decision = true;
            bootstrap.Modal.getInstance(el).hide();
        });

        //la promesa se resuelve hasta que el modal termina de cerrarse, así el siguiente paso no choca con la animación
        el.addEventListener('hidden.bs.modal', () => {
            if (resolver) resolver(decision);
            resolver = null;
        });

        //el foco queda en el botón de confirmar para poder aceptar con Enter
        el.addEventListener('shown.bs.modal', () => aceptar.focus());

        //intercepta cualquier formulario con data-confirmar; form.submit() no vuelve a disparar este evento, así que no hay bucle
        document.addEventListener('submit', async (e) => {
            const f = e.target;
            if (!f.matches('form[data-confirmar]')) return;

            //data-confirmar-si="estado_orden=cancelada": solo pregunta si ese campo tiene ese valor; si no, el formulario se envía normal
            if (f.dataset.confirmarSi) {
                const [campo, valor] = f.dataset.confirmarSi.split('=');
                if (f.elements[campo]?.value !== valor) return;
            }

            e.preventDefault();

            //data-validar: antes de preguntar, el servidor valida los datos sin guardar; si hay errores o algo falla,
            //se envía el formulario normal para que Laravel regrese a la página con los errores marcados
            if (f.hasAttribute('data-validar')) {
                try {
                    const r = await fetch(f.action, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-Solo-Validar': '1' },
                        body: new FormData(f),
                    });

                    if (!r.ok) return f.submit();
                } catch (error) {
                    return f.submit();
                }
            }

            const ok = await confirmar({
                titulo: f.dataset.titulo,
                mensaje: f.dataset.confirmar,
                boton: f.dataset.boton,
                tipo: f.dataset.tipo,
            });

            if (ok) f.submit();
        });
    })();
</script>