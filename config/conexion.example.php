<?php
$host = "localhost";
$user = "TU_USUARIO_BD";
$pass = "TU_CONTRASENA_BD";
$db   = "TU_BASE_DE_DATOS";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    error_log("Error de conexion BD: " . $conn->connect_error);
    http_response_code(500);
    exit("Error interno de conexion.");
}
$conn->set_charset("utf8mb4");