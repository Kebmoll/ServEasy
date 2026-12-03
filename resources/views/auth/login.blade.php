{{--vista pública de login: panel azul de marca a la izquierda y formulario a la derecha (según el mockup)--}}
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión - ServEasy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        /*misma paleta que el layout del sistema*/
        :root {
            --sv-azul: #0a1f6e;
            --sv-verde: #1e9e3f;
        }

        /*panel izquierdo: ocupa toda la altura de la pantalla*/
        .sv-panel {
            background-color: var(--sv-azul);
            color: white;
            min-height: 100vh;
        }

        .sv-lado-derecho {
            background-color: #f1f2f6;
            min-height: 100vh;
        }

        .btn-sv-verde {
            background-color: var(--sv-verde);
            color: white;
        }

        .btn-sv-verde:hover {
            background-color: #178032;
            color: white;
        }

        /*en pantallas chicas el panel azul se reduce a una franja arriba*/
        @media (max-width: 767.98px) {
            .sv-panel { min-height: auto; }
            .sv-lado-derecho { min-height: auto; }
            .sv-mensaje { display: none; }
        }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">

        {{--panel de marca--}}
        <div class="col-md-6 sv-panel d-flex flex-column justify-content-between p-4 p-md-5">
            <div>
                <h2 class="fw-bold mb-0">ServEasy</h2>
                <p class="mb-0" style="opacity: .85;">Gestión de servicios</p>
            </div>

            <div class="sv-mensaje">
                <h3 class="fw-bold">Tu negocio siempre al día.</h3>
                <p class="fs-5" style="opacity: .85;">Agenda tus citas y prepara tus órdenes de servicio</p>
            </div>

            <small style="opacity: .7;">&copy; 2026 ServEasy</small>
        </div>

        {{--formulario--}}
        <div class="col-md-6 sv-lado-derecho d-flex align-items-center justify-content-center p-4">
            <div class="w-100" style="max-width: 400px;">
                <h3 class="fw-bold">Iniciar sesión</h3>
                <p class="text-muted mb-4">Entra con tu usuario para continuar</p>

                {{--si las credenciales fallan, AuthController regresa el error y aquí se muestra--}}
                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form action="{{ route('login.attempt') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label for="usuario" class="form-label">Usuario</label>
                        {{--old(): si el login falla, el usuario escrito no se borra--}}
                        <input type="text" id="usuario" name="usuario" value="{{ old('usuario') }}"
                               class="form-control form-control-lg" placeholder="Escribe tu usuario"
                               autocomplete="username" required autofocus>
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label">Contraseña</label>
                        <div class="input-group input-group-lg">
                            <input type="password" id="password" name="password"
                                   class="form-control" placeholder="Escribe tu contraseña"
                                   autocomplete="current-password" required>
                            {{--botón de ojo: alterna entre ocultar y mostrar la contraseña--}}
                            <button type="button" class="btn btn-outline-secondary" onclick="verPassword()" title="Mostrar u ocultar">
                                <i class="bi bi-eye" id="iconoOjo"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-sv-verde btn-lg w-100">Entrar</button>
                </form>
            </div>
        </div>

    </div>
</div>

<script>
    //cambia el tipo del campo entre 'password' y 'text', y el icono entre ojo abierto y tachado
    function verPassword() {
        const campo = document.getElementById('password');
        const oculto = campo.type === 'password';
        campo.type = oculto ? 'text' : 'password';
        document.getElementById('iconoOjo').className = oculto ? 'bi bi-eye-slash' : 'bi bi-eye';
    }
</script>

</body>
</html>