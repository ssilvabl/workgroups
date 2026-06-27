<?php

// Front controller: recibe todas las peticiones del navegador
// y decide qué página o controlador debe ejecutarse.
session_start();

// Si la URL pide un archivo estático, no pasamos por el router.
if (preg_match('/\.(jpg|jpeg|png|gif|css|js|svg|ico)$/', $_SERVER["REQUEST_URI"])) {
    return false; // Dejar que PHP sirva el archivo estático
}

// Carga los datos de la base de datos y funciones comunes.
require_once '../config/database.php';
require_once '../app/helpers.php';

// Enrutamiento simple: con page y action decidimos qué controlador usar.
$request = isset($_GET['page']) ? $_GET['page'] : 'inicio';
$action = isset($_GET['action']) ? $_GET['action'] : 'index';

switch ($request) {
    case 'inicio':
        require_once '../app/controllers/HomeController.php';
        $controller = new HomeController();
        $controller->index();
        break;
    
    case 'login':
        require_once '../app/controllers/AuthController.php';
        $controller = new AuthController();
        $controller->login();
        break;
    
    case 'register':
        require_once '../app/controllers/AuthController.php';
        $controller = new AuthController();
        $controller->register();
        break;
    
    case 'dashboard':
        require_once '../app/controllers/DashboardController.php';
        $controller = new DashboardController();
        $controller->index();
        break;
    
    case 'empleados':
        require_once '../app/controllers/EmpleadoController.php';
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
        require_once '../app/controllers/EventoController.php';
        $controller = new EventoController();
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
    
    case 'documentos':
        require_once '../app/controllers/DocumentoController.php';
        $controller = new DocumentoController();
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
    
    case 'mensajes':
        require_once '../app/controllers/MensajeController.php';
        $controller = new MensajeController();
        if ($action === 'enviar') {
            $controller->enviar();
        } else {
            $controller->index();
        }
        break;

    case 'departamentos':
        require_once '../app/controllers/ModulosController.php';
        $controller = new ModulosController();
        $controller->departamentos();
        break;

    case 'publicaciones':
        require_once '../app/controllers/ModulosController.php';
        $controller = new ModulosController();
        $controller->publicaciones();
        break;

    case 'analiticas':
        require_once '../app/controllers/ModulosController.php';
        $controller = new ModulosController();
        $controller->analiticas();
        break;

    case 'configuracion':
        require_once '../app/controllers/ModulosController.php';
        $controller = new ModulosController();
        $controller->configuracion();
        break;
    
    case 'planes':
        require_once '../app/controllers/HomeController.php';
        $controller = new HomeController();
        $controller->planes();
        break;
    
    case 'contacto':
        require_once '../app/controllers/HomeController.php';
        $controller = new HomeController();
        $controller->contacto();
        break;
    
    case 'logout':
        require_once '../app/controllers/AuthController.php';
        $controller = new AuthController();
        $controller->logout();
        break;
    
    default:
        require_once '../app/controllers/HomeController.php';
        $controller = new HomeController();
        $controller->index();
        break;
}

?>
