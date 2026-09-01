<?php

// Controlador para secciones extras del dashboard.
// Incluye departamentos, publicaciones, analíticas y configuración.
class ModulosController {
    // Controlador para secciones extra del dashboard.
    // Aquí están departamentos, publicaciones, analíticas y configuración.
    public function departamentos() {
        if (!is_admin()) {
            redirect_to(BASE_URL . '?page=dashboard');
        }

        $action = $_GET['action'] ?? 'listar';
        if ($action === 'crear') {
            $this->crearDepartamento();
            return;
        }
        if ($action === 'editar') {
            $this->editarDepartamento();
            return;
        }
        if ($action === 'eliminar') {
            $this->eliminarDepartamento();
            return;
        }

        $conn = get_db_connection();
        $result = $conn->query('SELECT * FROM departamentos ORDER BY id DESC');
        $departamentos = $result->fetch_all(MYSQLI_ASSOC);
        require_once __DIR__ . '/../views/modulos/departamentos.php';
    }

    private function crearDepartamento() {
        // Maneja el formulario para crear un departamento nuevo.
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            require_valid_csrf_or_redirect($_POST['csrf_token'] ?? '', BASE_URL . '?page=departamentos');

            $nombre = trim($_POST['nombre'] ?? '');
            $responsable = trim($_POST['responsable'] ?? '');
            $estado = trim($_POST['estado'] ?? 'Activo');
            if ($nombre !== '') {
                $conn = get_db_connection();
                $stmt = $conn->prepare('INSERT INTO departamentos (nombre, responsable, estado, empresa_id) VALUES (?, ?, ?, 1)');
                $stmt->bind_param('sss', $nombre, $responsable, $estado);
                $stmt->execute();
                redirect_with_notice(BASE_URL . '?page=departamentos', 'Departamento creado correctamente.');
            }
        }
        require_once __DIR__ . '/../views/modulos/departamentos_form.php';
    }

    private function editarDepartamento() {
        // Carga los datos de un departamento y guarda los cambios.
        $id = (int) ($_GET['id'] ?? 0);
        $conn = get_db_connection();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            require_valid_csrf_or_redirect($_POST['csrf_token'] ?? '', BASE_URL . '?page=departamentos');

            $nombre = trim($_POST['nombre'] ?? '');
            $responsable = trim($_POST['responsable'] ?? '');
            $estado = trim($_POST['estado'] ?? 'Activo');
            $stmt = $conn->prepare('UPDATE departamentos SET nombre = ?, responsable = ?, estado = ? WHERE id = ?');
            $stmt->bind_param('sssi', $nombre, $responsable, $estado, $id);
            $stmt->execute();
            redirect_with_notice(BASE_URL . '?page=departamentos', 'Departamento actualizado correctamente.');
        }

        $stmt = $conn->prepare('SELECT * FROM departamentos WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $departamento = $stmt->get_result()->fetch_assoc();
        require_once __DIR__ . '/../views/modulos/departamentos_form.php';
    }

    private function eliminarDepartamento() {
        // Borra un departamento por id.
        $id = (int) ($_POST['id'] ?? 0);
        require_valid_csrf_or_redirect($_POST['csrf_token'] ?? '', BASE_URL . '?page=departamentos');
        if ($id > 0) {
            $conn = get_db_connection();
            $stmt = $conn->prepare('DELETE FROM departamentos WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
        }
        redirect_to(BASE_URL . '?page=departamentos');
    }

    public function publicaciones() {
        // Redirige a Inicio donde funciona todo
        $action = $_GET['action'] ?? 'listar';
        $conn = get_db_connection();

        if ($action === 'list') {
            if (!isset($_SESSION['usuario_id'])) {
                json_error('No autorizado', 401);
            }

            $limit = (int) ($_GET['limit'] ?? 5);
            if ($limit <= 0 || $limit > 20) {
                $limit = 5;
            }

            $offset = (int) ($_GET['offset'] ?? 0);
            if ($offset < 0) {
                $offset = 0;
            }

            $scope = trim((string) ($_GET['scope'] ?? 'todas'));
            if (!in_array($scope, ['todas', 'propias'], true)) {
                $scope = 'todas';
            }

            $publicaciones = [];
            if ($scope === 'propias') {
                $stmt = $conn->prepare('SELECT id, titulo, contenido, categoria, empresa_id, creado_por_id, creado_por_nombre, fecha_creacion FROM publicaciones WHERE creado_por_id = ? ORDER BY fecha_creacion DESC, id DESC LIMIT ? OFFSET ?');
                $stmt->bind_param('iii', $_SESSION['usuario_id'], $limit, $offset);
                $stmt->execute();
                $result = $stmt->get_result();
                while ($row = $result->fetch_assoc()) {
                    $publicaciones[] = $row;
                }
                $stmt->close();

                $stmtCount = $conn->prepare('SELECT COUNT(*) AS total FROM publicaciones WHERE creado_por_id = ?');
                $stmtCount->bind_param('i', $_SESSION['usuario_id']);
                $stmtCount->execute();
                $total = (int) ($stmtCount->get_result()->fetch_assoc()['total'] ?? 0);
                $stmtCount->close();
            } else {
                $stmt = $conn->prepare('SELECT id, titulo, contenido, categoria, empresa_id, creado_por_id, creado_por_nombre, fecha_creacion FROM publicaciones ORDER BY fecha_creacion DESC, id DESC LIMIT ? OFFSET ?');
                $stmt->bind_param('ii', $limit, $offset);
                $stmt->execute();
                $result = $stmt->get_result();
                while ($row = $result->fetch_assoc()) {
                    $publicaciones[] = $row;
                }
                $stmt->close();

                $total = (int) ($conn->query('SELECT COUNT(*) AS total FROM publicaciones')->fetch_assoc()['total'] ?? 0);
            }

            $nextOffset = $offset + count($publicaciones);
            json_success([
                'publicaciones' => $publicaciones,
                'offset' => $nextOffset,
                'has_more' => $nextOffset < $total,
                'total_count' => $total,
                'scope' => $scope,
            ]);
        }

        if ($action === 'markSeen') {
            $this->markPublicacionesSeen();
            return;
        }

        // Handle editar/eliminar via AJAX
        if ($action === 'editar') {
            $this->editarPublicacion();
            return;
        }
        if ($action === 'eliminar') {
            $this->eliminarPublicacion();
            return;
        }

        // Handle create inline (POST)
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'listar') {
            require_post_csrf_or_json($_POST['csrf_token'] ?? '');

            $titulo = trim($_POST['titulo'] ?? '');
            $contenido = trim($_POST['contenido'] ?? '');
            $categoria = trim($_POST['categoria'] ?? 'General');
            if ($titulo !== '' && $contenido !== '') {
                $stmt = $conn->prepare('INSERT INTO publicaciones (titulo, contenido, categoria, empresa_id, creado_por_id, creado_por_nombre) VALUES (?, ?, ?, ?, ?, ?)');
                $empresa_id = $_SESSION['empresa_id'] ?? 1;
                $creador_id = $_SESSION['usuario_id'] ?? null;
                $creador_nombre = $_SESSION['usuario_nombre'] ?? 'Usuario';
                $stmt->bind_param('sssiis', $titulo, $contenido, $categoria, $empresa_id, $creador_id, $creador_nombre);
                $stmt->execute();
                $insertId = (int) $stmt->insert_id;
                $stmt->close();
                require_once __DIR__ . '/../helpers.php';
                log_activity($_SESSION['usuario_id'] ?? null, $_SESSION['usuario_nombre'] ?? '', 'Creó publicación', $titulo);

                $stmt = $conn->prepare('SELECT id, titulo, contenido, categoria, empresa_id, creado_por_id, creado_por_nombre, fecha_creacion FROM publicaciones WHERE id = ? LIMIT 1');
                $stmt->bind_param('i', $insertId);
                $stmt->execute();
                $newPub = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                json_success(['publicacion' => $newPub]);
            }
            json_error('Datos incompletos', 422);
        }

        // Redirige a Inicio
        redirect_to(BASE_URL . '?page=inicio');
    }

    private function crearPublicacion() {
        // Registra una publicación nueva en la base de datos.
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $titulo = trim($_POST['titulo'] ?? '');
            $contenido = trim($_POST['contenido'] ?? '');
            $categoria = trim($_POST['categoria'] ?? 'General');
            if ($titulo !== '' && $contenido !== '') {
                $conn = get_db_connection();
                $stmt = $conn->prepare('INSERT INTO publicaciones (titulo, contenido, categoria, empresa_id, creado_por_id, creado_por_nombre) VALUES (?, ?, ?, ?, ?, ?)');
                $empresa_id = $_SESSION['empresa_id'] ?? 1;
                $creador_id = $_SESSION['usuario_id'] ?? null;
                $creador_nombre = $_SESSION['usuario_nombre'] ?? 'Usuario';
                $stmt->bind_param('sssiis', $titulo, $contenido, $categoria, $empresa_id, $creador_id, $creador_nombre);
                $stmt->execute();
                $_SESSION['mensaje'] = 'Publicación creada correctamente.';
                require_once __DIR__ . '/../helpers.php';
                log_activity($_SESSION['usuario_id'] ?? null, $_SESSION['usuario_nombre'] ?? '', 'Creó publicación', $titulo);
                header('Location: ' . BASE_URL . '?page=publicaciones');
                exit;
            }
        }
        require_once __DIR__ . '/../views/modulos/publicaciones_form.php';
    }

    private function markPublicacionesSeen() {
        require_post_csrf_or_json($_POST['csrf_token'] ?? '');

        $usuario_id = (int) ($_SESSION['usuario_id'] ?? 0);
        if ($usuario_id <= 0) {
            json_error('No autorizado', 401);
        }

        $conn = get_db_connection();
        $row = $conn->query('SELECT COALESCE(MAX(id), 0) AS max_id FROM publicaciones');
        $maxId = $row ? (int) ($row->fetch_assoc()['max_id'] ?? 0) : 0;
        set_section_last_seen_id($conn, $usuario_id, 'publicaciones', $maxId);

        json_success(['last_seen_item_id' => $maxId]);
    }

    private function editarPublicacion() {
        // Carga una publicación para editarla (modal o AJAX).
        $id = (int) ($_GET['id'] ?? 0);
        $conn = get_db_connection();
        $stmt = $conn->prepare('SELECT creado_por_id FROM publicaciones WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $owner = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        $currentUserId = $_SESSION['usuario_id'] ?? null;
        $currentRole = $_SESSION['usuario_rol'] ?? '';
        if (!$owner || ($owner['creado_por_id'] != $currentUserId && $currentRole !== 'administrador')) {
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                json_error('No tienes permiso', 403);
            } else {
                redirect_with_notice(BASE_URL . '?page=inicio', 'No tienes permiso para editar esta publicación.');
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            require_post_csrf_or_json($_POST['csrf_token'] ?? '');

            $titulo = trim($_POST['titulo'] ?? '');
            $contenido = trim($_POST['contenido'] ?? '');
            $categoria = trim($_POST['categoria'] ?? 'General');
            if ($titulo !== '' && $contenido !== '') {
                $stmt = $conn->prepare('UPDATE publicaciones SET titulo = ?, contenido = ?, categoria = ? WHERE id = ?');
                $stmt->bind_param('sssi', $titulo, $contenido, $categoria, $id);
                $stmt->execute();
                $stmt->close();
                json_success(['message' => 'Publicación actualizada']);
            }
            json_error('Datos incompletos', 422);
        }

        // GET request: return JSON with publication data
        $stmt = $conn->prepare('SELECT * FROM publicaciones WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $publicacion = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($publicacion) {
            json_response($publicacion);
        } else {
            json_error('No encontrada', 404);
        }
    }

    private function eliminarPublicacion() {
        // Borra una publicación si el id es válido (AJAX).
        $id = (int) ($_GET['id'] ?? 0);
        $conn = get_db_connection();
        $stmt = $conn->prepare('SELECT creado_por_id FROM publicaciones WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $owner = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        $currentUserId = $_SESSION['usuario_id'] ?? null;
        $currentRole = $_SESSION['usuario_rol'] ?? '';
        require_post_csrf_or_json($_POST['csrf_token'] ?? '');
        if ($owner && ($owner['creado_por_id'] == $currentUserId || $currentRole === 'administrador')) {
            $stmt = $conn->prepare('DELETE FROM publicaciones WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            json_success();
        } else {
            json_error('No tienes permiso', 403);
        }
    }

    public function analiticas() {
        // Estadísticas simples tomadas de varias tablas.
        $conn = get_db_connection();
        $empleados = $conn->query('SELECT COUNT(*) as total FROM empleados')->fetch_assoc()['total'];
        $eventos = $conn->query('SELECT COUNT(*) as total FROM eventos')->fetch_assoc()['total'];
        $documentos = $conn->query('SELECT COUNT(*) as total FROM documentos')->fetch_assoc()['total'];
        $mensajes = $conn->query('SELECT COUNT(*) as total FROM mensajes')->fetch_assoc()['total'];
        require_once __DIR__ . '/../views/modulos/analiticas.php';
    }

    public function configuracion() {
        // Muestra y guarda las opciones del usuario (nombre, contraseña, tema).
        $conn = get_db_connection();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nombre = trim($_POST['nombre_completo'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $newPassword = trim($_POST['new_password'] ?? '');
            $tema = trim($_POST['tema'] ?? 'claro');

            // Actualiza nombre y correo si fueron enviados.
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

            // Cambio de contraseña si se proporcionó.
            if ($newPassword !== '') {
                $hash = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = $conn->prepare('UPDATE usuarios SET password = ? WHERE id = ?');
                $stmt->bind_param('si', $hash, $_SESSION['usuario_id']);
                $stmt->execute();
            }

            // Tema
            $stmt = $conn->prepare('UPDATE usuarios SET tema = ? WHERE id = ?');
            $stmt->bind_param('si', $tema, $_SESSION['usuario_id']);
            $stmt->execute();

            // Actualiza tema en sesión si existe.
            if (isset($_SESSION['usuario_id'])) {
                $_SESSION['tema'] = $tema;
            }

            // Log de actividad
            require_once __DIR__ . '/../helpers.php';
            log_activity($_SESSION['usuario_id'], $_SESSION['usuario_nombre'] ?? '', 'Actualizó configuración', 'Tema/Perfil actualizado');

            $_SESSION['mensaje'] = 'Configuración guardada correctamente.';
            header('Location: ' . BASE_URL . '?page=dashboard&section=configuracion');
            exit;
        }

        $stmt = $conn->prepare('SELECT nombre_completo, correo, tema, notificaciones FROM usuarios WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $_SESSION['usuario_id']);
        $stmt->execute();
        $config = $stmt->get_result()->fetch_assoc();
        require_once __DIR__ . '/../views/modulos/configuracion.php';
    }
    public function usuarios() {
        // Verificación de rol: solo administradores pueden gestionar usuarios.
        if (!is_admin()) {
            redirect_to(BASE_URL . '?page=dashboard');
        }
        $action = $_GET['action'] ?? 'listar';
        $conn = get_db_connection();

        $empresas = [];
        $empresasQuery = $conn->query("SELECT id, nombre_empresa, nombre_completo, correo, estado FROM usuarios WHERE rol = 'empresa' ORDER BY nombre_empresa ASC");
        if ($empresasQuery) {
            $empresas = $empresasQuery->fetch_all(MYSQLI_ASSOC);
        }

        if ($action === 'crear') {
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $nombre = trim($_POST['nombre_completo'] ?? '');
                $email = trim($_POST['correo'] ?? '');
                $password = trim($_POST['password'] ?? '');
                $rol = trim($_POST['rol'] ?? 'colaborador');
                $empresaId = (int) ($_POST['empresa_id'] ?? 0);
                // Validación básica
                if ($nombre !== '' && $email !== '' && $password !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $nombre_empresa = '';
                    $plan = 'inicio';
                    $estado = 'activo';

                    if ($rol === 'empresa' && $empresaId > 0) {
                        $empresaStmt = $conn->prepare('SELECT nombre_empresa FROM usuarios WHERE id = ? AND rol = ? LIMIT 1');
                        $empresaStmt->bind_param('is', $empresaId, $rol);
                        $empresaStmt->execute();
                        $empresaRow = $empresaStmt->get_result()->fetch_assoc();
                        $nombre_empresa = $empresaRow['nombre_empresa'] ?? '';
                    }

                    $stmt = $conn->prepare('INSERT INTO usuarios (nombre_empresa, nombre_completo, correo, password, rol, plan, estado, empresa_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                    $stmt->bind_param('sssssssi', $nombre_empresa, $nombre, $email, $hash, $rol, $plan, $estado, $empresaId);
                    $stmt->execute();
                    $newUserId = (int) $conn->insert_id;
                    ensure_user_chat_baselines($conn, $newUserId);
                    $_SESSION['mensaje'] = 'Usuario creado.';
                    // Log
                    require_once __DIR__ . '/../helpers.php';
                    $newId = $conn->insert_id;
                    log_activity($_SESSION['usuario_id'], $_SESSION['usuario_nombre'] ?? '', 'Creó usuario', 'ID: ' . $newId . ' - ' . $email);
                    header('Location: ' . BASE_URL . '?page=usuarios'); exit;
                }
            }
            require_once __DIR__ . '/../views/modulos/usuarios_form.php';
            return;
        }

        if ($action === 'editar') {
            $id = (int)($_GET['id'] ?? 0);
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $nombre = trim($_POST['nombre_completo'] ?? '');
                $email = trim($_POST['correo'] ?? '');
                $rol = trim($_POST['rol'] ?? 'colaborador');
                $estado = trim($_POST['estado'] ?? 'activo');
                $empresaId = (int) ($_POST['empresa_id'] ?? 0);
                // Validación
                if ($nombre !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    if ($rol === 'empresa' && $empresaId > 0) {
                        $empresaStmt = $conn->prepare('SELECT nombre_empresa FROM usuarios WHERE id = ? AND rol = ? LIMIT 1');
                        $empresaStmt->bind_param('is', $empresaId, 'empresa');
                        $empresaStmt->execute();
                        $empresaRow = $empresaStmt->get_result()->fetch_assoc();
                        $nombre_empresa = $empresaRow['nombre_empresa'] ?? '';
                        $stmt = $conn->prepare('UPDATE usuarios SET nombre_completo = ?, correo = ?, rol = ?, estado = ?, nombre_empresa = ?, empresa_id = ? WHERE id = ?');
                        $stmt->bind_param('ssssisi', $nombre, $email, $rol, $estado, $nombre_empresa, $empresaId, $id);
                    } else {
                        $stmt = $conn->prepare('UPDATE usuarios SET nombre_completo = ?, correo = ?, rol = ?, estado = ? WHERE id = ?');
                        $stmt->bind_param('ssssi', $nombre, $email, $rol, $estado, $id);
                    }
                    $stmt->execute();
                    $_SESSION['mensaje'] = 'Usuario actualizado.';
                    require_once __DIR__ . '/../helpers.php';
                    log_activity($_SESSION['usuario_id'], $_SESSION['usuario_nombre'] ?? '', 'Editó usuario', 'ID: ' . $id);
                    header('Location: ' . BASE_URL . '?page=usuarios'); exit;
                }
            }
            $stmt = $conn->prepare('SELECT * FROM usuarios WHERE id = ? LIMIT 1');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $usuario = $stmt->get_result()->fetch_assoc();
            require_once __DIR__ . '/../views/modulos/usuarios_form.php';
            return;
        }

        if ($action === 'eliminar') {
            $id = (int)($_GET['id'] ?? 0);
            require_valid_csrf_or_redirect($_POST['csrf_token'] ?? '', BASE_URL . '?page=usuarios');
            if ($id > 0 && $id !== (int) ($_SESSION['usuario_id'] ?? 0)) {
                $stmt = $conn->prepare('DELETE FROM usuarios WHERE id = ?');
                $stmt->bind_param('i', $id);
                $stmt->execute();
                require_once __DIR__ . '/../helpers.php';
                log_activity($_SESSION['usuario_id'], $_SESSION['usuario_nombre'] ?? '', 'Eliminó usuario', 'ID: ' . $id);
            } else {
                $_SESSION['mensaje'] = 'No puedes eliminar tu propio usuario.';
            }
            redirect_to(BASE_URL . '?page=usuarios');
        }

        if ($action === 'toggle') {
            $id = (int)($_GET['id'] ?? 0);
            require_valid_csrf_or_redirect($_POST['csrf_token'] ?? '', BASE_URL . '?page=usuarios');
            if ($id > 0) {
                $stmt = $conn->prepare('SELECT estado FROM usuarios WHERE id = ? LIMIT 1');
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $row = $stmt->get_result()->fetch_assoc();
                $new = ($row['estado'] === 'activo') ? 'inactivo' : 'activo';
                $stmt = $conn->prepare('UPDATE usuarios SET estado = ? WHERE id = ?');
                $stmt->bind_param('si', $new, $id);
                $stmt->execute();
                require_once __DIR__ . '/../helpers.php';
                log_activity($_SESSION['usuario_id'], $_SESSION['usuario_nombre'] ?? '', 'Cambiò estado de usuario', 'ID: ' . $id . ' -> ' . $new);
            }
            redirect_to(BASE_URL . '?page=usuarios');
        }

        if ($action === 'reset') {
            $id = (int)($_GET['id'] ?? 0);
            require_valid_csrf_or_redirect($_POST['csrf_token'] ?? '', BASE_URL . '?page=usuarios');
            if ($id > 0) {
                $newPass = password_hash('changeme123', PASSWORD_DEFAULT);
                $stmt = $conn->prepare('UPDATE usuarios SET password = ? WHERE id = ?');
                $stmt->bind_param('si', $newPass, $id);
                $stmt->execute();
                $_SESSION['mensaje'] = 'Contraseña reiniciada a changeme123';
                require_once __DIR__ . '/../helpers.php';
                log_activity($_SESSION['usuario_id'], $_SESSION['usuario_nombre'] ?? '', 'Reinició contraseña', 'ID: ' . $id);
            }
            redirect_to(BASE_URL . '?page=usuarios');
        }

        // Lista por defecto
        $result = $conn->query('SELECT id, nombre_empresa, nombre_completo, correo, rol, estado, fecha_registro FROM usuarios ORDER BY id DESC');
        $usuarios = $result->fetch_all(MYSQLI_ASSOC);
        require_once __DIR__ . '/../views/modulos/usuarios.php';
    }

    public function reportes() {
        $conn = get_db_connection();
        // Usuarios totales
        $usuarios_total = $conn->query('SELECT COUNT(*) as total FROM usuarios')->fetch_assoc()['total'];
        // Usuarios activos
        $usuarios_activos = $conn->query("SELECT COUNT(*) as total FROM usuarios WHERE estado = 'activo'")->fetch_assoc()['total'];
        // Usuarios inactivos
        $usuarios_inactivos = $conn->query("SELECT COUNT(*) as total FROM usuarios WHERE estado != 'activo'")->fetch_assoc()['total'];
        // Usuarios creados este mes
        $usuarios_mes = $conn->query("SELECT COUNT(*) as total FROM usuarios WHERE MONTH(fecha_registro) = MONTH(CURRENT_DATE()) AND YEAR(fecha_registro)=YEAR(CURRENT_DATE())")->fetch_assoc()['total'];
        // Eventos creados
        $eventos_total = $conn->query('SELECT COUNT(*) as total FROM eventos')->fetch_assoc()['total'];
        // Tipos de usuarios
        $tipos = [];
        $res = $conn->query('SELECT rol, COUNT(*) as total FROM usuarios GROUP BY rol');
        while ($r = $res->fetch_assoc()) { $tipos[] = $r; }

        require_once __DIR__ . '/../views/modulos/reportes.php';
    }
}
