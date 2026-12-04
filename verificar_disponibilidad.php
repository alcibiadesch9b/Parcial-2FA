<?php
/*
 * verificar_disponibilidad.php – usado por registro.php con fetch()
 * para avisar en vivo si el usuario o el correo ya están registrados.
 * Responde solo JSON. Protegido con token anti-CSRF (cabecera X-CSRF-Token).
 */
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/clases/HashPassword.php';
require_once __DIR__ . '/clases/RegistroUsuario.php';
require_once __DIR__ . '/Utilidades/CSRFProtection.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['error' => 'Método no permitido']));
}

CSRFProtection::verificarAjax();

$campo = $_POST['campo'] ?? '';
$valor = $_POST['valor'] ?? '';
$registro = new RegistroUsuario($conexion, new HashPassword());

switch ($campo) {
    case 'usuario':
        $valor = SanitizarEntrada::limpiarUsuario($valor);
        $existe = $valor !== '' && $registro->existeUsuario($valor);
        break;
    case 'correo':
        $valor = SanitizarEntrada::limpiarCorreo($valor);
        $existe = $valor !== '' && $registro->existeCorreo($valor);
        break;
    default:
        http_response_code(400);
        exit(json_encode(['error' => 'Campo no válido']));
}

echo json_encode(['campo' => $campo, 'disponible' => !$existe]);
