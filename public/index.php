<?php

session_start();

// Servir archivos estáticos
if (preg_match('/\.(jpg|jpeg|png|gif|css|js|svg|ico)$/', $_SERVER["REQUEST_URI"])) {
    return false; // Dejar que PHP sirva el archivo estático
}

require_once '../config/database.php';

// Enrutamiento simple
$request = isset($_GET['page']) ? $_GET['page'] : 'inicio';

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
        $controller->listar();
        break;
    
    case 'eventos':
        require_once '../app/controllers/EventoController.php';
        $controller = new EventoController();
        $controller->listar();
        break;
    
    case 'documentos':
        require_once '../app/controllers/DocumentoController.php';
        $controller = new DocumentoController();
        $controller->listar();
        break;
    
    case 'mensajes':
        require_once '../app/controllers/MensajeController.php';
        $controller = new MensajeController();
        $controller->index();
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
