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
