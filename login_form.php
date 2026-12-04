<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="Description" content="Login con autenticación de dos factores (2FA)">
    <link rel="shortcut icon" href="patria/5564844.png">
    <link rel="stylesheet" href="Estilos/auth.css">
    <title>Iniciar sesión | Parcial 2FA</title>
</head>
<body>
<div class="caja">
    <div class="logo">🔐</div>
    <h1>Iniciar sesión</h1>
    <p class="sub">Desarrollo de Software VII | UTP</p>

    <?PHP if (!empty($emsg)): ?>
        <div class="alerta error">Usuario o contraseña incorrectos, vuelva a digitar la información.</div>
    <?PHP endif; ?>

    <?PHP if (!empty($registro)): ?>
        <div class="alerta ok">Registro exitoso. Inicia sesión y escanea el código QR con Google Authenticator.</div>
    <?PHP endif; ?>

    <form id="deteccionUser" name="deteccionUser" method="post" action="index.php" autocomplete="off">
        <!-- Token anti-CSRF (Utilidades/CSRFProtection.php) -->
        <?PHP echo CSRFProtection::campoHidden(); ?>
        <input type="hidden" name="tolog" id="tolog" value="true">

        <label for="usuario">Usuario o correo</label>
        <input id="usuario" name="usuario" type="text" maxlength="120" required placeholder="usuario o correo@utp.ac.pa">

        <label for="contrasena">Contraseña</label>
        <input id="contrasena" name="contrasena" type="password" required>

        <button type="submit" class="btn">Ingresar</button>
    </form>

    <div class="enlaces">
        ¿No tienes cuenta? <a href="registro.php">Regístrate aquí</a>
    </div>
    <p class="pie">© <?PHP echo date('Y'); ?> Universidad Tecnológica de Panamá</p>
</div>
</body>
</html>
