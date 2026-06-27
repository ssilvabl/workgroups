<?php

// Controlador de la parte pública del sitio: inicio, planes y contacto.
class HomeController {
    
    public function index() {
        // Muestra la página principal.
        require_once '../app/views/home/index.php';
    }
    
    public function planes() {
        // Muestra la página de planes.
        require_once '../app/views/home/planes.php';
    }
    
    public function contacto() {
        // Muestra el formulario o información de contacto.
        require_once '../app/views/home/contacto.php';
    }
}

?>
