<?php

// Configura la conexión a MySQL y lanza errores si algo falla.
// Configura MySQL para que muestre errores en modo estricto.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.gc_maxlifetime', '1800');
if (PHP_SAPI !== 'cli') {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

// Configuración de la base de datos
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'workgroups_db');

// Crear conexión inicial sin seleccionar una base concreta.
$connection = new mysqli(DB_HOST, DB_USER, DB_PASS);

// Verificar conexión.
if ($connection->connect_error) {
    die('Conexión fallida: ' . $connection->connect_error);
}

// Crear la base de datos si todavía no existe.
$connection->query("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$connection->select_db(DB_NAME);
$conn = $connection;

// Establecer charset UTF-8
$conn->set_charset('utf8mb4');

// Definir la URL base para los enlaces.
define('APP_ROOT', dirname(__DIR__));
define('BASE_URL', '/wg/');

// Cargar el esquema y crear tablas si hacen falta.
require_once __DIR__ . '/../app/database.php';
ensure_schema();

?>
