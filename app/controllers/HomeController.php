<?php

class HomeController {
    
    public function index() {
        require_once '../app/views/home/index.php';
    }
    
    public function planes() {
        require_once '../app/views/home/planes.php';
    }
    
    public function contacto() {
        require_once '../app/views/home/contacto.php';
    }
}

?>
