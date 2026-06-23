<?php

class AuthController {
    
    private $conn;
    
    public function __construct() {
        global $conn;
        $this->conn = $conn;
    }
    
    public function login() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $email = $_POST['email'];
            $password = $_POST['password'];
            
            // Verificar credenciales
            $sql = "SELECT * FROM usuarios WHERE correo = '$email'";
            $result = $this->conn->query($sql);
            
            if ($result->num_rows > 0) {
                $user = $result->fetch_assoc();
                if (password_verify($password, $user['contraseña'])) {
                    $_SESSION['usuario_id'] = $user['id'];
                    $_SESSION['usuario_nombre'] = $user['nombre_completo'];
                    $_SESSION['usuario_rol'] = $user['rol'];
                    header('Location: ' . BASE_URL . '?page=dashboard');
                    exit;
                }
            }
            $error = "Credenciales inválidas";
        }
        require_once '../app/views/auth/login.php';
    }
    
    public function register() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $nombre_empresa = $_POST['nombre_empresa'];
            $nombre_completo = $_POST['nombre_completo'];
            $email = $_POST['email'];
            $contraseña = password_hash($_POST['contraseña'], PASSWORD_BCRYPT);
            $plan = $_POST['plan'];
            
            $sql = "INSERT INTO usuarios (nombre_empresa, nombre_completo, correo, contraseña, rol, plan, fecha_registro) 
                    VALUES ('$nombre_empresa', '$nombre_completo', '$email', '$contraseña', 'administrador', '$plan', NOW())";
            
            if ($this->conn->query($sql) === TRUE) {
                $_SESSION['mensaje'] = "Cuenta creada exitosamente. Por favor inicia sesión.";
                header('Location: ' . BASE_URL . '?page=login');
                exit;
            } else {
                $error = "Error al crear la cuenta: " . $this->conn->error;
            }
        }
        require_once '../app/views/auth/register.php';
    }
    
    public function logout() {
        session_destroy();
        header('Location: ' . BASE_URL . '?page=inicio');
        exit;
    }
}

?>
