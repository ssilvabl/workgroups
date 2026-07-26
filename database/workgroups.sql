-- Crear la base de datos
CREATE DATABASE IF NOT EXISTS workgroups_db;
USE workgroups_db;

-- Tabla de usuarios
CREATE TABLE usuarios (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre_empresa VARCHAR(100) NOT NULL,
    nombre_completo VARCHAR(100) NOT NULL,
    correo VARCHAR(100) UNIQUE NOT NULL,
    contraseña VARCHAR(255) NOT NULL,
    rol ENUM('administrador', 'empresa', 'colaborador') DEFAULT 'colaborador',
    plan ENUM('inicio', 'intermedio', 'avanzado', 'personalizado') DEFAULT 'inicio',
    empresa_id INT,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    estado ENUM('activo', 'inactivo') DEFAULT 'activo'
);

-- Tabla de empleados
CREATE TABLE empleados (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    departamento VARCHAR(100),
    rol VARCHAR(50),
    estado ENUM('Activo', 'Inactivo') DEFAULT 'Activo',
    empresa_id INT,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (empresa_id) REFERENCES usuarios(id)
);

-- Tabla de eventos
CREATE TABLE eventos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(150) NOT NULL,
    descripcion TEXT,
    fecha DATETIME NOT NULL,
    ubicacion VARCHAR(150),
    creado_por_id INT,
    creado_por_nombre VARCHAR(100),
    empresa_id INT,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (creado_por_id) REFERENCES usuarios(id),
    FOREIGN KEY (empresa_id) REFERENCES usuarios(id)
);

-- Tabla de documentos
CREATE TABLE documentos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(150) NOT NULL,
    area VARCHAR(100),
    ruta_archivo VARCHAR(255),
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    empresa_id INT,
    FOREIGN KEY (empresa_id) REFERENCES usuarios(id)
);

-- Tabla de mensajes
CREATE TABLE mensajes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    usuario_id INT NOT NULL,
    contenido TEXT NOT NULL,
    canal VARCHAR(100),
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);

-- Tabla de noticias
CREATE TABLE noticias (
    id INT PRIMARY KEY AUTO_INCREMENT,
    titulo VARCHAR(150) NOT NULL,
    contenido TEXT NOT NULL,
    autor_id INT,
    empresa_id INT,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (autor_id) REFERENCES usuarios(id),
    FOREIGN KEY (empresa_id) REFERENCES usuarios(id)
);

-- Tabla de permisos
CREATE TABLE permisos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL UNIQUE,
    descripcion TEXT
);

-- Tabla de roles_permisos
CREATE TABLE roles_permisos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    usuario_id INT,
    permiso_id INT,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    FOREIGN KEY (permiso_id) REFERENCES permisos(id)
);

-- Tabla de departamentos
CREATE TABLE departamentos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    descripcion TEXT,
    empresa_id INT,
    FOREIGN KEY (empresa_id) REFERENCES usuarios(id)
);

-- Insertar datos de ejemplo
INSERT INTO usuarios (nombre_empresa, nombre_completo, correo, contraseña, rol, plan, estado) 
VALUES ('Tech Company', 'Admin User', 'admin@techcompany.com', '$2y$10$YOixf5Q7S8eGIJRR8.oVGO.xU9qKT2r.SukUx67cTz5jyKxYJFh3e', 'administrador', 'avanzado', 'activo');

INSERT INTO empleados (nombre, departamento, rol, empresa_id) 
VALUES 
('Ana López', 'Marketing', 'Administrador', 1),
('Carlos Ramírez', 'TI', 'Empleado', 1);

INSERT INTO eventos (nombre, descripcion, fecha, ubicacion, creado_por_id, empresa_id) 
VALUES 
('Capacitación de Seguridad', 'Recuerden asistir a la capacitación de seguridad informática.', '2026-06-15 10:00:00', 'Sala Principal', 1, 1),
('Integración Empresarial', 'Evento de integración para todos los colaboradores.', '2026-06-22 15:00:00', 'Zona Social', 1, 1),
('Reunión General', 'Reunión general de la empresa con todos los departamentos.', '2026-06-30 09:00:00', 'Virtual', 1, 1);

INSERT INTO documentos (nombre, area, ruta_archivo, empresa_id) 
VALUES 
('Manual de convivencia.pdf', 'Recursos Humanos', '/docs/manual.pdf', 1),
('Políticas TI.pdf', 'Tecnología', '/docs/politicas.pdf', 1);

INSERT INTO departamentos (nombre, descripcion, empresa_id) 
VALUES 
('Marketing', 'Departamento de Marketing y Publicidad', 1),
('Tecnología e Información', 'Departamento de TI y Desarrollo', 1),
('Recursos Humanos', 'Gestión de Recursos Humanos', 1),
('Ventas', 'Departamento de Ventas', 1);
