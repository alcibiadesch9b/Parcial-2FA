
<?php

$host = "localhost";
$baseDatos = "parcial_2fa";
$usuario = "usuario_2fa";
$contrasena = "123456";

try {
    $conexion = new PDO(
        "mysql:host=$host;port=3306;dbname=$baseDatos;charset=utf8mb4",
        $usuario,
        $contrasena,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    error_log($e->getMessage());
    exit("Error al conectar con la base de datos.");
}
?>
