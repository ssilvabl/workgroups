<?php

class DashboardController {
    
    private $conn;
    
    public function __construct() {
        global $conn;
        $this->conn = $conn;
        $this->verificarSesion();
    }
    
    private function verificarSesion() {
        if (!isset($_SESSION['usuario_id'])) {
            header('Location: ' . BASE_URL . '?page=login');
            exit;
        }
    }
    
    public function index() {
        $usuario_id = $_SESSION['usuario_id'];
        $usuario_rol = $_SESSION['usuario_rol'];
        
        // Obtener estadísticas según el rol
        if ($usuario_rol == 'administrador') {
            require_once '../app/views/dashboard/admin_dashboard.php';
        } elseif ($usuario_rol == 'empresa') {
            require_once '../app/views/dashboard/empresa_dashboard.php';
        } else {
            require_once '../app/views/dashboard/colaborador_dashboard.php';
        }
    }
}

?>
