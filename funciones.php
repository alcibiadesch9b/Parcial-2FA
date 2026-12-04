<?php
/*
 * funciones.php – Funciones del 2FA (guía: guardarSecretEnBaseDeDatos / obtenerSecretDesdeBaseDeDatos)
 * Todas usan consultas preparadas.
 */
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/clases/SanitizarEntrada.php';

// Guardar el secreto 2FA en MySQL (se valida que sea base32)
function guardarSecretEnBaseDeDatos($usuario_id, $secret) {
    global $conexion;
    $secret = SanitizarEntrada::limpiarSecreto($secret);
    if ($secret === '') {
        return false;
    }
    $stmt = $conexion->prepare("UPDATE usuarios_1 SET secret_2fa = :secret WHERE id = :id");
    return $stmt->execute([':secret' => $secret, ':id' => $usuario_id]);
}

// Obtener el secreto 2FA de MySQL
function obtenerSecretDesdeBaseDeDatos($usuario_id) {
    global $conexion;
    $stmt = $conexion->prepare("SELECT secret_2fa FROM usuarios_1 WHERE id = :id");
    $stmt->execute([':id' => $usuario_id]);
    return SanitizarEntrada::limpiarSecreto((string)$stmt->fetchColumn());
}

// ¿El usuario ya escaneó el QR y confirmó su primer código?
function tiene2FAActivo($usuario_id) {
    global $conexion;
    $stmt = $conexion->prepare("SELECT activo_2fa FROM usuarios_1 WHERE id = :id");
    $stmt->execute([':id' => $usuario_id]);
    return (int)$stmt->fetchColumn() === 1;
}

// Marcar 2FA como activado (después del primer código correcto)
function activar2FA($usuario_id) {
    global $conexion;
    $stmt = $conexion->prepare("UPDATE usuarios_1 SET activo_2fa = 1 WHERE id = :id");
    return $stmt->execute([':id' => $usuario_id]);
}

// Correo del usuario (para la etiqueta del QR)
function obtenerCorreoUsuario($usuario_id) {
    global $conexion;
    $stmt = $conexion->prepare("SELECT correo FROM usuarios_1 WHERE id = :id");
    $stmt->execute([':id' => $usuario_id]);
    return $stmt->fetchColumn();
}
?>
