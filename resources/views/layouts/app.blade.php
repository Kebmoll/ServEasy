{{--Layout principal: define el sidebar, colores de marca y un (@yield) donde cada página mete su propio contenido.--}}
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ServEasy - @yield('titulo', 'Panel')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        /*paleta de ServEasy reutilizable*/
        :root {
            --sv-azul: #0a1f6e;
            --sv-verde: #1e9e3f;
        }

        body { background-color: #f1f2f6; }

        .sv-sidebar {
            background-color: var(--sv-azul);
            min-height: 100vh;
            color: white;
        }

        .sv-sidebar a {
            color: white;
            text-decoration: none;
        }

        /*enlace activo (la página en la que ya estás) se marca con fondo distinto*/
        .sv-sidebar a.active {
            background-color: rgba(255, 255, 255, 0.15);
            border-radius: 6px;
        }

        .btn-sv-verde {
            background-color: var(--sv-verde);
            color: white;
        }
    </style>
</head>
<body>

    <div class="d-flex">

        {{--sidebar: con componentes <x-nav-item> reutilizables--}}
        <nav class="sv-sidebar p-3" style="width: 240px;">
            <h4 class="fw-bold mb-1">ServEasy</h4>
            <p class="small mb-4" style="opacity: .8;">Gestión de servicios</p>

            @if (auth()->user()->rol === 'admin')
                <x-nav-item icono="house" texto="Inicio" url="/dashboard" />
            @endif
            <x-nav-item icono="calendar3" texto="Calendario" url="/calendario" />
            <x-nav-item icono="clipboard-check" texto="Órdenes" url="/ordenes" />
            <x-nav-item icono="person-lines-fill" texto="Clientes" url="/clientes" />
            @if (auth()->user()->rol === 'admin')
                <x-nav-item icono="box-seam" texto="Inventario" url="/inventario" />
                <x-nav-item icono="people" texto="Técnicos" url="/tecnicos" />
                <x-nav-item icono="bar-chart" texto="Reportes" url="/reportes" />
            @endif

            <form action="{{ route('logout') }}" method="POST" class="mt-5" data-titulo="Cerrar sesión" data-confirmar="Tendrás que volver a iniciar sesión para entrar." data-boton="Cerrar sesión" data-tipo="normal">
                @csrf
                <button type="submit" class="btn btn-outline-light btn-sm w-100">
                    <i class="bi bi-box-arrow-right"></i> Cerrar sesión
                </button>
            </form>
        </nav>

        {{--contenido de cada página--}}
        <main class="flex-grow-1 p-4">
            @yield('contenido')
        </main>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <x-modal-confirmar />
</body>
</html>