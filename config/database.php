<?php

// Carga variables desde .env si el archivo existe (no sobreescribe variables ya definidas por el hosting).
function load_env_file($path) {
    if (!is_file($path) || !is_readable($path)) {
        return;
    }

    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }

        [$key, $value] = array_map('trim', explode('=', $line, 2));
        $value = trim($value, "\"'");
        if ($key !== '' && getenv($key) === false) {
            putenv($key . '=' . $value);
        }
    }
}

load_env_file(dirname(__DIR__) . '/.env');

function env($key, $default = null) {
    $value = getenv($key);
    return $value === false ? $default : $value;
}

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

// Configuración de la base de datos (toma los valores de .env; usa los de XAMPP local si no existen).
define('DB_HOST', env('DB_HOST', '127.0.0.1'));
define('DB_USER', env('DB_USER', 'root'));
define('DB_PASS', env('DB_PASS', ''));
define('DB_NAME', env('DB_NAME', 'workgroups_db'));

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

// Definir la URL base para los enlaces (subcarpeta en local, raíz del dominio en Hostinger).
define('APP_ROOT', dirname(__DIR__));
define('BASE_URL', env('APP_BASE_PATH', '/'));

// Cargar el esquema y crear tablas si hacen falta.
require_once __DIR__ . '/../app/database.php';
ensure_schema();

?>
