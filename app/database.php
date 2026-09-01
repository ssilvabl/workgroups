<?php

// Funciones para crear la base de datos y las tablas si no existen.
// También agrega columnas nuevas cuando faltan en tablas viejas.

function normalize_sql_identifier($identifier) {
    $identifier = trim((string) $identifier);
    if ($identifier === '' || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $identifier)) {
        throw new InvalidArgumentException('Identificador SQL no válido.');
    }

    return $identifier;
}

function quote_sql_identifier($identifier) {
    return '`' . normalize_sql_identifier($identifier) . '`';
}

function safe_query($conn, $sql) {
    try {
        return $conn->query($sql);
    } catch (Throwable $e) {
        return false;
    }
}

// Verifica si una tabla tiene una columna y la crea si no existe.
function ensure_column($conn, $table, $column, $definition) {
    $tableName = normalize_sql_identifier($table);
    $columnName = normalize_sql_identifier($column);
    $definition = trim((string) $definition);
    if ($definition === '') {
        return;
    }

    try {
        if (!table_exists($conn, $tableName)) {
            return;
        }

        $stmt = $conn->prepare('SELECT COUNT(*) as total FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
        if (!$stmt) {
            return;
        }

        $stmt->bind_param('ss', $tableName, $columnName);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ((int) ($row['total'] ?? 0) === 0) {
            safe_query($conn, 'ALTER TABLE ' . quote_sql_identifier($tableName) . ' ADD COLUMN ' . quote_sql_identifier($columnName) . ' ' . $definition);
        }
    } catch (Throwable $e) {
        // Silenciar tablas dañadas o no accesibles; la app no debe morir al iniciar.
    }
}

// Retorna true si la tabla existe en la base de datos actual.
function table_exists($conn, $table) {
    try {
        $safeTable = normalize_sql_identifier($table);
    } catch (InvalidArgumentException $e) {
        return false;
    }

    $stmt = $conn->prepare('SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1');
    if (!$stmt) {
        return false;
    }

    $stmt->bind_param('s', $safeTable);
    $stmt->execute();
    $result = $stmt->get_result();
    $exists = $result && $result->num_rows > 0;
    $stmt->close();
    return $exists;
}

// Verifica que MySQL pueda abrir la tabla, no solo que exista en su diccionario.
function table_is_usable($conn, $table) {
    if (!table_exists($conn, $table)) {
        return false;
    }

    try {
        $safeTable = quote_sql_identifier($table);
        $result = $conn->query('SELECT 1 FROM ' . $safeTable . ' LIMIT 1');
        if ($result) {
            $result->free();
        }
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

// Retorna true si la tabla no tiene registros.
function is_table_empty($conn, $table) {
    try {
        $safeTable = normalize_sql_identifier($table);
    } catch (InvalidArgumentException $e) {
        return true;
    }

    if (!table_exists($conn, $safeTable)) {
        return true;
    }

    $res = safe_query($conn, 'SELECT COUNT(*) as total FROM ' . quote_sql_identifier($safeTable));
    if (!$res) {
        return true;
    }
    $row = $res->fetch_assoc();
    return ((int) ($row['total'] ?? 0)) === 0;
}

// Retorna una conexión compartida a MySQL.
function get_db_connection() {
    static $conn = null;

    if ($conn !== null) {
        return $conn;
    }

    global $globalConn;
    if (isset($globalConn) && $globalConn instanceof mysqli) {
        $conn = $globalConn;
        return $conn;
    }

    $conn = mysqli_init();
    // Evita que una conexión lenta/inalcanzable deje la petición colgada hasta el timeout del servidor web.
    $conn->options(MYSQLI_OPT_CONNECT_TIMEOUT, 5);
    try {
        $conn->real_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    } catch (mysqli_sql_exception $e) {
        $conn = null;
        throw new Exception('No se pudo conectar a MySQL: ' . $e->getMessage());
    }

    $conn->set_charset('utf8mb4');
    try {
        ensure_schema();
    } catch (Throwable $e) {
        // Si la comprobación del esquema falla, la app seguirá intentando reintentar en la siguiente consulta.
    }
    return $conn;
}

// Crea las tablas y los datos de prueba que usa la app.
// Sube este número cuando agregues tablas/columnas nuevas al bootstrap.
define('SCHEMA_VERSION', 2);

function ensure_schema() {
    $conn = get_db_connection();

    // Evita repetir todo el bootstrap (decenas de consultas) en cada petición cuando ya está al día.
    safe_query($conn, "CREATE TABLE IF NOT EXISTS schema_meta (id TINYINT PRIMARY KEY, version INT NOT NULL)");
    $versionResult = safe_query($conn, "SELECT version FROM schema_meta WHERE id = 1");
    $currentVersion = 0;
    if ($versionResult) {
        $versionRow = $versionResult->fetch_assoc();
        $currentVersion = (int) ($versionRow['version'] ?? 0);
    }
    if ($currentVersion >= SCHEMA_VERSION) {
        return;
    }

    // Tabla de usuarios del sistema.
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

    $columns = [];
    try {
        if (table_exists($conn, 'usuarios')) {
            $columnsResult = $conn->query("SHOW COLUMNS FROM usuarios");
            if ($columnsResult) {
                while ($row = $columnsResult->fetch_assoc()) {
                    $columns[] = $row['Field'];
                }
                $columnsResult->free();
            }
        }
    } catch (Throwable $e) {
        $columns = [];
    }

    // Asegura que la tabla usuarios tenga las columnas mínimas necesarias.
    if (!in_array('password', $columns, true) && in_array('contrasena', $columns, true)) {
        $conn->query("ALTER TABLE usuarios CHANGE contrasena password VARCHAR(255) NOT NULL");
    } elseif (!in_array('password', $columns, true)) {
        ensure_column($conn, 'usuarios', 'password', 'VARCHAR(255) NOT NULL DEFAULT ""');
    }

    ensure_column($conn, 'usuarios', 'estado', "VARCHAR(30) NOT NULL DEFAULT 'activo'");
    ensure_column($conn, 'usuarios', 'empresa_id', 'INT DEFAULT 1');
    ensure_column($conn, 'usuarios', 'departamento_id', 'INT DEFAULT NULL');

    // Tabla de empleados.
    safe_query($conn, "CREATE TABLE IF NOT EXISTS empleados (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(150) NOT NULL,
        departamento VARCHAR(150) NOT NULL,
        rol VARCHAR(100) NOT NULL,
        estado VARCHAR(30) NOT NULL DEFAULT 'Activo',
        empresa_id INT DEFAULT 1,
        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    ensure_column($conn, 'empleados', 'correo', 'VARCHAR(150) DEFAULT NULL');
    ensure_column($conn, 'empleados', 'usuario_id', 'INT DEFAULT NULL');
    ensure_column($conn, 'empleados', 'departamento_id', 'INT DEFAULT NULL');

    // Tabla de eventos.
    safe_query($conn, "CREATE TABLE IF NOT EXISTS eventos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(200) NOT NULL,
        descripcion TEXT,
        fecha DATETIME NOT NULL,
        ubicacion VARCHAR(200),
        empresa_id INT DEFAULT 1,
        creado_por_id INT DEFAULT NULL,
        creado_por_nombre VARCHAR(150) DEFAULT NULL,
        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    ensure_column($conn, 'eventos', 'creado_por_id', 'INT DEFAULT NULL');
    ensure_column($conn, 'eventos', 'creado_por_nombre', "VARCHAR(150) DEFAULT NULL");

    // Tabla de documentos.
    safe_query($conn, "CREATE TABLE IF NOT EXISTS documentos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(200) NOT NULL,
        area VARCHAR(150) NOT NULL,
        fecha VARCHAR(50) NOT NULL,
        contenido_html TEXT DEFAULT NULL,
        visibilidad VARCHAR(50) NOT NULL DEFAULT 'workgroup',
        empresa_id INT DEFAULT 1,
        creado_por_id INT DEFAULT NULL,
        creado_por_nombre VARCHAR(150) DEFAULT NULL,
        ruta_archivo VARCHAR(255) DEFAULT NULL,
        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    ensure_column($conn, 'documentos', 'fecha', "VARCHAR(50) NOT NULL DEFAULT ''");
    ensure_column($conn, 'documentos', 'contenido_html', 'TEXT DEFAULT NULL');
    ensure_column($conn, 'documentos', 'visibilidad', "VARCHAR(50) NOT NULL DEFAULT 'workgroup'");
    ensure_column($conn, 'documentos', 'ruta_archivo', 'VARCHAR(255) DEFAULT NULL');
    ensure_column($conn, 'documentos', 'creado_por_id', 'INT DEFAULT NULL');
    ensure_column($conn, 'documentos', 'creado_por_nombre', "VARCHAR(150) DEFAULT NULL");

    // Tabla de planes comerciales.
    safe_query($conn, "CREATE TABLE IF NOT EXISTS planes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(150) NOT NULL,
        precio VARCHAR(100) NOT NULL,
        colaboradores VARCHAR(200) NOT NULL,
        caracteristicas TEXT NOT NULL,
        cta_texto VARCHAR(150) NOT NULL DEFAULT 'Contactar Ventas',
        cta_url VARCHAR(500) NOT NULL,
        destacado TINYINT(1) NOT NULL DEFAULT 0,
        orden INT NOT NULL DEFAULT 0,
        activo TINYINT(1) NOT NULL DEFAULT 1,
        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    ensure_column($conn, 'planes', 'cta_texto', "VARCHAR(150) NOT NULL DEFAULT 'Contactar Ventas'");
    ensure_column($conn, 'planes', 'destacado', 'TINYINT(1) NOT NULL DEFAULT 0');
    ensure_column($conn, 'planes', 'orden', 'INT NOT NULL DEFAULT 0');
    ensure_column($conn, 'planes', 'activo', 'TINYINT(1) NOT NULL DEFAULT 1');

    // Tabla de mensajes para el chat interno.
    safe_query($conn, "CREATE TABLE IF NOT EXISTS mensajes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        usuario VARCHAR(150) NOT NULL,
        usuario_id INT DEFAULT NULL,
        contenido TEXT NOT NULL,
        canal VARCHAR(100) NOT NULL DEFAULT 'General',
        chat_type VARCHAR(50) NOT NULL DEFAULT 'general',
        chat_id INT DEFAULT NULL,
        destinatario_id INT DEFAULT NULL,
        chat_key VARCHAR(255) DEFAULT NULL,
        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    ensure_column($conn, 'mensajes', 'usuario', "VARCHAR(150) NOT NULL DEFAULT 'Usuario'");
    ensure_column($conn, 'mensajes', 'usuario_id', 'INT DEFAULT NULL');
    ensure_column($conn, 'mensajes', 'chat_type', "VARCHAR(50) NOT NULL DEFAULT 'general'");
    ensure_column($conn, 'mensajes', 'chat_id', 'INT DEFAULT NULL');
    ensure_column($conn, 'mensajes', 'destinatario_id', 'INT DEFAULT NULL');
    ensure_column($conn, 'mensajes', 'chat_key', 'VARCHAR(255) DEFAULT NULL');

    // Tabla para registrar la última lectura por usuario y chat.
    safe_query($conn, "CREATE TABLE IF NOT EXISTS chat_lecturas (
        id INT AUTO_INCREMENT PRIMARY KEY,
        usuario_id INT NOT NULL,
        chat_type VARCHAR(20) NOT NULL,
        chat_key VARCHAR(255) NOT NULL,
        chat_id INT DEFAULT NULL,
        last_message_id INT NOT NULL DEFAULT 0,
        last_read_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");

    if (table_exists($conn, 'chat_lecturas')) {
        safe_query($conn, "ALTER TABLE chat_lecturas MODIFY chat_key VARCHAR(255) NOT NULL");

        $indexCheck = safe_query($conn, "SHOW INDEX FROM chat_lecturas WHERE Key_name = 'uq_chat_lectura'");
        $hasChatLecturaIndex = $indexCheck && $indexCheck->num_rows > 0;
        if ($indexCheck) {
            $indexCheck->free();
        }

        if ($hasChatLecturaIndex) {
            safe_query($conn, "ALTER TABLE chat_lecturas DROP INDEX uq_chat_lectura");
        }

        safe_query($conn, "DELETE c1 FROM chat_lecturas c1 INNER JOIN chat_lecturas c2 ON c1.usuario_id = c2.usuario_id AND c1.chat_type = c2.chat_type AND c1.chat_key = c2.chat_key AND c1.id < c2.id");

        $indexCheckFinal = safe_query($conn, "SHOW INDEX FROM chat_lecturas WHERE Key_name = 'uq_chat_lectura'");
        $needsChatLecturaUniqueIndex = !$indexCheckFinal || $indexCheckFinal->num_rows === 0;
        if ($indexCheckFinal) {
            $indexCheckFinal->free();
        }

        if ($needsChatLecturaUniqueIndex) {
            safe_query($conn, "ALTER TABLE chat_lecturas ADD UNIQUE KEY uq_chat_lectura (usuario_id, chat_type, chat_key)");
        }
    }

    // Preferencias de notificaciones por chat.
    safe_query($conn, "CREATE TABLE IF NOT EXISTS chat_notificaciones (
        id INT AUTO_INCREMENT PRIMARY KEY,
        usuario_id INT NOT NULL,
        chat_type VARCHAR(20) NOT NULL,
        chat_key VARCHAR(255) NOT NULL,
        enabled TINYINT(1) NOT NULL DEFAULT 1,
        last_toggle_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_chat_notificacion (usuario_id, chat_type, chat_key)
    )");

    // Tabla de grupos de chat.
    safe_query($conn, "CREATE TABLE IF NOT EXISTS grupos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(150) NOT NULL,
        descripcion TEXT DEFAULT NULL,
        creado_por_id INT DEFAULT NULL,
        creado_por_nombre VARCHAR(150) DEFAULT NULL,
        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Tabla de miembros de grupos.
    safe_query($conn, "CREATE TABLE IF NOT EXISTS grupo_miembros (
        id INT AUTO_INCREMENT PRIMARY KEY,
        grupo_id INT NOT NULL,
        usuario_id INT NOT NULL
    )");

    // Tabla de solicitudes/tickets.
    safe_query($conn, "CREATE TABLE IF NOT EXISTS solicitudes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        origen_id INT NOT NULL,
        origen_nombre VARCHAR(150) NOT NULL,
        origen_rol VARCHAR(50) NOT NULL,
        destino_id INT DEFAULT NULL,
        destino_nombre VARCHAR(150) DEFAULT NULL,
        destino_rol VARCHAR(50) DEFAULT NULL,
        asunto VARCHAR(200) NOT NULL,
        descripcion TEXT NOT NULL,
        observaciones TEXT DEFAULT NULL,
        estado VARCHAR(50) NOT NULL DEFAULT 'Pendiente',
        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    if (table_exists($conn, 'solicitudes')) {
        ensure_column($conn, 'solicitudes', 'observaciones', 'TEXT DEFAULT NULL');
        safe_query($conn, "ALTER TABLE solicitudes MODIFY estado VARCHAR(50) NOT NULL DEFAULT 'Pendiente'");
    }

    safe_query($conn, "CREATE TABLE IF NOT EXISTS contactos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(150) NOT NULL,
        correo VARCHAR(150) NOT NULL,
        mensaje TEXT NOT NULL,
        estado VARCHAR(30) NOT NULL DEFAULT 'Pendiente',
        observaciones TEXT DEFAULT NULL,
        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
    ensure_column($conn, 'contactos', 'observaciones', 'TEXT DEFAULT NULL');
    ensure_column($conn, 'contactos', 'fecha_actualizacion', 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP');

    // Tabla de departamentos.
    safe_query($conn, "CREATE TABLE IF NOT EXISTS departamentos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(150) NOT NULL,
        responsable VARCHAR(150) DEFAULT NULL,
        estado VARCHAR(50) NOT NULL DEFAULT 'Activo',
        empresa_id INT DEFAULT 1,
        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Tabla de roles personalizados por empresa.
    safe_query($conn, "CREATE TABLE IF NOT EXISTS empresa_roles (
        id INT AUTO_INCREMENT PRIMARY KEY,
        empresa_id INT NOT NULL,
        nombre VARCHAR(120) NOT NULL,
        descripcion VARCHAR(255) DEFAULT NULL,
        estado VARCHAR(20) NOT NULL DEFAULT 'Activo',
        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_empresa_rol (empresa_id, nombre)
    )");

    // Tabla de publicaciones internas.
    safe_query($conn, "CREATE TABLE IF NOT EXISTS publicaciones (
        id INT AUTO_INCREMENT PRIMARY KEY,
        titulo VARCHAR(200) NOT NULL,
        contenido TEXT NOT NULL,
        categoria VARCHAR(100) DEFAULT 'General',
        empresa_id INT DEFAULT 1,
        creado_por_id INT DEFAULT NULL,
        creado_por_nombre VARCHAR(150) DEFAULT NULL,
        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    ensure_column($conn, 'publicaciones', 'creado_por_id', 'INT DEFAULT NULL');
    ensure_column($conn, 'publicaciones', 'creado_por_nombre', "VARCHAR(150) DEFAULT NULL");

    // Estado de lectura por secciones del home.
    safe_query($conn, "CREATE TABLE IF NOT EXISTS section_reads (
        id INT AUTO_INCREMENT PRIMARY KEY,
        usuario_id INT NOT NULL,
        section_name VARCHAR(50) NOT NULL,
        last_seen_item_id INT NOT NULL DEFAULT 0,
        last_seen_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_section_read (usuario_id, section_name)
    )");

    // Paletas globales de colores configurables por el administrador.
    safe_query($conn, "CREATE TABLE IF NOT EXISTS site_palettes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(100) NOT NULL DEFAULT 'Principal',
        primary_color VARCHAR(20) NOT NULL DEFAULT '#313640',
        secondary_color VARCHAR(20) NOT NULL DEFAULT '#5B83A6',
        accent_color VARCHAR(20) NOT NULL DEFAULT '#8697A6',
        light_bg VARCHAR(20) NOT NULL DEFAULT '#BFBAB8',
        surface_color VARCHAR(20) NOT NULL DEFAULT '#F3F2F1',
        text_color VARCHAR(20) NOT NULL DEFAULT '#0D0D0D',
        page_bg VARCHAR(20) NOT NULL DEFAULT '#FFFFFF',
        border_color VARCHAR(20) NOT NULL DEFAULT '#8697A6',
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_site_palette_active (is_active)
    )");

    safe_query($conn, "INSERT IGNORE INTO site_palettes (id, nombre, primary_color, secondary_color, accent_color, light_bg, surface_color, text_color, page_bg, border_color, is_active) VALUES
        (1, 'Principal', '#313640', '#5B83A6', '#8697A6', '#BFBAB8', '#F3F2F1', '#0D0D0D', '#FFFFFF', '#8697A6', 1)");

    ensure_column($conn, 'usuarios', 'tema', "VARCHAR(50) NOT NULL DEFAULT 'claro'");
    ensure_column($conn, 'usuarios', 'notificaciones', 'TINYINT(1) NOT NULL DEFAULT 1');

    // Tabla de actividades para auditoría y feed de actividad reciente.
    safe_query($conn, "CREATE TABLE IF NOT EXISTS actividades (
        id INT AUTO_INCREMENT PRIMARY KEY,
        usuario_id INT DEFAULT NULL,
        usuario_nombre VARCHAR(150) DEFAULT NULL,
        accion VARCHAR(150) NOT NULL,
        detalle TEXT,
        fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Crea usuarios de ejemplo si todavía no existen.
    $adminPassword = password_hash('admin123', PASSWORD_DEFAULT);
    $empresaPassword = password_hash('empresa123', PASSWORD_DEFAULT);
    $colabPassword = password_hash('colaborador123', PASSWORD_DEFAULT);

    if (table_exists($conn, 'usuarios')) {
        safe_query($conn, "INSERT IGNORE INTO usuarios (id, nombre_empresa, nombre_completo, correo, password, rol, plan, estado) VALUES
            (1, 'Tech Company', 'Admin Demo', 'admin@techcompany.com', '$adminPassword', 'administrador', 'avanzado', 'activo'),
            (2, 'Nova Labs', 'Empresa Demo', 'empresa@novalabs.com', '$empresaPassword', 'empresa', 'intermedio', 'activo'),
            (3, 'WorkGroups', 'Colaborador Demo', 'colaborador@workgroups.com', '$colabPassword', 'colaborador', 'inicio', 'activo')");

        safe_query($conn, "UPDATE usuarios SET empresa_id = 1 WHERE id = 1 AND empresa_id IS NULL");
        safe_query($conn, "UPDATE usuarios SET empresa_id = 2 WHERE id = 2 AND empresa_id IS NULL");
        safe_query($conn, "UPDATE usuarios SET empresa_id = 2 WHERE id = 3 AND empresa_id IS NULL");
    }

    if (table_exists($conn, 'empleados')) {
        if (is_table_empty($conn, 'empleados')) {
            safe_query($conn, "INSERT INTO empleados (id, nombre, departamento, rol, estado, empresa_id) VALUES
                (1, 'Ana López', 'Marketing', 'Administrador', 'Activo', 1),
                (2, 'Carlos Ramírez', 'TI', 'Empleado', 'Activo', 1),
                (3, 'Laura Gómez', 'RRHH', 'Empleado', 'Activo', 1)");
        }

        safe_query($conn, "UPDATE empleados SET departamento_id = 1 WHERE empresa_id = 1 AND departamento = 'Marketing' AND departamento_id IS NULL");
        safe_query($conn, "UPDATE empleados SET departamento_id = 2 WHERE empresa_id = 1 AND departamento = 'TI' AND departamento_id IS NULL");
        safe_query($conn, "UPDATE empleados SET departamento_id = 3 WHERE empresa_id = 1 AND departamento = 'RRHH' AND departamento_id IS NULL");
    }

    if (table_exists($conn, 'eventos')) {
        safe_query($conn, "INSERT IGNORE INTO eventos (id, nombre, descripcion, fecha, ubicacion, empresa_id, creado_por_id, creado_por_nombre) VALUES
            (1, 'Capacitación de Seguridad', 'Capacitación obligatoria', '2026-06-15 10:00:00', 'Sala Principal', 1, 1, 'Admin Demo'),
            (2, 'Integración Empresarial', 'Evento de integración', '2026-06-22 15:00:00', 'Zona Social', 1, 1, 'Admin Demo')");
    }

    if (table_exists($conn, 'documentos')) {
        safe_query($conn, "INSERT IGNORE INTO documentos (id, nombre, area, fecha, empresa_id, creado_por_id, creado_por_nombre, ruta_archivo) VALUES
            (1, 'Manual de convivencia.pdf', 'Recursos Humanos', '2026-05-12', 1, 2, 'Empresa Demo', NULL),
            (2, 'Políticas TI.pdf', 'Tecnología', '2026-05-18', 1, 1, 'Admin Demo', NULL)");
    }

    if (table_exists($conn, 'mensajes')) {
        safe_query($conn, "INSERT IGNORE INTO mensajes (id, usuario, usuario_id, contenido, canal, chat_type, chat_id) VALUES
            (1, 'Juan Pérez', 3, '¿Quién asistirá a la capacitación de mañana?', 'General', 'general', NULL),
            (2, 'Andrea Ruiz', 3, 'Yo asistiré de forma virtual.', 'General', 'general', NULL)");
    }

    if (table_exists($conn, 'chat_lecturas')) {
        safe_query($conn, "INSERT IGNORE INTO chat_lecturas (id, usuario_id, chat_type, chat_key, chat_id, last_message_id) VALUES
            (1, 1, 'general', 'general', NULL, 0),
            (2, 2, 'general', 'general', NULL, 0),
            (3, 3, 'general', 'general', NULL, 0)");
    }

    if (table_exists($conn, 'planes')) {
        safe_query($conn, "INSERT IGNORE INTO planes (id, nombre, precio, colaboradores, caracteristicas, cta_texto, cta_url, destacado, orden, activo) VALUES
            (1, 'Inicio', '$49.000', '5 - 20 colaboradores', 'Gestión básica de empleados\nHasta 100 documentos\nMensajería interna\nEventos ilimitados', 'Contactar Ventas', 'https://wa.me/573127266929?text=Hola,%20estoy%20interesado%20en%20el%20plan%20Inicio', 0, 1, 1),
            (2, 'Intermedio', '$149.000', '21 - 100 colaboradores', 'Gestión avanzada de empleados\nHasta 500 documentos\nCanales de mensajería\nAnalytics básico\nSoporte por email', 'Contactar Ventas', 'https://wa.me/573127266929?text=Hola,%20estoy%20interesado%20en%20el%20plan%20Intermedio', 0, 2, 1),
            (3, 'Avanzado', '$499.000', '101 - 1000 colaboradores', 'Gestión completa de empleados\nAlmacenamiento ilimitado\nTodos los canales de comunicación\nAnalytics avanzado\nSoporte prioritario\nIntegraciones personalizadas', 'Contactar Ventas', 'https://wa.me/573127266929?text=Hola,%20estoy%20interesado%20en%20el%20plan%20Avanzado', 0, 3, 1),
            (4, 'Personalizado', 'Contactar', 'Más de 1000 colaboradores', 'Solución completamente personalizada\nSoporte 24/7 dedicado\nImplementación y capacitación\nSLA personalizado', 'Contactar Ventas', 'https://wa.me/573127266929?text=Hola,%20estoy%20interesado%20en%20un%20plan%20Personalizado', 1, 4, 1)");
    }

    if (table_exists($conn, 'empresa_roles')) {
        safe_query($conn, "INSERT IGNORE INTO empresa_roles (empresa_id, nombre, descripcion, estado) VALUES
            (2, 'Operaciones', 'Rol operativo general', 'Activo'),
            (2, 'Comercial', 'Rol de apoyo comercial', 'Activo')");
    }

    safe_query($conn, "INSERT INTO schema_meta (id, version) VALUES (1, " . SCHEMA_VERSION . ") ON DUPLICATE KEY UPDATE version = VALUES(version)");
}
