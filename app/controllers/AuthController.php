<?php

// Controlador de autenticación: login, registro y cierre de sesión.
class AuthController {
    private function ensureUsersTableAvailable() {
        try {
            $conn = get_db_connection();
            if (!table_is_usable($conn, 'usuarios')) {
                ensure_schema();
            }

            if (!table_is_usable($conn, 'usuarios')) {
                safe_query($conn, "CREATE TABLE IF NOT EXISTS usuarios (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    nombre_empresa VARCHAR(150) NOT NULL,
                    nombre_completo VARCHAR(150) NOT NULL,
                    correo VARCHAR(150) NOT NULL UNIQUE,
                    password VARCHAR(255) NOT NULL,
                    rol VARCHAR(50) NOT NULL DEFAULT 'empresa',
                    plan VARCHAR(50) NOT NULL DEFAULT 'inicio',
                    estado VARCHAR(30) NOT NULL DEFAULT 'activo',
                    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                )");
            }

            return table_is_usable($conn, 'usuarios');
        } catch (Throwable $e) {
            return false;
        }
    }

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
            $remember = isset($_POST['remember_me']) && $_POST['remember_me'] == '1';

            if (!$this->ensureUsersTableAvailable()) {
                $error = 'La base de datos aún se está inicializando. Intenta nuevamente en unos segundos.';
                require_once __DIR__ . '/../views/auth/login.php';
                return;
            }

            $conn = get_db_connection();
            try {
                if (!table_is_usable($conn, 'usuarios')) {
                    ensure_schema();
                    $conn = get_db_connection();
                }

                $stmt = $conn->prepare('SELECT id, nombre_empresa, nombre_completo, correo, password, rol, plan, estado, tema, empresa_id FROM usuarios WHERE correo = ? LIMIT 1');
                if (!$stmt) {
                    throw new mysqli_sql_exception('No se pudo preparar la consulta de usuario.');
                }
                $stmt->bind_param('s', $email);
                $stmt->execute();
                $result = $stmt->get_result();
                $user = $result ? $result->fetch_assoc() : null;
            } catch (mysqli_sql_exception $e) {
                $error = 'No se pudo acceder a la base de datos. Reinicia MySQL e intenta nuevamente.';
                require_once __DIR__ . '/../views/auth/login.php';
                return;
            }

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $now = time();
                $_SESSION['usuario_id'] = (int) $user['id'];
                $_SESSION['usuario_nombre'] = $user['nombre_completo'];
                $_SESSION['nombre_empresa'] = $user['nombre_empresa'] ?? 'Empresa';
                $_SESSION['usuario_rol'] = $user['rol'];
                $_SESSION['empresa_id'] = $user['empresa_id'] ?? null;
                $_SESSION['tema'] = $user['tema'] ?? 'claro';
                $_SESSION['session_started_at'] = $now;
                $_SESSION['session_regenerated_at'] = $now;
                $_SESSION['last_activity_at'] = $now;

                ensure_user_chat_baselines($conn, (int) $user['id']);

                if ($remember) {
                    set_remember_cookie($user['correo'], $user['password']);
                } else {
                    clear_remember_cookie();
                }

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
                if (!$this->ensureUsersTableAvailable()) {
                    $error = 'La base de datos aún se está inicializando. Intenta nuevamente en unos segundos.';
                    require_once __DIR__ . '/../views/auth/register.php';
                    return;
                }

                // Revisa si el correo ya está registrado.
                $conn = get_db_connection();

                try {
                    $checkStmt = $conn->prepare('SELECT id FROM usuarios WHERE correo = ? LIMIT 1');
                    if (!$checkStmt) {
                        throw new mysqli_sql_exception('No se pudo preparar la validación del correo.');
                    }
                    $checkStmt->bind_param('s', $email);
                    $checkStmt->execute();
                    $checkResult = $checkStmt->get_result();
                } catch (mysqli_sql_exception $e) {
                    ensure_schema();
                    $conn = get_db_connection();
                    $checkStmt = $conn->prepare('SELECT id FROM usuarios WHERE correo = ? LIMIT 1');
                    if (!$checkStmt) {
                        $error = 'La base de datos aún se está inicializando. Intenta nuevamente en unos segundos.';
                        require_once __DIR__ . '/../views/auth/register.php';
                        return;
                    }
                    $checkStmt->bind_param('s', $email);
                    $checkStmt->execute();
                    $checkResult = $checkStmt->get_result();
                }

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

        clear_remember_cookie();
        session_unset();
        session_destroy();
        redirect_to(BASE_URL . '?page=inicio');
    }
}

?>
