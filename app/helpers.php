<?php

// Helpers de demo: datos simulados en sesión para pruebas rápidas.
// No son la fuente de verdad si la app ya usa MySQL.

function get_demo_users() {
    if (!isset($_SESSION['demo_users'])) {
        $_SESSION['demo_users'] = [
            [
                'id' => 1,
                'nombre_empresa' => 'Tech Company',
                'nombre_completo' => 'Admin Demo',
                'correo' => 'admin@techcompany.com',
                'contraseña' => password_hash('admin123', PASSWORD_DEFAULT),
                'rol' => 'administrador',
                'plan' => 'avanzado',
                'estado' => 'activo'
            ],
            [
                'id' => 2,
                'nombre_empresa' => 'Nova Labs',
                'nombre_completo' => 'Empresa Demo',
                'correo' => 'empresa@novalabs.com',
                'contraseña' => password_hash('empresa123', PASSWORD_DEFAULT),
                'rol' => 'empresa',
                'plan' => 'intermedio',
                'estado' => 'activo'
            ],
            [
                'id' => 3,
                'nombre_empresa' => 'WorkGroups',
                'nombre_completo' => 'Colaborador Demo',
                'correo' => 'colaborador@workgroups.com',
                'contraseña' => password_hash('colaborador123', PASSWORD_DEFAULT),
                'rol' => 'colaborador',
                'plan' => 'inicio',
                'estado' => 'activo'
            ]
        ];
    }

    return $_SESSION['demo_users'];
}

// Buscar un usuario demo por correo.
function find_demo_user_by_email($email) {
    foreach (get_demo_users() as $user) {
        if (strcasecmp($user['correo'], $email) === 0) {
            return $user;
        }
    }

    return null;
}

// Buscar un usuario demo por id.
function find_demo_user_by_id($id) {
    foreach (get_demo_users() as $user) {
        if ((int) $user['id'] === (int) $id) {
            return $user;
        }
    }

    return null;
}

function get_demo_employees() {
    if (!isset($_SESSION['demo_employees'])) {
        $_SESSION['demo_employees'] = [
            ['id' => 1, 'nombre' => 'Ana López', 'departamento' => 'Marketing', 'rol' => 'Administrador', 'estado' => 'Activo'],
            ['id' => 2, 'nombre' => 'Carlos Ramírez', 'departamento' => 'TI', 'rol' => 'Empleado', 'estado' => 'Activo'],
            ['id' => 3, 'nombre' => 'Laura Gómez', 'departamento' => 'RRHH', 'rol' => 'Empleado', 'estado' => 'Activo']
        ];
    }

    return $_SESSION['demo_employees'];
}

function get_demo_events() {
    if (!isset($_SESSION['demo_events'])) {
        $_SESSION['demo_events'] = [
            ['id' => 1, 'titulo' => 'Capacitación de Seguridad', 'descripcion' => 'Capacitación obligatoria', 'fecha' => '2026-06-15', 'ubicacion' => 'Sala Principal'],
            ['id' => 2, 'titulo' => 'Integración Empresarial', 'descripcion' => 'Evento de integración', 'fecha' => '2026-06-22', 'ubicacion' => 'Zona Social']
        ];
    }

    return $_SESSION['demo_events'];
}

// Devuelve documentos demo predefinidos.
function get_demo_documents() {
    if (!isset($_SESSION['demo_documents'])) {
        $_SESSION['demo_documents'] = [
            ['id' => 1, 'nombre' => 'Manual de convivencia.pdf', 'area' => 'Recursos Humanos', 'fecha' => '2026-05-12'],
            ['id' => 2, 'nombre' => 'Políticas TI.pdf', 'area' => 'Tecnología', 'fecha' => '2026-05-18']
        ];
    }

    return $_SESSION['demo_documents'];
}

// Devuelve mensajes demo predefinidos.
function get_demo_messages() {
    if (!isset($_SESSION['demo_messages'])) {
        $_SESSION['demo_messages'] = [
            ['id' => 1, 'usuario' => 'Juan Pérez', 'contenido' => '¿Quién asistirá a la capacitación de mañana?', 'canal' => 'General'],
            ['id' => 2, 'usuario' => 'Andrea Ruiz', 'contenido' => 'Yo asistiré de forma virtual.', 'canal' => 'General']
        ];
    }

    return $_SESSION['demo_messages'];
}

// Registra una actividad en la tabla actividades.
function log_activity($usuario_id, $usuario_nombre, $accion, $detalle = null) {
    try {
        $conn = get_db_connection();
        $stmt = $conn->prepare('INSERT INTO actividades (usuario_id, usuario_nombre, accion, detalle) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('isss', $usuario_id, $usuario_nombre, $accion, $detalle);
        $stmt->execute();
    } catch (Exception $e) {
        // No bloquear la aplicación si falla el log.
    }
}

function is_admin() {
    return (isset($_SESSION['usuario_rol']) && $_SESSION['usuario_rol'] === 'administrador');
}

function set_flash($page, $message) {
    $_SESSION['flash_page'] = $page;
    $_SESSION['flash_message'] = $message;
}

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">';
}

function verify_csrf_token($token) {
    return !empty($_SESSION['csrf_token']) && is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}

function redirect_to($url) {
    header('Location: ' . $url);
    exit;
}

function redirect_with_notice($url, $message, $flashPage = null) {
    if ($flashPage !== null && $flashPage !== '') {
        set_flash($flashPage, $message);
    } else {
        $_SESSION['mensaje'] = $message;
    }

    redirect_to($url);
}

function json_response($payload, $statusCode = 200) {
    http_response_code((int) $statusCode);
    header('Content-Type: application/json');
    echo json_encode($payload);
    exit;
}

function json_success($payload = [], $statusCode = 200) {
    if (!is_array($payload)) {
        $payload = ['data' => $payload];
    }

    if (!array_key_exists('success', $payload)) {
        $payload = ['success' => true] + $payload;
    }

    json_response($payload, $statusCode);
}

function json_error($message, $statusCode = 400, $payload = []) {
    if (!is_array($payload)) {
        $payload = [];
    }

    json_response(array_merge(['success' => false, 'error' => $message], $payload), $statusCode);
}

function require_post_csrf_or_json($token, $invalidMessage = 'Solicitud no válida') {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        json_error('Método no permitido', 405);
    }

    if (!verify_csrf_token((string) $token)) {
        json_error($invalidMessage, 403);
    }
}

function require_valid_csrf_or_redirect($token, $redirectUrl, $invalidMessage = 'Solicitud no válida.', $flashPage = null) {
    if (!verify_csrf_token((string) $token)) {
        redirect_with_notice($redirectUrl, $invalidMessage, $flashPage);
    }
}

function get_flash($page) {
    if (!empty($_SESSION['flash_page']) && !empty($_SESSION['flash_message']) && $_SESSION['flash_page'] === $page) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_page'], $_SESSION['flash_message']);
        return $message;
    }
    return null;
}

// Sanitiza una cadena para salida HTML y limita longitud.
function sanitize_text($text, $max = 1024) {
    $t = trim((string)$text);
    if ($max > 0) $t = mb_substr($t, 0, $max);
    return htmlspecialchars($t, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function is_ajax_request() {
    $requestedWith = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    return strcasecmp($requestedWith, 'XMLHttpRequest') === 0 || stripos($accept, 'application/json') !== false;
}

function is_secure_request() {
    return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
}

function apply_security_headers() {
    if (headers_sent()) {
        return;
    }

    header_remove('X-Powered-By');
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    if (is_secure_request()) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
}

function expire_authenticated_session($loginUrl = null) {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'] ?? '/', $params['domain'] ?? '', !empty($params['secure']), !empty($params['httponly']));
    }
    session_destroy();

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $_SESSION['mensaje'] = 'Tu sesión expiró por inactividad. Inicia sesión de nuevo.';

    if (is_ajax_request()) {
        json_error('Sesión expirada. Inicia sesión de nuevo.', 401, ['session_expired' => true]);
    }

    redirect_to($loginUrl ?: (BASE_URL . '?page=login'));
}

function refresh_authenticated_session($idleTimeout = 1800, $regenerateInterval = 600) {
    if (session_status() !== PHP_SESSION_ACTIVE || empty($_SESSION['usuario_id'])) {
        return;
    }

    $now = time();
    $lastActivity = (int) ($_SESSION['last_activity_at'] ?? 0);
    if ($lastActivity > 0 && ($now - $lastActivity) > $idleTimeout) {
        expire_authenticated_session(BASE_URL . '?page=login');
    }

    $lastRegenerated = (int) ($_SESSION['session_regenerated_at'] ?? 0);
    if ($lastRegenerated <= 0 || ($now - $lastRegenerated) >= $regenerateInterval) {
        session_regenerate_id(true);
        $_SESSION['session_regenerated_at'] = $now;
    }

    if (empty($_SESSION['session_started_at'])) {
        $_SESSION['session_started_at'] = $now;
    }
    $_SESSION['last_activity_at'] = $now;
}
