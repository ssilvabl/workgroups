<?php

// Funciones para crear la base de datos y las tablas si no existen.
// También agrega columnas nuevas cuando faltan en tablas viejas.

// Verifica si una tabla tiene una columna y la crea si no existe.
function ensure_column($conn, $table, $column, $definition) {
    $result = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
    if ($result && $result->num_rows === 0) {
        $conn->query("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
    }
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

    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        throw new Exception('No se pudo conectar a MySQL: ' . $conn->connect_error);
    }

    $conn->set_charset('utf8mb4');
    return $conn;
}

// Crea las tablas y los datos de prueba que usa la app.
function ensure_schema() {
    $conn = get_db_connection();

    // Tabla de usuarios del sistema.
    $conn->query("CREATE TABLE IF NOT EXISTS usuarios (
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

    $columnsResult = $conn->query("SHOW COLUMNS FROM usuarios");
    $columns = [];
    if ($columnsResult) {
        while ($row = $columnsResult->fetch_assoc()) {
            $columns[] = $row['Field'];
        }
    }

    // Asegura que la tabla usuarios tenga las columnas mínimas necesarias.
    if (!in_array('password', $columns, true) && in_array('contrasena', $columns, true)) {
        $conn->query("ALTER TABLE usuarios CHANGE contrasena password VARCHAR(255) NOT NULL");
    } elseif (!in_array('password', $columns, true)) {
        ensure_column($conn, 'usuarios', 'password', 'VARCHAR(255) NOT NULL DEFAULT ""');
    }

    ensure_column($conn, 'usuarios', 'estado', "VARCHAR(30) NOT NULL DEFAULT 'activo'");
    ensure_column($conn, 'usuarios', 'empresa_id', 'INT DEFAULT 1');

    // Tabla de empleados.
    $conn->query("CREATE TABLE IF NOT EXISTS empleados (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(150) NOT NULL,
        departamento VARCHAR(150) NOT NULL,
        rol VARCHAR(100) NOT NULL,
        estado VARCHAR(30) NOT NULL DEFAULT 'Activo',
        empresa_id INT DEFAULT 1,
        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Tabla de eventos.
    $conn->query("CREATE TABLE IF NOT EXISTS eventos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        titulo VARCHAR(200) NOT NULL,
        descripcion TEXT,
        fecha DATE NOT NULL,
        ubicacion VARCHAR(200) NOT NULL,
        empresa_id INT DEFAULT 1,
        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Tabla de documentos.
    $conn->query("CREATE TABLE IF NOT EXISTS documentos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(200) NOT NULL,
        area VARCHAR(150) NOT NULL,
        fecha VARCHAR(50) NOT NULL,
        empresa_id INT DEFAULT 1,
        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    ensure_column($conn, 'documentos', 'fecha', "VARCHAR(50) NOT NULL DEFAULT ''");
    ensure_column($conn, 'documentos', 'ruta_archivo', 'VARCHAR(255) DEFAULT NULL');

    // Tabla de mensajes para el chat interno.
    $conn->query("CREATE TABLE IF NOT EXISTS mensajes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        usuario VARCHAR(150) NOT NULL,
        contenido TEXT NOT NULL,
        canal VARCHAR(100) NOT NULL DEFAULT 'General',
        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    ensure_column($conn, 'mensajes', 'usuario', "VARCHAR(150) NOT NULL DEFAULT 'Usuario'");
    ensure_column($conn, 'mensajes', 'usuario_id', 'INT DEFAULT NULL');

    // Tabla de departamentos.
    $conn->query("CREATE TABLE IF NOT EXISTS departamentos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(150) NOT NULL,
        responsable VARCHAR(150) DEFAULT NULL,
        estado VARCHAR(50) NOT NULL DEFAULT 'Activo',
        empresa_id INT DEFAULT 1,
        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Tabla de publicaciones internas.
    $conn->query("CREATE TABLE IF NOT EXISTS publicaciones (
        id INT AUTO_INCREMENT PRIMARY KEY,
        titulo VARCHAR(200) NOT NULL,
        contenido TEXT NOT NULL,
        categoria VARCHAR(100) DEFAULT 'General',
        empresa_id INT DEFAULT 1,
        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    ensure_column($conn, 'usuarios', 'tema', "VARCHAR(50) NOT NULL DEFAULT 'claro'");
    ensure_column($conn, 'usuarios', 'notificaciones', 'TINYINT(1) NOT NULL DEFAULT 1');

    // Crea usuarios de ejemplo si todavía no existen.
    $adminPassword = password_hash('admin123', PASSWORD_DEFAULT);
    $empresaPassword = password_hash('empresa123', PASSWORD_DEFAULT);
    $colabPassword = password_hash('colaborador123', PASSWORD_DEFAULT);

    $conn->query("INSERT IGNORE INTO usuarios (id, nombre_empresa, nombre_completo, correo, password, rol, plan, estado) VALUES
        (1, 'Tech Company', 'Admin Demo', 'admin@techcompany.com', '$adminPassword', 'administrador', 'avanzado', 'activo'),
        (2, 'Nova Labs', 'Empresa Demo', 'empresa@novalabs.com', '$empresaPassword', 'empresa', 'intermedio', 'activo'),
        (3, 'WorkGroups', 'Colaborador Demo', 'colaborador@workgroups.com', '$colabPassword', 'colaborador', 'inicio', 'activo')");

    $conn->query("INSERT IGNORE INTO empleados (id, nombre, departamento, rol, estado, empresa_id) VALUES
        (1, 'Ana López', 'Marketing', 'Administrador', 'Activo', 1),
        (2, 'Carlos Ramírez', 'TI', 'Empleado', 'Activo', 1),
        (3, 'Laura Gómez', 'RRHH', 'Empleado', 'Activo', 1)");

    $conn->query("INSERT IGNORE INTO eventos (id, titulo, descripcion, fecha, ubicacion, empresa_id) VALUES
        (1, 'Capacitación de Seguridad', 'Capacitación obligatoria', '2026-06-15', 'Sala Principal', 1),
        (2, 'Integración Empresarial', 'Evento de integración', '2026-06-22', 'Zona Social', 1)");

    $conn->query("INSERT IGNORE INTO documentos (id, nombre, area, fecha, empresa_id) VALUES
        (1, 'Manual de convivencia.pdf', 'Recursos Humanos', '2026-05-12', 1),
        (2, 'Políticas TI.pdf', 'Tecnología', '2026-05-18', 1)");

    $conn->query("INSERT IGNORE INTO mensajes (id, usuario, contenido, canal) VALUES
        (1, 'Juan Pérez', '¿Quién asistirá a la capacitación de mañana?', 'General'),
        (2, 'Andrea Ruiz', 'Yo asistiré de forma virtual.', 'General')");
}
