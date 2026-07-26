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
            // Admin: panel con secciones dinámicas de gestión global.
            $adminSection = trim($_GET['section'] ?? 'panel');
            $allowedSections = ['panel', 'reportes', 'solicitudes', 'configuracion'];
            if (!in_array($adminSection, $allowedSections, true)) {
                $adminSection = 'panel';
            }

            if ($_SERVER['REQUEST_METHOD'] === 'POST' && $adminSection === 'configuracion') {
                $this->handleAdminConfiguracionPost($conn);
                header('Location: ' . BASE_URL . '?page=dashboard&section=configuracion');
                exit;
            }

            if ($_SERVER['REQUEST_METHOD'] === 'POST' && $adminSection === 'solicitudes') {
                $this->handleAdminSolicitudesPost($conn);
                header('Location: ' . BASE_URL . '?page=dashboard&section=solicitudes');
                exit;
            }

            $adminData = $this->loadAdminSectionData($conn, $adminSection);
            extract($adminData);

            if (isset($_GET['ajax']) && $_GET['ajax'] === 'section') {
                require __DIR__ . '/../views/dashboard/admin_sections.php';
                exit;
            }

            require_once __DIR__ . '/../views/dashboard/admin_dashboard.php';
        } elseif ($usuario_rol === 'empresa') {
            // Empresa: dashboard dinámico de operaciones de su organización.
            $empresaSection = trim($_GET['section'] ?? 'inicio');
            $allowedSections = ['inicio', 'empleados', 'reportes', 'solicitudes', 'configuracion'];
            if (!in_array($empresaSection, $allowedSections, true)) {
                $empresaSection = 'inicio';
            }

            $empresaId = $this->resolveEmpresaId();

            if ($_SERVER['REQUEST_METHOD'] === 'POST' && $empresaSection === 'empleados') {
                $this->handleEmpresaEmpleadosPost($conn, $empresaId);
                header('Location: ' . BASE_URL . '?page=dashboard&section=empleados');
                exit;
            }

            if ($_SERVER['REQUEST_METHOD'] === 'POST' && $empresaSection === 'solicitudes') {
                $scope = trim($_GET['scope'] ?? 'propias');
                if ($scope !== 'empleados') {
                    $scope = 'propias';
                }
                $this->handleEmpresaSolicitudesPost($conn, $empresaId);
                header('Location: ' . BASE_URL . '?page=dashboard&section=solicitudes&scope=' . urlencode($scope));
                exit;
            }

            if ($_SERVER['REQUEST_METHOD'] === 'POST' && $empresaSection === 'configuracion') {
                $this->handleEmpresaConfiguracionPost($conn);
                header('Location: ' . BASE_URL . '?page=dashboard&section=configuracion');
                exit;
            }

            $empresaData = $this->loadEmpresaSectionData($conn, $empresaSection, $empresaId);
            extract($empresaData);

            if (isset($_GET['ajax']) && $_GET['ajax'] === 'section') {
                require __DIR__ . '/../views/dashboard/empresa_sections.php';
                exit;
            }

            require_once __DIR__ . '/../views/dashboard/empresa_dashboard.php';
        } else {
            // Colaborador: solo ajustes personales y soporte propio.
            $colaboradorSection = trim($_GET['section'] ?? 'perfil');
            $allowedSections = ['perfil', 'soporte'];
            if (!in_array($colaboradorSection, $allowedSections, true)) {
                $colaboradorSection = 'perfil';
            }

            if ($_SERVER['REQUEST_METHOD'] === 'POST' && $colaboradorSection === 'perfil') {
                $this->handleColaboradorPerfilPost($conn);
                header('Location: ' . BASE_URL . '?page=dashboard&section=perfil');
                exit;
            }

            if ($_SERVER['REQUEST_METHOD'] === 'POST' && $colaboradorSection === 'soporte') {
                $this->handleColaboradorSoportePost($conn);
                header('Location: ' . BASE_URL . '?page=dashboard&section=soporte');
                exit;
            }

            $colaboradorData = $this->loadColaboradorSectionData($conn, $colaboradorSection);
            extract($colaboradorData);

            if (isset($_GET['ajax']) && $_GET['ajax'] === 'section') {
                require __DIR__ . '/../views/dashboard/colaborador_sections.php';
                exit;
            }

            require_once __DIR__ . '/../views/dashboard/colaborador_dashboard.php';
        }
    }

    private function resolveEmpresaId() {
        $empresaId = (int) ($_SESSION['empresa_id'] ?? 0);
        if ($empresaId > 0) {
            return $empresaId;
        }
        return (int) ($_SESSION['usuario_id'] ?? 1);
    }

    private function loadAdminSectionData($conn, $adminSection) {
        $data = [];
        if ($adminSection === 'panel') {
            $data['usuarios_activos'] = $conn->query("SELECT COUNT(*) as total FROM usuarios WHERE estado = 'activo'")->fetch_assoc()['total'];
            $data['publicaciones_mes'] = $conn->query("SELECT COUNT(*) as total FROM publicaciones WHERE MONTH(fecha_creacion) = MONTH(CURRENT_DATE()) AND YEAR(fecha_creacion) = YEAR(CURRENT_DATE())")->fetch_assoc()['total'];
            $data['eventos_programados'] = $conn->query("SELECT COUNT(*) as total FROM eventos WHERE fecha >= CURRENT_DATE()")->fetch_assoc()['total'];

            $actividades = [];
            $res = $conn->query('SELECT usuario_nombre, accion, detalle, fecha FROM actividades ORDER BY fecha DESC LIMIT 10');
            if ($res) {
                while ($r = $res->fetch_assoc()) { $actividades[] = $r; }
            }
            $data['actividades'] = $actividades;
            return $data;
        }

        if ($adminSection === 'reportes') {
            $data['usuarios_total'] = $conn->query('SELECT COUNT(*) as total FROM usuarios')->fetch_assoc()['total'];
            $data['usuarios_activos'] = $conn->query("SELECT COUNT(*) as total FROM usuarios WHERE estado = 'activo'")->fetch_assoc()['total'];
            $data['usuarios_inactivos'] = $conn->query("SELECT COUNT(*) as total FROM usuarios WHERE estado != 'activo'")->fetch_assoc()['total'];
            $data['usuarios_mes'] = $conn->query("SELECT COUNT(*) as total FROM usuarios WHERE MONTH(fecha_registro) = MONTH(CURRENT_DATE()) AND YEAR(fecha_registro)=YEAR(CURRENT_DATE())")->fetch_assoc()['total'];
            $data['eventos_total'] = $conn->query('SELECT COUNT(*) as total FROM eventos')->fetch_assoc()['total'];
            $tipos = [];
            $res = $conn->query('SELECT rol, COUNT(*) as total FROM usuarios GROUP BY rol');
            if ($res) {
                while ($r = $res->fetch_assoc()) { $tipos[] = $r; }
            }
            $data['tipos'] = $tipos;
            return $data;
        }

        if ($adminSection === 'solicitudes') {
            $solicitudes = [];
            $result = $conn->query("SELECT * FROM solicitudes WHERE origen_rol = 'empresa' ORDER BY fecha_creacion DESC");
            if ($result) {
                $solicitudes = $result->fetch_all(MYSQLI_ASSOC);
            }
            $data['solicitudes'] = $solicitudes;
            return $data;
        }

        if ($adminSection === 'configuracion') {
            $stmt = $conn->prepare('SELECT nombre_completo, correo, tema, notificaciones FROM usuarios WHERE id = ? LIMIT 1');
            $stmt->bind_param('i', $_SESSION['usuario_id']);
            $stmt->execute();
            $data['config'] = $stmt->get_result()->fetch_assoc();
            return $data;
        }

        return $data;
    }

    private function handleAdminConfiguracionPost($conn) {
        $nombre = trim($_POST['nombre_completo'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $newPassword = trim($_POST['new_password'] ?? '');
        $tema = trim($_POST['tema'] ?? 'claro');

        if ($nombre !== '' || $email !== '') {
            $fields = [];
            $types = '';
            $params = [];
            if ($nombre !== '') { $fields[] = 'nombre_completo = ?'; $types .= 's'; $params[] = $nombre; }
            if ($email !== '') { $fields[] = 'correo = ?'; $types .= 's'; $params[] = $email; }
            if (!empty($fields)) {
                $sql = 'UPDATE usuarios SET ' . implode(', ', $fields) . ' WHERE id = ?';
                $types .= 'i';
                $params[] = $_SESSION['usuario_id'];
                $stmt = $conn->prepare($sql);
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
            }
        }

        if ($newPassword !== '') {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $conn->prepare('UPDATE usuarios SET password = ? WHERE id = ?');
            $stmt->bind_param('si', $hash, $_SESSION['usuario_id']);
            $stmt->execute();
        }

        $stmt = $conn->prepare('UPDATE usuarios SET tema = ? WHERE id = ?');
        $stmt->bind_param('si', $tema, $_SESSION['usuario_id']);
        $stmt->execute();

        $_SESSION['tema'] = $tema;
        $_SESSION['mensaje'] = 'Configuracion guardada correctamente.';
    }

    private function handleAdminSolicitudesPost($conn) {
        $action = trim($_POST['action'] ?? '');
        $solicitud_id = (int) ($_POST['solicitud_id'] ?? 0);
        if ($action !== 'update_estado' || $solicitud_id <= 0) {
            return;
        }

        $nuevo_estado = trim($_POST['estado'] ?? 'Pendiente');
        $allowed = ['Pendiente', 'En revisión', 'Completada'];
        if (!in_array($nuevo_estado, $allowed, true)) {
            return;
        }

        $stmt = $conn->prepare('UPDATE solicitudes SET estado = ? WHERE id = ?');
        $stmt->bind_param('si', $nuevo_estado, $solicitud_id);
        $stmt->execute();
        $_SESSION['mensaje'] = 'Estado actualizado correctamente.';
    }

    private function loadEmpresaSectionData($conn, $empresaSection, $empresaId) {
        $data = [];

        if ($empresaSection === 'inicio') {
            $stmt = $conn->prepare('SELECT COUNT(*) as total FROM empleados WHERE empresa_id = ?');
            $stmt->bind_param('i', $empresaId);
            $stmt->execute();
            $data['empleados_total'] = (int) ($stmt->get_result()->fetch_assoc()['total'] ?? 0);

            $stmt = $conn->prepare('SELECT COUNT(*) as total FROM eventos WHERE empresa_id = ? AND fecha >= NOW()');
            $stmt->bind_param('i', $empresaId);
            $stmt->execute();
            $data['eventos_proximos'] = (int) ($stmt->get_result()->fetch_assoc()['total'] ?? 0);

            $stmt = $conn->prepare('SELECT COUNT(*) as total FROM documentos WHERE empresa_id = ?');
            $stmt->bind_param('i', $empresaId);
            $stmt->execute();
            $data['documentos_total'] = (int) ($stmt->get_result()->fetch_assoc()['total'] ?? 0);

            $stmt = $conn->prepare('SELECT COUNT(*) as total FROM solicitudes WHERE origen_id = ? AND estado = ?');
            $estadoPendiente = 'Pendiente';
            $stmt->bind_param('is', $_SESSION['usuario_id'], $estadoPendiente);
            $stmt->execute();
            $data['solicitudes_pendientes'] = (int) ($stmt->get_result()->fetch_assoc()['total'] ?? 0);

            $eventos = [];
            $stmt = $conn->prepare('SELECT nombre, fecha, ubicacion FROM eventos WHERE empresa_id = ? ORDER BY fecha ASC LIMIT 5');
            $stmt->bind_param('i', $empresaId);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($row = $res->fetch_assoc()) {
                $eventos[] = $row;
            }
            $data['eventos_lista'] = $eventos;

            $publicaciones = [];
            $stmt = $conn->prepare('SELECT titulo, creado_por_nombre, fecha_creacion FROM publicaciones WHERE empresa_id = ? ORDER BY fecha_creacion DESC LIMIT 5');
            $stmt->bind_param('i', $empresaId);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($row = $res->fetch_assoc()) {
                $publicaciones[] = $row;
            }
            $data['publicaciones_lista'] = $publicaciones;

            return $data;
        }

        if ($empresaSection === 'empleados') {
            $empleados = [];
            $stmt = $conn->prepare('SELECT id, nombre, departamento, rol, estado, correo, usuario_id, fecha_creacion FROM empleados WHERE empresa_id = ? ORDER BY id DESC');
            $stmt->bind_param('i', $empresaId);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($row = $res->fetch_assoc()) {
                $empleados[] = $row;
            }
            $data['empleados'] = $empleados;
            $data['empleado_creado_resumen'] = $_SESSION['empleado_creado_resumen'] ?? null;
            if (isset($_SESSION['empleado_creado_resumen'])) {
                unset($_SESSION['empleado_creado_resumen']);
            }
            $data['empleado_password_resumen'] = $_SESSION['empleado_password_resumen'] ?? null;
            if (isset($_SESSION['empleado_password_resumen'])) {
                unset($_SESSION['empleado_password_resumen']);
            }
            return $data;
        }

        if ($empresaSection === 'reportes') {
            $stmt = $conn->prepare('SELECT COUNT(*) as total FROM empleados WHERE empresa_id = ?');
            $stmt->bind_param('i', $empresaId);
            $stmt->execute();
            $data['empleados_total'] = (int) ($stmt->get_result()->fetch_assoc()['total'] ?? 0);

            $stmt = $conn->prepare('SELECT COUNT(*) as total FROM empleados WHERE empresa_id = ? AND estado = ?');
            $estadoActivo = 'Activo';
            $stmt->bind_param('is', $empresaId, $estadoActivo);
            $stmt->execute();
            $data['empleados_activos'] = (int) ($stmt->get_result()->fetch_assoc()['total'] ?? 0);
            $data['empleados_inactivos'] = max(0, $data['empleados_total'] - $data['empleados_activos']);

            $stmt = $conn->prepare('SELECT COUNT(*) as total FROM eventos WHERE empresa_id = ?');
            $stmt->bind_param('i', $empresaId);
            $stmt->execute();
            $data['eventos_total'] = (int) ($stmt->get_result()->fetch_assoc()['total'] ?? 0);

            $stmt = $conn->prepare('SELECT COUNT(*) as total FROM eventos WHERE empresa_id = ? AND fecha >= NOW()');
            $stmt->bind_param('i', $empresaId);
            $stmt->execute();
            $data['eventos_proximos'] = (int) ($stmt->get_result()->fetch_assoc()['total'] ?? 0);

            $stmt = $conn->prepare('SELECT COUNT(*) as total FROM documentos WHERE empresa_id = ?');
            $stmt->bind_param('i', $empresaId);
            $stmt->execute();
            $data['documentos_total'] = (int) ($stmt->get_result()->fetch_assoc()['total'] ?? 0);

            $stmt = $conn->prepare('SELECT COUNT(*) as total FROM solicitudes WHERE origen_id = ?');
            $stmt->bind_param('i', $_SESSION['usuario_id']);
            $stmt->execute();
            $data['solicitudes_total'] = (int) ($stmt->get_result()->fetch_assoc()['total'] ?? 0);

            $stmt = $conn->prepare('SELECT COUNT(*) as total FROM solicitudes WHERE origen_id = ? AND estado = ?');
            $estadoCompletada = 'Completada';
            $stmt->bind_param('is', $_SESSION['usuario_id'], $estadoCompletada);
            $stmt->execute();
            $data['solicitudes_completadas'] = (int) ($stmt->get_result()->fetch_assoc()['total'] ?? 0);

            $departamentos = [];
            $stmt = $conn->prepare('SELECT departamento, COUNT(*) as total FROM empleados WHERE empresa_id = ? GROUP BY departamento ORDER BY total DESC');
            $stmt->bind_param('i', $empresaId);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($row = $res->fetch_assoc()) {
                $departamentos[] = $row;
            }
            $data['departamentos_stats'] = $departamentos;

            return $data;
        }

        if ($empresaSection === 'solicitudes') {
            $scope = trim($_GET['scope'] ?? 'propias');
            if ($scope !== 'empleados') {
                $scope = 'propias';
            }

            $solicitudesPropias = [];
            $stmt = $conn->prepare('SELECT * FROM solicitudes WHERE origen_id = ? ORDER BY fecha_creacion DESC');
            $stmt->bind_param('i', $_SESSION['usuario_id']);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($row = $res->fetch_assoc()) {
                $solicitudesPropias[] = $row;
            }

            $solicitudesEmpleados = [];
            $stmt = $conn->prepare("SELECT s.* FROM solicitudes s INNER JOIN usuarios u ON u.id = s.origen_id WHERE u.empresa_id = ? AND u.rol = 'colaborador' ORDER BY s.fecha_creacion DESC");
            $stmt->bind_param('i', $empresaId);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($row = $res->fetch_assoc()) {
                $solicitudesEmpleados[] = $row;
            }

            $data['solicitudes_scope'] = $scope;
            $data['solicitudes_propias'] = $solicitudesPropias;
            $data['solicitudes_empleados'] = $solicitudesEmpleados;
            return $data;
        }

        if ($empresaSection === 'configuracion') {
            $stmt = $conn->prepare('SELECT nombre_empresa, nombre_completo, correo, tema, notificaciones FROM usuarios WHERE id = ? LIMIT 1');
            $stmt->bind_param('i', $_SESSION['usuario_id']);
            $stmt->execute();
            $data['config'] = $stmt->get_result()->fetch_assoc();
            return $data;
        }

        return $data;
    }

    private function handleEmpresaEmpleadosPost($conn, $empresaId) {
        $action = trim($_POST['action'] ?? '');

        if ($action === 'save_empleado') {
            $id = (int) ($_POST['empleado_id'] ?? 0);
            $nombre = trim($_POST['nombre'] ?? '');
            $departamento = trim($_POST['departamento'] ?? '');
            $rol = trim($_POST['rol'] ?? '');
            $estado = trim($_POST['estado'] ?? 'Activo');
            $requiereCorreo = trim($_POST['requiere_correo'] ?? 'no') === 'si';
            $correo = trim($_POST['correo'] ?? '');

            if ($nombre === '' || $departamento === '' || $rol === '') {
                set_flash('dashboard_empresa', 'Completa todos los campos del empleado.');
                return;
            }

            if ($requiereCorreo) {
                if ($correo === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                    set_flash('dashboard_empresa', 'Debes ingresar un correo valido cuando el empleado requiere acceso.');
                    return;
                }
            } else {
                $correo = null;
            }

            if ($id > 0) {
                $stmt = $conn->prepare('SELECT usuario_id FROM empleados WHERE id = ? AND empresa_id = ? LIMIT 1');
                $stmt->bind_param('ii', $id, $empresaId);
                $stmt->execute();
                $row = $stmt->get_result()->fetch_assoc();
                if (!$row) {
                    set_flash('dashboard_empresa', 'No se encontro el empleado a editar.');
                    return;
                }

                $usuarioId = (int) ($row['usuario_id'] ?? 0);
                if ($requiereCorreo) {
                    $stmt = $conn->prepare('SELECT id FROM usuarios WHERE correo = ? AND id != ? LIMIT 1');
                    $stmt->bind_param('si', $correo, $usuarioId);
                    $stmt->execute();
                    if ($stmt->get_result()->fetch_assoc()) {
                        set_flash('dashboard_empresa', 'El correo ya esta en uso por otro usuario.');
                        return;
                    }
                }

                $stmt = $conn->prepare('UPDATE empleados SET nombre = ?, departamento = ?, rol = ?, estado = ?, correo = ? WHERE id = ? AND empresa_id = ?');
                $stmt->bind_param('sssssii', $nombre, $departamento, $rol, $estado, $correo, $id, $empresaId);
                $stmt->execute();

                if ($requiereCorreo) {
                    if ($usuarioId > 0) {
                        $stmt = $conn->prepare('UPDATE usuarios SET nombre_completo = ?, correo = ?, estado = ? WHERE id = ?');
                        $estadoUsuario = ($estado === 'Inactivo') ? 'inactivo' : 'activo';
                        $stmt->bind_param('sssi', $nombre, $correo, $estadoUsuario, $usuarioId);
                        $stmt->execute();
                    } else {
                        $passwordTemporal = $this->generateTemporaryPassword();
                        $passwordHash = password_hash($passwordTemporal, PASSWORD_DEFAULT);
                        $nombreEmpresa = $_SESSION['nombre_empresa'] ?? 'Empresa';
                        $estadoUsuario = ($estado === 'Inactivo') ? 'inactivo' : 'activo';
                        $plan = 'inicio';
                        $rolUsuario = 'colaborador';
                        $stmt = $conn->prepare('INSERT INTO usuarios (nombre_empresa, nombre_completo, correo, password, rol, plan, estado, empresa_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                        $stmt->bind_param('sssssssi', $nombreEmpresa, $nombre, $correo, $passwordHash, $rolUsuario, $plan, $estadoUsuario, $empresaId);
                        $stmt->execute();
                        $usuarioId = (int) $conn->insert_id;

                        $stmt = $conn->prepare('UPDATE empleados SET usuario_id = ? WHERE id = ? AND empresa_id = ?');
                        $stmt->bind_param('iii', $usuarioId, $id, $empresaId);
                        $stmt->execute();

                        $_SESSION['empleado_creado_resumen'] = [
                            'nombre' => $nombre,
                            'departamento' => $departamento,
                            'rol' => $rol,
                            'estado' => $estado,
                            'correo' => $correo,
                            'usuario_creado' => true,
                            'password_temporal' => $passwordTemporal
                        ];
                    }
                }

                set_flash('dashboard_empresa', 'Empleado actualizado correctamente.');
                return;
            }

            $usuarioId = null;
            $passwordTemporal = null;
            if ($requiereCorreo) {
                $stmt = $conn->prepare('SELECT id FROM usuarios WHERE correo = ? LIMIT 1');
                $stmt->bind_param('s', $correo);
                $stmt->execute();
                if ($stmt->get_result()->fetch_assoc()) {
                    set_flash('dashboard_empresa', 'El correo ya esta registrado. Usa otro.');
                    return;
                }

                $passwordTemporal = $this->generateTemporaryPassword();
                $passwordHash = password_hash($passwordTemporal, PASSWORD_DEFAULT);
                $nombreEmpresa = $_SESSION['nombre_empresa'] ?? 'Empresa';
                $estadoUsuario = ($estado === 'Inactivo') ? 'inactivo' : 'activo';
                $plan = 'inicio';
                $rolUsuario = 'colaborador';

                $stmt = $conn->prepare('INSERT INTO usuarios (nombre_empresa, nombre_completo, correo, password, rol, plan, estado, empresa_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->bind_param('sssssssi', $nombreEmpresa, $nombre, $correo, $passwordHash, $rolUsuario, $plan, $estadoUsuario, $empresaId);
                $stmt->execute();
                $usuarioId = (int) $conn->insert_id;
            }

            $stmt = $conn->prepare('INSERT INTO empleados (nombre, departamento, rol, estado, empresa_id, correo, usuario_id) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('ssssisi', $nombre, $departamento, $rol, $estado, $empresaId, $correo, $usuarioId);
            $stmt->execute();

            $_SESSION['empleado_creado_resumen'] = [
                'nombre' => $nombre,
                'departamento' => $departamento,
                'rol' => $rol,
                'estado' => $estado,
                'correo' => $correo,
                'usuario_creado' => $requiereCorreo,
                'password_temporal' => $passwordTemporal
            ];

            set_flash('dashboard_empresa', 'Empleado creado correctamente.');
            return;
        }

        if ($action === 'delete_empleado') {
            $id = (int) ($_POST['empleado_id'] ?? 0);
            if ($id > 0) {
                $stmt = $conn->prepare('DELETE FROM empleados WHERE id = ? AND empresa_id = ?');
                $stmt->bind_param('ii', $id, $empresaId);
                $stmt->execute();
                set_flash('dashboard_empresa', 'Empleado eliminado.');
            }
            return;
        }

        if ($action === 'reset_password_empleado') {
            $id = (int) ($_POST['empleado_id'] ?? 0);
            if ($id <= 0) {
                set_flash('dashboard_empresa', 'Empleado invalido para regenerar contrasena.');
                return;
            }

            $stmt = $conn->prepare('SELECT id, nombre, correo, usuario_id FROM empleados WHERE id = ? AND empresa_id = ? LIMIT 1');
            $stmt->bind_param('ii', $id, $empresaId);
            $stmt->execute();
            $empleado = $stmt->get_result()->fetch_assoc();

            if (!$empleado || empty($empleado['usuario_id'])) {
                set_flash('dashboard_empresa', 'Este empleado no tiene usuario de acceso asociado.');
                return;
            }

            $usuarioId = (int) $empleado['usuario_id'];
            $passwordTemporal = $this->generateTemporaryPassword();
            $passwordHash = password_hash($passwordTemporal, PASSWORD_DEFAULT);

            $stmt = $conn->prepare('UPDATE usuarios SET password = ? WHERE id = ? AND empresa_id = ?');
            $stmt->bind_param('sii', $passwordHash, $usuarioId, $empresaId);
            $stmt->execute();

            if ($stmt->affected_rows <= 0) {
                $stmt = $conn->prepare('UPDATE usuarios SET password = ? WHERE id = ?');
                $stmt->bind_param('si', $passwordHash, $usuarioId);
                $stmt->execute();
            }

            $_SESSION['empleado_password_resumen'] = [
                'nombre' => $empleado['nombre'] ?? '',
                'correo' => $empleado['correo'] ?? '',
                'password_temporal' => $passwordTemporal
            ];
            set_flash('dashboard_empresa', 'Contrasena regenerada correctamente.');
        }
    }

    private function handleEmpresaSolicitudesPost($conn, $empresaId) {
        $action = trim($_POST['action'] ?? '');
        $usuario_id = (int) ($_SESSION['usuario_id'] ?? 0);
        $usuario_nombre = $_SESSION['usuario_nombre'] ?? 'Empresa';

        if ($action === 'crear') {
            $asunto = trim($_POST['asunto'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');
            if ($asunto === '' || $descripcion === '') {
                set_flash('dashboard_empresa', 'Debes completar asunto y descripcion.');
                return;
            }

            $destino_id = null;
            $destino_nombre = null;
            $destino_rol = 'administrador';
            $estado = 'Pendiente';
            $origen_rol = 'empresa';

            $stmt = $conn->prepare('INSERT INTO solicitudes (origen_id, origen_nombre, origen_rol, destino_id, destino_nombre, destino_rol, asunto, descripcion, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('ississsss', $usuario_id, $usuario_nombre, $origen_rol, $destino_id, $destino_nombre, $destino_rol, $asunto, $descripcion, $estado);
            $stmt->execute();
            set_flash('dashboard_empresa', 'Solicitud enviada correctamente.');
            return;
        }

        if ($action === 'cancelar') {
            $solicitud_id = (int) ($_POST['solicitud_id'] ?? 0);
            if ($solicitud_id <= 0) {
                return;
            }

            $stmt_check = $conn->prepare('SELECT origen_id, estado FROM solicitudes WHERE id = ? LIMIT 1');
            $stmt_check->bind_param('i', $solicitud_id);
            $stmt_check->execute();
            $row = $stmt_check->get_result()->fetch_assoc();
            if ($row && (int) $row['origen_id'] === $usuario_id && $row['estado'] !== 'Completada' && $row['estado'] !== 'Cancelada') {
                $estado_cancelado = 'Cancelada';
                $stmt_upd = $conn->prepare('UPDATE solicitudes SET estado = ? WHERE id = ?');
                $stmt_upd->bind_param('si', $estado_cancelado, $solicitud_id);
                $stmt_upd->execute();
                set_flash('dashboard_empresa', 'Solicitud cancelada.');
            }
        }

        if ($action === 'update_estado_empleado') {
            $solicitud_id = (int) ($_POST['solicitud_id'] ?? 0);
            $nuevo_estado = trim($_POST['estado'] ?? 'Pendiente');
            $allowed = ['Pendiente', 'En revisión', 'Completada'];
            if ($solicitud_id <= 0 || !in_array($nuevo_estado, $allowed, true)) {
                set_flash('dashboard_empresa', 'No se pudo actualizar el estado de la solicitud.');
                return;
            }

            $stmt = $conn->prepare("SELECT s.id FROM solicitudes s INNER JOIN usuarios u ON u.id = s.origen_id WHERE s.id = ? AND u.empresa_id = ? AND u.rol = 'colaborador' LIMIT 1");
            $stmt->bind_param('ii', $solicitud_id, $empresaId);
            $stmt->execute();
            $valid = $stmt->get_result()->fetch_assoc();
            if (!$valid) {
                set_flash('dashboard_empresa', 'No tienes permiso para gestionar esta solicitud.');
                return;
            }

            $stmt = $conn->prepare('UPDATE solicitudes SET estado = ? WHERE id = ?');
            $stmt->bind_param('si', $nuevo_estado, $solicitud_id);
            $stmt->execute();
            set_flash('dashboard_empresa', 'Estado de solicitud de empleado actualizado.');
            return;
        }
    }

    private function handleEmpresaConfiguracionPost($conn) {
        $nombreEmpresa = trim($_POST['nombre_empresa'] ?? '');
        $nombreCompleto = trim($_POST['nombre_completo'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $newPassword = trim($_POST['new_password'] ?? '');
        $tema = trim($_POST['tema'] ?? 'claro');

        $fields = [];
        $types = '';
        $params = [];
        if ($nombreEmpresa !== '') { $fields[] = 'nombre_empresa = ?'; $types .= 's'; $params[] = $nombreEmpresa; }
        if ($nombreCompleto !== '') { $fields[] = 'nombre_completo = ?'; $types .= 's'; $params[] = $nombreCompleto; }
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) { $fields[] = 'correo = ?'; $types .= 's'; $params[] = $email; }
        $fields[] = 'tema = ?';
        $types .= 's';
        $params[] = $tema;

        if (!empty($fields)) {
            $sql = 'UPDATE usuarios SET ' . implode(', ', $fields) . ' WHERE id = ?';
            $types .= 'i';
            $params[] = $_SESSION['usuario_id'];
            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
        }

        if ($newPassword !== '') {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $conn->prepare('UPDATE usuarios SET password = ? WHERE id = ?');
            $stmt->bind_param('si', $hash, $_SESSION['usuario_id']);
            $stmt->execute();
        }

        $_SESSION['tema'] = $tema;
        if ($nombreEmpresa !== '') {
            $_SESSION['nombre_empresa'] = $nombreEmpresa;
        }
        if ($nombreCompleto !== '') {
            $_SESSION['usuario_nombre'] = $nombreCompleto;
        }
        set_flash('dashboard_empresa', 'Configuracion guardada correctamente.');
    }

    private function loadColaboradorSectionData($conn, $colaboradorSection) {
        $data = [];

        if ($colaboradorSection === 'perfil') {
            // Perfil editable del usuario actual.
            $stmt = $conn->prepare('SELECT nombre_empresa, nombre_completo, correo, tema FROM usuarios WHERE id = ? LIMIT 1');
            $stmt->bind_param('i', $_SESSION['usuario_id']);
            $stmt->execute();
            $data['config'] = $stmt->get_result()->fetch_assoc();
            return $data;
        }

        if ($colaboradorSection === 'soporte') {
            // Solo ve sus propias solicitudes.
            $solicitudes = [];
            $stmt = $conn->prepare('SELECT * FROM solicitudes WHERE origen_id = ? ORDER BY fecha_creacion DESC');
            $stmt->bind_param('i', $_SESSION['usuario_id']);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($row = $res->fetch_assoc()) {
                $solicitudes[] = $row;
            }
            $data['solicitudes'] = $solicitudes;
            return $data;
        }

        return $data;
    }

    private function handleColaboradorPerfilPost($conn) {
        // Guarda cambios básicos de perfil del colaborador.
        $nombreEmpresa = trim($_POST['nombre_empresa'] ?? '');
        $nombreCompleto = trim($_POST['nombre_completo'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $newPassword = trim($_POST['new_password'] ?? '');
        $tema = trim($_POST['tema'] ?? 'claro');

        $fields = [];
        $types = '';
        $params = [];
        if ($nombreEmpresa !== '') { $fields[] = 'nombre_empresa = ?'; $types .= 's'; $params[] = $nombreEmpresa; }
        if ($nombreCompleto !== '') { $fields[] = 'nombre_completo = ?'; $types .= 's'; $params[] = $nombreCompleto; }
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) { $fields[] = 'correo = ?'; $types .= 's'; $params[] = $email; }
        $fields[] = 'tema = ?';
        $types .= 's';
        $params[] = $tema;

        if (!empty($fields)) {
            $sql = 'UPDATE usuarios SET ' . implode(', ', $fields) . ' WHERE id = ?';
            $types .= 'i';
            $params[] = $_SESSION['usuario_id'];
            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
        }

        if ($newPassword !== '') {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $conn->prepare('UPDATE usuarios SET password = ? WHERE id = ?');
            $stmt->bind_param('si', $hash, $_SESSION['usuario_id']);
            $stmt->execute();
        }

        $_SESSION['tema'] = $tema;
        if ($nombreEmpresa !== '') {
            $_SESSION['nombre_empresa'] = $nombreEmpresa;
        }
        if ($nombreCompleto !== '') {
            $_SESSION['usuario_nombre'] = $nombreCompleto;
        }
        set_flash('dashboard_colaborador', 'Perfil actualizado correctamente.');
    }

    private function handleColaboradorSoportePost($conn) {
        // Crea o cancela solicitudes propias de soporte.
        $action = trim($_POST['action'] ?? '');
        $usuario_id = (int) ($_SESSION['usuario_id'] ?? 0);
        $usuario_nombre = $_SESSION['usuario_nombre'] ?? 'Colaborador';

        if ($action === 'crear') {
            $asunto = trim($_POST['asunto'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');
            if ($asunto === '' || $descripcion === '') {
                set_flash('dashboard_colaborador', 'Debes completar asunto y descripcion.');
                return;
            }

            $destino_id = null;
            $destino_nombre = null;
            $destino_rol = 'administrador';
            $estado = 'Pendiente';
            $origen_rol = 'colaborador';

            $stmt = $conn->prepare('INSERT INTO solicitudes (origen_id, origen_nombre, origen_rol, destino_id, destino_nombre, destino_rol, asunto, descripcion, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('ississsss', $usuario_id, $usuario_nombre, $origen_rol, $destino_id, $destino_nombre, $destino_rol, $asunto, $descripcion, $estado);
            $stmt->execute();
            set_flash('dashboard_colaborador', 'Solicitud enviada correctamente.');
            return;
        }

        if ($action === 'cancelar') {
            $solicitud_id = (int) ($_POST['solicitud_id'] ?? 0);
            if ($solicitud_id <= 0) {
                return;
            }

            $stmt_check = $conn->prepare('SELECT origen_id, estado FROM solicitudes WHERE id = ? LIMIT 1');
            $stmt_check->bind_param('i', $solicitud_id);
            $stmt_check->execute();
            $row = $stmt_check->get_result()->fetch_assoc();
            if ($row && (int) $row['origen_id'] === $usuario_id && $row['estado'] !== 'Completada' && $row['estado'] !== 'Cancelada') {
                $estado_cancelado = 'Cancelada';
                $stmt_upd = $conn->prepare('UPDATE solicitudes SET estado = ? WHERE id = ?');
                $stmt_upd->bind_param('si', $estado_cancelado, $solicitud_id);
                $stmt_upd->execute();
                set_flash('dashboard_colaborador', 'Solicitud cancelada.');
            }
        }
    }

    private function generateTemporaryPassword($length = 10) {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
        $max = strlen($alphabet) - 1;
        $password = '';
        for ($i = 0; $i < $length; $i++) {
            $password .= $alphabet[random_int(0, $max)];
        }
        return $password;
    }
}

?>
