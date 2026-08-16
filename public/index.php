<?php

// Front controller: recibe todas las peticiones del navegador
// y decide qué página o controlador debe ejecutarse.
// Si la URL pide un archivo estático, no pasamos por el router.
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
if (preg_match('/\.(jpg|jpeg|png|gif|css|js|svg|ico)$/', $requestUri)) {
    return false; // Dejar que PHP sirva el archivo estático
}

// Carga los datos de la base de datos y funciones comunes.
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/app/helpers.php';
if (file_exists(dirname(__DIR__) . '/vendor/autoload.php')) {
    require_once dirname(__DIR__) . '/vendor/autoload.php';
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

restore_remembered_session();
apply_security_headers();
refresh_authenticated_session();

// Enrutamiento simple: con page y action decidimos qué controlador usar.
$request = isset($_GET['page']) ? $_GET['page'] : 'inicio';
$action = isset($_GET['action']) ? $_GET['action'] : 'index';

switch ($request) {
    case 'inicio':
        require_once dirname(__DIR__) . '/app/controllers/HomeController.php';
        $controller = new HomeController();
        $controller->index();
        break;
    
    case 'login':
        require_once dirname(__DIR__) . '/app/controllers/AuthController.php';
        $controller = new AuthController();
        $controller->login();
        break;
    
    case 'dashboard':
        require_once dirname(__DIR__) . '/app/controllers/DashboardController.php';
        $controller = new DashboardController();
        $controller->index();
        break;
    
    case 'empleados':
        require_once dirname(__DIR__) . '/app/controllers/EmpleadoController.php';
        $controller = new EmpleadoController();
        if ($action === 'crear') {
            $controller->crear();
        } elseif ($action === 'editar') {
            $controller->editar();
        } elseif ($action === 'eliminar') {
            $controller->eliminar();
        } else {
            $controller->listar();
        }
        break;
    
    case 'eventos':
        require_once dirname(__DIR__) . '/app/controllers/EventoController.php';
        $controller = new EventoController();
        
        // Manejar AJAX
        if (isset($_GET['ajax'])) {
            $controller->index();
        } elseif ($action === 'crear' || ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'index')) {
            $controller->crear();
        } elseif ($action === 'editar') {
            $controller->editar();
        } elseif ($action === 'eliminar') {
            $controller->eliminar();
        } else {
            $controller->listar();
        }
        break;
    
    case 'documentos':
        require_once dirname(__DIR__) . '/app/controllers/DocumentoController.php';
        $controller = new DocumentoController();
        if (isset($_GET['ajax'])) {
            $controller->index();
        } elseif ($action === 'crear' || ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'index')) {
            $controller->crear();
        } elseif ($action === 'editar') {
            $controller->editar();
        } elseif ($action === 'eliminar') {
            $controller->eliminar();
        } elseif ($action === 'descargar') {
            $controller->descargar();
        } else {
            $controller->listar();
        }
        break;
    
    case 'mensajes':
        require_once dirname(__DIR__) . '/app/controllers/MensajeController.php';
        $controller = new MensajeController();
        if ($action === 'enviar') {
            $controller->enviar();
        } else {
            $controller->index();
        }
        break;

    case 'departamentos':
        require_once dirname(__DIR__) . '/app/controllers/ModulosController.php';
        $controller = new ModulosController();
        $controller->departamentos();
        break;

    case 'publicaciones':
        require_once dirname(__DIR__) . '/app/controllers/ModulosController.php';
        $controller = new ModulosController();
        $controller->publicaciones();
        break;

    case 'analiticas':
        require_once dirname(__DIR__) . '/app/controllers/ModulosController.php';
        $controller = new ModulosController();
        $controller->analiticas();
        break;

    case 'configuracion':
        require_once dirname(__DIR__) . '/app/controllers/ModulosController.php';
        $controller = new ModulosController();
        $controller->configuracion();
        break;

    case 'usuarios':
        require_once dirname(__DIR__) . '/app/controllers/ModulosController.php';
        $controller = new ModulosController();
        $controller->usuarios();
        break;


    case 'reportes':
        require_once dirname(__DIR__) . '/app/controllers/ModulosController.php';
        $controller = new ModulosController();
        $controller->reportes();
        break;

    
    case 'planes':
        require_once dirname(__DIR__) . '/app/controllers/HomeController.php';
        $controller = new HomeController();
        $controller->planes();
        break;
    
    case 'contacto':
        require_once dirname(__DIR__) . '/app/controllers/HomeController.php';
        $controller = new HomeController();
        $controller->contacto();
        break;

    case 'soporte':
        require_once dirname(__DIR__) . '/app/controllers/SupportController.php';
        $controller = new SupportController();
        $controller->soporte();
        break;

    case 'solicitudes':
        require_once dirname(__DIR__) . '/app/controllers/SupportController.php';
        $controller = new SupportController();
        $controller->solicitudes();
        break;
    
    case 'logout':
        require_once dirname(__DIR__) . '/app/controllers/AuthController.php';
        $controller = new AuthController();
        $controller->logout();
        break;
    
    default:
        require_once dirname(__DIR__) . '/app/controllers/HomeController.php';
        $controller = new HomeController();
        $controller->index();
        break;
}

?>
