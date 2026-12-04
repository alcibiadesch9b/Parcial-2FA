<?PHP
session_start();

// Guardar mensajes antes de limpiar la sesión anterior
$emsg     = $_SESSION["emsg"] ?? null;
$registro = $_SESSION["registro_ok"] ?? null;

// Cerrar cualquier sesión anterior y abrir una nueva y limpia
session_unset();
session_destroy();
session_start();
session_regenerate_id(true);

require_once __DIR__ . "/Utilidades/CSRFProtection.php";

include("login_form.php");
?>
