<?php

// Configura la conexión a MySQL y lanza errores si algo falla.
// Configura MySQL para que muestre errores en modo estricto.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Configuración de la base de datos
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'workgroups_db');

// Crear conexión
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Verificar conexión
if ($conn->connect_error) {
    die('Conexión fallida: ' . $conn->connect_error);
}

// Establecer charset UTF-8
$conn->set_charset('utf8mb4');

// Definir la URL base para los enlaces.
define('BASE_URL', '/');

// Cargar el esquema y crear tablas si hacen falta.
require_once __DIR__ . '/../app/database.php';
ensure_schema();

?>
