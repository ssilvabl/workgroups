<?php

// Controlador de autenticación: login, registro y cierre de sesión.
class AuthController {
    public function login() {
        // Procesa el formulario de login.
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
                $error = 'Solicitud no válida. Recarga e intenta de nuevo.';
                require_once __DIR__ . '/../views/auth/login.php';
                return;
            }

            $email = trim($_POST['email'] ?? '');
            $password = trim($_POST['password'] ?? '');

            $conn = get_db_connection();
            $stmt = $conn->prepare('SELECT id, nombre_empresa, nombre_completo, correo, password, rol, plan, estado, tema, empresa_id FROM usuarios WHERE correo = ? LIMIT 1');
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();

            // Si el usuario existe y la contraseña es correcta, inicia sesión.
            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $now = time();
                $_SESSION['usuario_id'] = (int) $user['id'];
                $_SESSION['usuario_nombre'] = $user['nombre_completo'];
                $_SESSION['nombre_empresa'] = $user['nombre_empresa'] ?? 'Empresa';
                $_SESSION['usuario_rol'] = $user['rol'];
                $_SESSION['empresa_id'] = $user['empresa_id'] ?? null;
                // Persistir tema en sesión para evitar consultas repetidas.
                $_SESSION['tema'] = $user['tema'] ?? 'claro';
                $_SESSION['session_started_at'] = $now;
                $_SESSION['session_regenerated_at'] = $now;
                $_SESSION['last_activity_at'] = $now;
                header('Location: ' . BASE_URL . '?page=inicio');
                exit;
            }

            $error = 'Credenciales inválidas';
        }

        require_once __DIR__ . '/../views/auth/login.php';
    }

    public function register() {
        // Procesa el formulario de registro.
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
                $error = 'Solicitud no válida. Recarga e intenta de nuevo.';
                require_once __DIR__ . '/../views/auth/register.php';
                return;
            }

            $nombre_empresa = trim($_POST['nombre_empresa'] ?? '');
            $nombre_completo = trim($_POST['nombre_completo'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = trim($_POST['password'] ?? '');
            $plan = trim($_POST['plan'] ?? 'inicio');

            if ($nombre_empresa !== '' && $nombre_completo !== '' && $email !== '' && $password !== '') {
                // Revisa si el correo ya está registrado.
                $conn = get_db_connection();

                $checkStmt = $conn->prepare('SELECT id FROM usuarios WHERE correo = ? LIMIT 1');
                $checkStmt->bind_param('s', $email);
                $checkStmt->execute();
                $checkResult = $checkStmt->get_result();

                if ($checkResult->num_rows > 0) {
                    $error = 'Ya existe una cuenta con ese correo.';
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare('INSERT INTO usuarios (nombre_empresa, nombre_completo, correo, password, rol, plan, estado) VALUES (?, ?, ?, ?, ?, ?, ?)');
                    $rol = 'empresa';
                    $estado = 'activo';
                    $stmt->bind_param('sssssss', $nombre_empresa, $nombre_completo, $email, $hash, $rol, $plan, $estado);

                    try {
                        // Guarda el usuario en la base de datos.
                        $stmt->execute();
                        $_SESSION['mensaje'] = 'Cuenta creada correctamente. Ya puedes iniciar sesión.';
                        header('Location: ' . BASE_URL . '?page=login');
                        exit;
                    } catch (mysqli_sql_exception $e) {
                        $error = 'No se pudo crear la cuenta. Intenta con otro correo.';
                    }
                }
            } else {
                $error = 'Completa todos los campos';
            }
        }

        require_once __DIR__ . '/../views/auth/register.php';
    }

    public function logout() {
        // Cierra la sesión del usuario.
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            redirect_to(BASE_URL . '?page=inicio');
        }

        require_valid_csrf_or_redirect($_POST['csrf_token'] ?? '', BASE_URL . '?page=inicio');

        session_unset();
        session_destroy();
        redirect_to(BASE_URL . '?page=inicio');
    }
}

?>
