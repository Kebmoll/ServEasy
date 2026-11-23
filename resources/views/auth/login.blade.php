{{--vista pública de login, no terminada--}}
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Iniciar sesión - ServEasy</title>
</head>
<body>
    <h1>Iniciar sesión</h1>

    @if ($errors->any())
        <p style="color:red">{{ $errors->first() }}</p>
    @endif

    <form action="/login" method="POST">
        @csrf
        <label>Usuario</label><br>
        <input type="text" name="usuario"><br>

        <label>Contraseña</label><br>
        <input type="password" name="password"><br><br>

        <button type="submit">Entrar</button>
    </form>
</body>
</html>