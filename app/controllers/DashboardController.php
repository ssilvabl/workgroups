<?php

// Controlador del dashboard. Decide qué vista mostrar según el tipo de usuario.
class DashboardController {
    public function __construct() {
        // Si no hay sesión iniciada, manda al login.
        if (!isset($_SESSION['usuario_id'])) {
            header('Location: ' . BASE_URL . '?page=login');
            exit;
        }
    }

    public function index() {
        // Trae el rol del usuario actual para mostrar el panel correcto.
        $conn = get_db_connection();
        $stmt = $conn->prepare('SELECT rol, nombre_completo FROM usuarios WHERE id = ?');
        $stmt->bind_param('i', $_SESSION['usuario_id']);
        $stmt->execute();
        $usuario = $stmt->get_result()->fetch_assoc();
        $usuario_rol = $usuario['rol'] ?? 'colaborador';

        // Carga la vista según el tipo de usuario.
        if ($usuario_rol === 'administrador') {
            require_once '../app/views/dashboard/admin_dashboard.php';
        } elseif ($usuario_rol === 'empresa') {
            require_once '../app/views/dashboard/empresa_dashboard.php';
        } else {
            require_once '../app/views/dashboard/colaborador_dashboard.php';
        }
    }
}

?>
