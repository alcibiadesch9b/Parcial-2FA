<?PHP
/*
 * index.php – Primer factor: usuario y contraseña.
 * Si son correctos NO se entra al sistema todavía: se deja la sesión
 * "pendiente" y se envía al usuario al segundo factor (Google Authenticator).
 */
session_start();

include("clases/mysql.inc.php");
$db = new mod_db();

require_once __DIR__ . "/clases/SanitizarEntrada.php";
include("comunes/loginfunciones.php");
include("clases/objLoginAdmin.php");
require_once __DIR__ . "/funciones.php";
require_once __DIR__ . "/Utilidades/CSRFProtection.php";

$tolog = $_POST["tolog"] ?? false;

if ($tolog === "true" && $_SERVER['REQUEST_METHOD'] === 'POST') {

    // Validar el token anti-CSRF del formulario de login
    CSRFProtection::verificarFormulario();

    $Usuario  = strtolower($_POST['usuario'] ?? '');
    $ClaveKey = $_POST['contrasena'] ?? '';
    $ipRemoto = $_SERVER['REMOTE_ADDR'];

    $Logearme = new ValidacionLogin($Usuario, $ClaveKey, $ipRemoto, $db);

    if ($Logearme->logger()) {

        $Logearme->autenticar();

        if ($Logearme->getIntentoLogin()) {

            // Primer factor correcto: registrar el intento exitoso
            $Logearme->registrarIntentos();

            // Sesión provisional: aún falta el segundo factor (2FA)
            session_regenerate_id(true);
            unset($_SESSION['autenticado'], $_SESSION['Usuario'], $_SESSION['2fa_verificado']);
            $_SESSION['usuario_id_pendiente'] = $Logearme->getId();
            $_SESSION['usuario_pendiente']    = $Logearme->getUsuario();
            $_SESSION['2fa_pendiente']        = true;

            // Nueva token CSRF después de iniciar sesión
            CSRFProtection::regenerarToken();

            // Si aún no ha escaneado el QR (recién registrado) se muestra primero el QR;
            // si ya lo hizo, se pide directamente el código de Google Authenticator
            redireccionar(tiene2FAActivo($Logearme->getId()) ? "Verificacion_de_codigo.php" : "QR.php");
            exit;
        }
    }

    // Usuario inexistente o contraseña incorrecta: se registra el intento fallido
    $Logearme->registrarIntentos();
    $_SESSION["emsg"] = 1;
    redireccionar("login.php");
    exit;
}

redireccionar("login.php");
?>
