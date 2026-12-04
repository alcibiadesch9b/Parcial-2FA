<?php
/*
 * registro.php – Formulario de registro de usuario.
 * La lógica está en la clase RegistroUsuario (clases/RegistroUsuario.php),
 * el hash en HashPassword (implementa la interfaz IHash) y la limpieza en SanitizarEntrada.
 * Al registrarse se genera el secreto 2FA: el correo queda vinculado a Google Authenticator.
 */
session_start();

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/clases/HashPassword.php';
require_once __DIR__ . '/clases/RegistroUsuario.php';
require_once __DIR__ . '/Utilidades/CSRFProtection.php';

$registro = new RegistroUsuario($conexion, new HashPassword());
$errores  = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Validar token anti-CSRF
    CSRFProtection::verificarFormulario();

    $registro->recibirDatos($_POST);

    if ($registro->validar()) {
        $registro->guardar();
        CSRFProtection::regenerarToken();
        $_SESSION['registro_ok'] = true;
        header('Location: login.php');
        exit;
    }
    $errores = $registro->getErrores();
}

$d = $registro->getDatos();
function v($s) { return SanitizarEntrada::escaparHTML($s); }
function err($errores, $campo) {
    return isset($errores[$campo]) ? '<small class="msg error">' . v($errores[$campo]) . '</small>' : '<small class="msg"></small>';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?= CSRFProtection::metaTag() ?>
    <link rel="shortcut icon" href="patria/5564844.png">
    <link rel="stylesheet" href="Estilos/auth.css">
    <title>Registro de usuario | Parcial 2FA</title>
</head>
<body>
<div class="caja ancha">
    <div class="logo">📝</div>
    <h1>Registro de usuario</h1>
    <p class="sub">Tu correo quedará vinculado a Google Authenticator</p>

    <?php if ($errores): ?>
        <div class="alerta error">Revise los campos marcados en rojo.</div>
    <?php endif; ?>

    <form id="formRegistro" method="post" autocomplete="off" novalidate>
        <?= CSRFProtection::campoHidden() ?>

        <div class="fila">
            <div>
                <label for="nombre">Nombre</label>
                <input type="text" id="nombre" name="nombre" maxlength="60" required value="<?= v($d['Nombre']) ?>">
                <?= err($errores, 'nombre') ?>
            </div>
            <div>
                <label for="apellido">Apellido</label>
                <input type="text" id="apellido" name="apellido" maxlength="60" required value="<?= v($d['Apellido']) ?>">
                <?= err($errores, 'apellido') ?>
            </div>
        </div>

        <div class="fila">
            <div>
                <label for="usuario">Usuario</label>
                <input type="text" id="usuario" name="usuario" maxlength="30" required value="<?= v($d['Usuario']) ?>" placeholder="ej: achanis">
                <?= err($errores, 'usuario') ?>
            </div>
            <div>
                <label for="correo">Correo electrónico</label>
                <input type="email" id="correo" name="correo" maxlength="120" required value="<?= v($d['correo']) ?>" placeholder="usuario@utp.ac.pa">
                <?= err($errores, 'correo') ?>
            </div>
        </div>

        <div class="fila">
            <div>
                <label for="contrasena">Contraseña</label>
                <input type="password" id="contrasena" name="contrasena" minlength="8" required>
                <?= err($errores, 'contrasena') ?>
            </div>
            <div>
                <label for="confirmar">Confirmar contraseña</label>
                <input type="password" id="confirmar" name="confirmar" minlength="8" required>
                <?= err($errores, 'confirmar') ?>
            </div>
        </div>

        <label>Sexo</label>
        <div class="radios">
            <label><input type="radio" name="sexo" value="M" <?= $d['Sexo'] === 'M' ? 'checked' : '' ?>> Masculino</label>
            <label><input type="radio" name="sexo" value="F" <?= $d['Sexo'] === 'F' ? 'checked' : '' ?>> Femenino</label>
        </div>
        <?= err($errores, 'sexo') ?>

        <button type="submit" class="btn" id="btnRegistrar">Registrarme</button>
    </form>

    <div class="enlaces">¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a></div>
    <p class="pie">© <?= date('Y') ?> Universidad Tecnológica de Panamá</p>
</div>

<script>
/* ===== Validaciones del lado del frontend ===== */
const form  = document.getElementById('formRegistro');
const token = document.querySelector('meta[name="csrf-token"]').content;
const disponible = { usuario: true, correo: true };

function mensaje(input, texto, tipo) {
    const small = input.parentElement.querySelector('.msg');
    small.textContent = texto;
    small.className = 'msg ' + (tipo || '');
    input.classList.toggle('invalido', tipo === 'error');
    input.classList.toggle('valido', tipo === 'ok');
}

// Consulta en vivo al servidor si el usuario o el correo ya existen
async function verificarDuplicado(campo) {
    const input = document.getElementById(campo);
    const valor = input.value.trim();
    if (!valor || !validarCampo(input)) return;
    try {
        const datos = new FormData();
        datos.append('campo', campo);
        datos.append('valor', valor);
        const resp = await fetch('verificar_disponibilidad.php', {
            method: 'POST', body: datos, headers: { 'X-CSRF-Token': token }
        });
        const r = await resp.json();
        disponible[campo] = r.disponible;
        if (r.disponible) mensaje(input, '✓ Disponible', 'ok');
        else mensaje(input, campo === 'usuario' ? 'Ese usuario ya está registrado.' : 'Ese correo ya está registrado.', 'error');
    } catch (e) {
        console.error(e);
    }
}

function validarCampo(input) {
    const v = input.value.trim();
    switch (input.id) {
        case 'nombre':
        case 'apellido':
            if (!/^[\p{L}' ]{2,60}$/u.test(v)) { mensaje(input, 'Solo letras (mínimo 2).', 'error'); return false; }
            break;
        case 'usuario':
            if (!/^[a-zA-Z0-9_]{4,30}$/.test(v)) { mensaje(input, '4 a 30 caracteres: letras, números o _.', 'error'); return false; }
            break;
        case 'correo':
            if (!/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/.test(v)) { mensaje(input, 'Correo no válido.', 'error'); return false; }
            break;
        case 'contrasena':
            if (v.length < 8 || !/[A-Za-z]/.test(v) || !/[0-9]/.test(v)) { mensaje(input, 'Mínimo 8 caracteres con letras y números.', 'error'); return false; }
            break;
        case 'confirmar':
            if (v !== document.getElementById('contrasena').value.trim() || !v) { mensaje(input, 'Las contraseñas no coinciden.', 'error'); return false; }
            break;
    }
    mensaje(input, '', 'ok');
    return true;
}

['nombre', 'apellido', 'contrasena', 'confirmar'].forEach(id =>
    document.getElementById(id).addEventListener('blur', e => validarCampo(e.target)));
document.getElementById('usuario').addEventListener('blur', () => verificarDuplicado('usuario'));
document.getElementById('correo').addEventListener('blur', () => verificarDuplicado('correo'));

form.addEventListener('submit', e => {
    let ok = true;
    ['nombre', 'apellido', 'usuario', 'correo', 'contrasena', 'confirmar'].forEach(id => {
        if (!validarCampo(document.getElementById(id))) ok = false;
    });
    if (!disponible.usuario) { mensaje(document.getElementById('usuario'), 'Ese usuario ya está registrado.', 'error'); ok = false; }
    if (!disponible.correo)  { mensaje(document.getElementById('correo'), 'Ese correo ya está registrado.', 'error'); ok = false; }
    const sexo = form.querySelector('input[name="sexo"]:checked');
    const msgSexo = form.querySelector('.radios + .msg');
    msgSexo.textContent = sexo ? '' : 'Seleccione el sexo.';
    msgSexo.className = 'msg ' + (sexo ? '' : 'error');
    if (!sexo) ok = false;
    if (!ok) e.preventDefault();
});
</script>
</body>
</html>
