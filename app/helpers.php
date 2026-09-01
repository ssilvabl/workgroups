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

function normalize_hex_color($value, $fallback = '#313640') {
    $value = trim((string) $value);
    if ($value === '') {
        return $fallback;
    }

    $value = ltrim($value, '#');
    if (preg_match('/^[0-9A-Fa-f]{3}$/', $value)) {
        $value = preg_replace('/(.)/', '$1$1', $value);
    }

    if (preg_match('/^[0-9A-Fa-f]{6}$/', $value)) {
        return '#' . strtoupper($value);
    }

    return $fallback;
}

function get_active_palette() {
    static $palette = null;
    if ($palette !== null) {
        return $palette;
    }

    $palette = [
        'primary_color' => '#313640',
        'secondary_color' => '#5B83A6',
        'accent_color' => '#8697A6',
        'light_bg' => '#BFBAB8',
        'surface_color' => '#F3F2F1',
        'text_color' => '#0D0D0D',
        'page_bg' => '#FFFFFF',
        'border_color' => '#8697A6',
    ];

    try {
        $conn = get_db_connection();
        $stmt = $conn->prepare('SELECT primary_color, secondary_color, accent_color, light_bg, surface_color, text_color, page_bg, border_color FROM site_palettes WHERE is_active = 1 ORDER BY id DESC LIMIT 1');
        if ($stmt) {
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            if ($row) {
                $palette = [
                    'primary_color' => normalize_hex_color($row['primary_color'] ?? '#313640', '#313640'),
                    'secondary_color' => normalize_hex_color($row['secondary_color'] ?? '#5B83A6', '#5B83A6'),
                    'accent_color' => normalize_hex_color($row['accent_color'] ?? '#8697A6', '#8697A6'),
                    'light_bg' => normalize_hex_color($row['light_bg'] ?? '#BFBAB8', '#BFBAB8'),
                    'surface_color' => normalize_hex_color($row['surface_color'] ?? '#F3F2F1', '#F3F2F1'),
                    'text_color' => normalize_hex_color($row['text_color'] ?? '#0D0D0D', '#0D0D0D'),
                    'page_bg' => normalize_hex_color($row['page_bg'] ?? '#FFFFFF', '#FFFFFF'),
                    'border_color' => normalize_hex_color($row['border_color'] ?? '#8697A6', '#8697A6'),
                ];
            }
        }
    } catch (Exception $e) {
        $palette = [
            'primary_color' => '#313640',
            'secondary_color' => '#5B83A6',
            'accent_color' => '#8697A6',
            'light_bg' => '#BFBAB8',
            'surface_color' => '#F3F2F1',
            'text_color' => '#0D0D0D',
            'page_bg' => '#FFFFFF',
            'border_color' => '#8697A6',
        ];
    }

    return $palette;
}

function ensure_user_chat_baselines($conn, $usuario_id) {
    $usuario_id = (int) $usuario_id;
    if ($usuario_id <= 0 || !$conn instanceof mysqli || !table_is_usable($conn, 'mensajes') || !table_is_usable($conn, 'chat_lecturas')) {
        return;
    }

    $generalResult = safe_query($conn, 'SELECT COALESCE(MAX(id), 0) AS total FROM mensajes WHERE chat_type = "general"');
    $generalMax = (int) ($generalResult ? ($generalResult->fetch_assoc()['total'] ?? 0) : 0);
    $generalType = 'general';
    $generalKey = 'general';

    $generalCheck = $conn->prepare('SELECT last_message_id FROM chat_lecturas WHERE usuario_id = ? AND chat_type = ? AND chat_key = ? LIMIT 1');
    if (!$generalCheck) {
        return;
    }
    $generalCheck->bind_param('iss', $usuario_id, $generalType, $generalKey);
    $generalCheck->execute();
    $generalRow = $generalCheck->get_result()->fetch_assoc();
    $generalCheck->close();

    if (!$generalRow) {
        $insert = $conn->prepare('INSERT INTO chat_lecturas (usuario_id, chat_type, chat_key, chat_id, last_message_id) VALUES (?, ?, ?, NULL, ?) ON DUPLICATE KEY UPDATE last_message_id = VALUES(last_message_id)');
        $insert->bind_param('issi', $usuario_id, $generalType, $generalKey, $generalMax);
        $insert->execute();
        $insert->close();
    } elseif ((int) ($generalRow['last_message_id'] ?? 0) <= 0) {
        $update = $conn->prepare('UPDATE chat_lecturas SET last_message_id = ?, last_read_at = CURRENT_TIMESTAMP WHERE usuario_id = ? AND chat_type = ? AND chat_key = ?');
        $update->bind_param('iiss', $generalMax, $usuario_id, $generalType, $generalKey);
        $update->execute();
        $update->close();
    }

    $groupStmt = table_is_usable($conn, 'grupos') ? safe_query($conn, 'SELECT id FROM grupos ORDER BY id ASC') : false;
    if ($groupStmt) {
        while ($groupRow = $groupStmt->fetch_assoc()) {
            $groupId = (int) ($groupRow['id'] ?? 0);
            $groupMaxResult = safe_query($conn, 'SELECT COALESCE(MAX(id), 0) AS total FROM mensajes WHERE chat_type = "group" AND chat_id = ' . $groupId);
            $groupMax = (int) ($groupMaxResult ? ($groupMaxResult->fetch_assoc()['total'] ?? 0) : 0);
            $groupType = 'group';
            $groupKey = 'group-' . $groupId;

            $check = $conn->prepare('SELECT last_message_id FROM chat_lecturas WHERE usuario_id = ? AND chat_type = ? AND chat_key = ? LIMIT 1');
            $check->bind_param('iss', $usuario_id, $groupType, $groupKey);
            $check->execute();
            $groupRowExists = $check->get_result()->fetch_assoc();
            $check->close();
            if (!$groupRowExists) {
                $ins = $conn->prepare('INSERT INTO chat_lecturas (usuario_id, chat_type, chat_key, chat_id, last_message_id) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE last_message_id = VALUES(last_message_id)');
                $ins->bind_param('issii', $usuario_id, $groupType, $groupKey, $groupId, $groupMax);
                $ins->execute();
                $ins->close();
            } elseif ((int) ($groupRowExists['last_message_id'] ?? 0) <= 0) {
                $upd = $conn->prepare('UPDATE chat_lecturas SET last_message_id = ?, last_read_at = CURRENT_TIMESTAMP WHERE usuario_id = ? AND chat_type = ? AND chat_key = ?');
                $upd->bind_param('iiss', $groupMax, $usuario_id, $groupType, $groupKey);
                $upd->execute();
                $upd->close();
            }
        }
    }
}

function get_section_last_seen_id($conn, $usuario_id, $section_name, $default_last_seen_id = 0) {
    $usuario_id = (int) $usuario_id;
    $section_name = trim((string) $section_name);
    $default_last_seen_id = max(0, (int) $default_last_seen_id);

    if ($usuario_id <= 0 || $section_name === '') {
        return $default_last_seen_id;
    }

    $stmt = $conn->prepare('SELECT last_seen_item_id FROM section_reads WHERE usuario_id = ? AND section_name = ? LIMIT 1');
    if (!$stmt) {
        return $default_last_seen_id;
    }

    $stmt->bind_param('is', $usuario_id, $section_name);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        $stmt = $conn->prepare('INSERT INTO section_reads (usuario_id, section_name, last_seen_item_id) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE last_seen_item_id = VALUES(last_seen_item_id), last_seen_at = CURRENT_TIMESTAMP');
        if ($stmt) {
            $stmt->bind_param('isi', $usuario_id, $section_name, $default_last_seen_id);
            $stmt->execute();
            $stmt->close();
        }

        return $default_last_seen_id;
    }

    return (int) ($row['last_seen_item_id'] ?? $default_last_seen_id);
}

function set_section_last_seen_id($conn, $usuario_id, $section_name, $last_seen_item_id) {
    $usuario_id = (int) $usuario_id;
    $section_name = trim((string) $section_name);
    $last_seen_item_id = max(0, (int) $last_seen_item_id);

    if ($usuario_id <= 0 || $section_name === '') {
        return false;
    }

    $stmt = $conn->prepare('INSERT INTO section_reads (usuario_id, section_name, last_seen_item_id) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE last_seen_item_id = VALUES(last_seen_item_id), last_seen_at = CURRENT_TIMESTAMP');
    if (!$stmt) {
        return false;
    }

    $stmt->bind_param('isi', $usuario_id, $section_name, $last_seen_item_id);
    $stmt->execute();
    $stmt->close();

    return true;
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
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }

    // Hostinger y otros hostings sirven HTTPS detrás de un proxy que reenvía por HTTP interno.
    return !empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https';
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

function remember_cookie_name() {
    return 'wg_remember_user';
}

function remember_cookie_secret() {
    return defined('REMEMBER_COOKIE_SECRET') ? REMEMBER_COOKIE_SECRET : 'wg-remember-secret';
}

function build_remember_token($email, $passwordHash) {
    $email = (string) $email;
    $passwordHash = (string) $passwordHash;
    return hash_hmac('sha256', $email . ':' . $passwordHash, remember_cookie_secret());
}

function set_remember_cookie($email, $passwordHash, $days = 30) {
    $email = (string) $email;
    $payload = base64_encode($email . ':' . build_remember_token($email, $passwordHash));
    $expires = time() + (int) $days * 86400;
    setcookie(remember_cookie_name(), $payload, [
        'expires' => $expires,
        'path' => '/',
        'secure' => is_secure_request(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function clear_remember_cookie() {
    setcookie(remember_cookie_name(), '', [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => is_secure_request(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    if (isset($_COOKIE[remember_cookie_name()])) {
        unset($_COOKIE[remember_cookie_name()]);
    }
}

function restore_remembered_session() {
    if (session_status() !== PHP_SESSION_ACTIVE || !empty($_SESSION['usuario_id'])) {
        return;
    }

    $cookieValue = $_COOKIE[remember_cookie_name()] ?? '';
    if ($cookieValue === '') {
        return;
    }

    $decoded = base64_decode($cookieValue, true);
    if ($decoded === false) {
        clear_remember_cookie();
        return;
    }

    [$email, $token] = array_pad(explode(':', $decoded, 2), 2, '');
    if ($email === '' || $token === '') {
        clear_remember_cookie();
        return;
    }

    try {
        $conn = get_db_connection();
        if (!table_exists($conn, 'usuarios')) {
            ensure_schema();
        }

        if (!table_exists($conn, 'usuarios')) {
            return;
        }

        $stmt = $conn->prepare('SELECT id, nombre_empresa, nombre_completo, correo, password, rol, plan, estado, tema, empresa_id FROM usuarios WHERE correo = ? LIMIT 1');
        if (!$stmt) {
            return;
        }

        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    } catch (Throwable $e) {
        clear_remember_cookie();
        return;
    }

    if (!$user || !hash_equals($token, build_remember_token($email, $user['password'] ?? ''))) {
        clear_remember_cookie();
        return;
    }

    session_regenerate_id(true);
    $_SESSION['usuario_id'] = (int) $user['id'];
    $_SESSION['usuario_nombre'] = $user['nombre_completo'];
    $_SESSION['nombre_empresa'] = $user['nombre_empresa'] ?? 'Empresa';
    $_SESSION['usuario_rol'] = $user['rol'];
    $_SESSION['empresa_id'] = $user['empresa_id'] ?? null;
    $_SESSION['tema'] = $user['tema'] ?? 'claro';
    $_SESSION['session_started_at'] = time();
    $_SESSION['session_regenerated_at'] = time();
    $_SESSION['last_activity_at'] = time();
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
    clear_remember_cookie();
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
