<?php
/*
 * QR.php – Paso 4 de la guía: activar 2FA.
 * El secreto (secret_2fa) se genera y guarda al registrarse. Aquí se muestra el QR
 * para Google Authenticator la primera vez que el usuario inicia sesión, y luego
 * confirma con su primer código en Verificacion_de_codigo.php (activo_2fa = 1).
 */
session_start();

// Solo se llega aquí después de pasar usuario y contraseña
if (empty($_SESSION['2fa_pendiente']) || !isset($_SESSION['usuario_id_pendiente'])) {
    header("Location: login.php");
    exit;
}

$usuario_id = $_SESSION['usuario_id_pendiente'];

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/funciones.php';

use Sonata\GoogleAuthenticator\GoogleAuthenticator;
use Sonata\GoogleAuthenticator\GoogleQrUrl;

// Si el usuario YA activó 2FA, no se vuelve a mostrar el QR
// (mostrarlo otra vez permitiría que alguien con la contraseña lo escanee)
if (tiene2FAActivo($usuario_id)) {
    header("Location: Verificacion_de_codigo.php");
    exit;
}

// El secreto se generó al registrarse; si por algún motivo no existe, se genera ahora (código de la guía)
$secret = obtenerSecretDesdeBaseDeDatos($usuario_id);
if ($secret === '') {
    $g = new GoogleAuthenticator();
    $secret = $g->generateSecret();
    guardarSecretEnBaseDeDatos($usuario_id, $secret);
}

// Correo del usuario: queda vinculado a la cuenta de Google Authenticator
$correo = obtenerCorreoUsuario($usuario_id);
if (!$correo) {
    exit("No se encontró el correo del usuario.");
}

$app = 'Parcial2FA';

// GoogleQrUrl::generate() YA devuelve la URL completa de la imagen del QR
// (https://api.qrserver.com/...&data=otpauth://totp/...), por eso se usa directamente.
$qr_url = GoogleQrUrl::generate($correo, $secret, $app);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="Estilos/auth.css">
    <title>Activar Google Authenticator</title>
</head>
<body>
<div class="caja">
    <div class="logo">📱</div>
    <h1>Activa la verificación en dos pasos</h1>
    <p class="sub">Cuenta: <strong><?= htmlspecialchars($correo, ENT_QUOTES, 'UTF-8') ?></strong></p>

    <ol class="pasos">
        <li>Abre <strong>Google Authenticator</strong> en tu celular.</li>
        <li>Toca <strong>+</strong> y luego <strong>Escanear un código QR</strong>.</li>
        <li>Escanea este código y pulsa <strong>Continuar</strong>.</li>
    </ol>

    <div class="qr">
        <img src="<?= htmlspecialchars($qr_url, ENT_QUOTES, 'UTF-8') ?>" alt="Escanea este QR con Google Authenticator">
    </div>

    <p class="sub" style="margin:6px 0">¿No puedes escanear? Ingresa esta clave manualmente:</p>
    <div class="clave-manual"><?= htmlspecialchars(chunk_split($secret, 4, ' '), ENT_QUOTES, 'UTF-8') ?></div>

    <a class="btn" href="Verificacion_de_codigo.php">Continuar →</a>
    <a class="btn secundario" href="salir.php">Cancelar</a>
</div>
</body>
</html>
