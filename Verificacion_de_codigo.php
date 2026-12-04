<?php
/*
 * Verificacion_de_codigo.php – Paso 5 de la guía: segundo factor.
 * Valida el código TOTP de 6 dígitos de Google Authenticator antes de dar acceso.
 */
session_start();

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/funciones.php';
require_once __DIR__ . '/Utilidades/CSRFProtection.php';

use Sonata\GoogleAuthenticator\GoogleAuthenticator;

// Comprobar que el usuario pasó el primer factor (usuario y contraseña)
if (
    empty($_SESSION['2fa_pendiente']) ||
    !isset($_SESSION['usuario_id_pendiente']) ||
    !isset($_SESSION['usuario_pendiente'])
) {
    header("Location: login.php");
    exit;
}

$usuario_id = $_SESSION['usuario_id_pendiente'];

// Código de la guía: Google Authenticator
$g = new GoogleAuthenticator();

// Secreto guardado en la BD (se generó al registrarse)
$secret = obtenerSecretDesdeBaseDeDatos($usuario_id);

// ¿Es el primer código después de escanear el QR? (activación de 2FA)
$activacion = !tiene2FAActivo($usuario_id);

if ($secret === '') {
    header("Location: QR.php");
    exit;
}

$mensaje = "";

// Control de intentos incorrectos (5 intentos, bloqueo de 5 minutos)
$_SESSION['intentos_2fa']      = $_SESSION['intentos_2fa'] ?? 0;
$_SESSION['bloqueo_2fa_hasta'] = $_SESSION['bloqueo_2fa_hasta'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Comprobar el token anti-CSRF
    CSRFProtection::verificarFormulario();

    if (time() < $_SESSION['bloqueo_2fa_hasta']) {
        $mensaje = "Demasiados intentos. Intenta de nuevo en unos minutos.";
    } else {

        // Código ingresado por el usuario (se quitan espacios)
        $codigo_usuario = str_replace(' ', '', (string)($_POST['codigo_2fa'] ?? ''));

        // Validar que sean exactamente seis dígitos
        $codigo_valido = preg_match('/^[0-9]{6}$/', $codigo_usuario) === 1;

        // Código de la guía: checkCode()
        if ($codigo_valido && $g->checkCode($secret, $codigo_usuario)) {

            // Primera vez: queda confirmado que escaneó el QR correctamente
            if ($activacion) {
                activar2FA($usuario_id);
            }

            // Acceso concedido después del segundo factor
            session_regenerate_id(true);
            $_SESSION['autenticado']    = "SI";
            $_SESSION['Usuario']        = $_SESSION['usuario_pendiente'];
            // Otra sesión que confirma que la fase del código QR / 2FA fue exitosa
            $_SESSION['2fa_verificado'] = true;

            // Eliminar las sesiones provisionales
            unset(
                $_SESSION['usuario_id_pendiente'],
                $_SESSION['usuario_pendiente'],
                $_SESSION['2fa_pendiente'],
                $_SESSION['intentos_2fa'],
                $_SESSION['bloqueo_2fa_hasta']
            );
            CSRFProtection::regenerarToken();

            header("Location: formularios/PanelControl.php");
            exit;
        }

        // Código incorrecto: acceso denegado
        $_SESSION['intentos_2fa']++;
        $restantes = 5 - $_SESSION['intentos_2fa'];
        $mensaje = "Código incorrecto. Te quedan $restantes intento(s).";

        if ($_SESSION['intentos_2fa'] >= 5) {
            $_SESSION['bloqueo_2fa_hasta'] = time() + 300;
            $_SESSION['intentos_2fa'] = 0;
            $mensaje = "Demasiados intentos. Intenta de nuevo en 5 minutos.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="Estilos/auth.css">
    <title>Verificación 2FA</title>
</head>
<body>
<div class="caja">
    <div class="logo">🛡️</div>
    <h1>Verificación en dos pasos</h1>
    <p class="sub">
        <?php if ($activacion): ?>
            Escribe el código que aparece en Google Authenticator para terminar de activar 2FA.
        <?php else: ?>
            Introduce el código de 6 dígitos que aparece en Google Authenticator.
        <?php endif; ?>
    </p>

    <?php if ($mensaje !== ""): ?>
        <div class="alerta error"><?= htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <form method="POST" autocomplete="off">
        <?= CSRFProtection::campoHidden() ?>

        <label for="codigo_2fa">Código de verificación</label>
        <input
            type="text"
            id="codigo_2fa"
            name="codigo_2fa"
            class="codigo"
            maxlength="6"
            pattern="[0-9]{6}"
            inputmode="numeric"
            autocomplete="one-time-code"
            placeholder="000000"
            required
            autofocus
        >

        <button type="submit" class="btn">Verificar código</button>
    </form>

    <?php if ($activacion): ?>
        <a class="btn secundario" href="QR.php">Ver el código QR otra vez</a>
    <?php endif; ?>
    <a class="btn secundario" href="salir.php">Cancelar</a>
</div>
</body>
</html>
