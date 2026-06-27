<?php

// Controlador para secciones extras del dashboard.
// Incluye departamentos, publicaciones, analíticas y configuración.
class ModulosController {
    // Controlador para secciones extra del dashboard.
    // Aquí están departamentos, publicaciones, analíticas y configuración.
    public function departamentos() {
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
        require_once '../app/views/modulos/departamentos.php';
    }

    private function crearDepartamento() {
        // Maneja el formulario para crear un departamento nuevo.
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nombre = trim($_POST['nombre'] ?? '');
            $responsable = trim($_POST['responsable'] ?? '');
            $estado = trim($_POST['estado'] ?? 'Activo');
            if ($nombre !== '') {
                $conn = get_db_connection();
                $stmt = $conn->prepare('INSERT INTO departamentos (nombre, responsable, estado, empresa_id) VALUES (?, ?, ?, 1)');
                $stmt->bind_param('sss', $nombre, $responsable, $estado);
                $stmt->execute();
                $_SESSION['mensaje'] = 'Departamento creado correctamente.';
                header('Location: ' . BASE_URL . '?page=departamentos');
                exit;
            }
        }
        require_once '../app/views/modulos/departamentos_form.php';
    }

    private function editarDepartamento() {
        // Carga los datos de un departamento y guarda los cambios.
        $id = (int) ($_GET['id'] ?? 0);
        $conn = get_db_connection();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nombre = trim($_POST['nombre'] ?? '');
            $responsable = trim($_POST['responsable'] ?? '');
            $estado = trim($_POST['estado'] ?? 'Activo');
            $stmt = $conn->prepare('UPDATE departamentos SET nombre = ?, responsable = ?, estado = ? WHERE id = ?');
            $stmt->bind_param('sssi', $nombre, $responsable, $estado, $id);
            $stmt->execute();
            $_SESSION['mensaje'] = 'Departamento actualizado correctamente.';
            header('Location: ' . BASE_URL . '?page=departamentos');
            exit;
        }

        $stmt = $conn->prepare('SELECT * FROM departamentos WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $departamento = $stmt->get_result()->fetch_assoc();
        require_once '../app/views/modulos/departamentos_form.php';
    }

    private function eliminarDepartamento() {
        // Borra un departamento por id.
        $id = (int) ($_GET['id'] ?? 0);
        if ($id > 0) {
            $conn = get_db_connection();
            $stmt = $conn->prepare('DELETE FROM departamentos WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
        }
        header('Location: ' . BASE_URL . '?page=departamentos');
        exit;
    }

    public function publicaciones() {
        // Lista publicaciones o va a crear/editar/eliminar.
        $action = $_GET['action'] ?? 'listar';
        if ($action === 'crear') {
            $this->crearPublicacion();
            return;
        }
        if ($action === 'editar') {
            $this->editarPublicacion();
            return;
        }
        if ($action === 'eliminar') {
            $this->eliminarPublicacion();
            return;
        }

        $conn = get_db_connection();
        $result = $conn->query('SELECT * FROM publicaciones ORDER BY id DESC');
        $publicaciones = $result->fetch_all(MYSQLI_ASSOC);
        require_once '../app/views/modulos/publicaciones.php';
    }

    private function crearPublicacion() {
        // Registra una publicación nueva en la base de datos.
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $titulo = trim($_POST['titulo'] ?? '');
            $contenido = trim($_POST['contenido'] ?? '');
            $categoria = trim($_POST['categoria'] ?? 'General');
            if ($titulo !== '' && $contenido !== '') {
                $conn = get_db_connection();
                $stmt = $conn->prepare('INSERT INTO publicaciones (titulo, contenido, categoria, empresa_id) VALUES (?, ?, ?, 1)');
                $stmt->bind_param('sss', $titulo, $contenido, $categoria);
                $stmt->execute();
                $_SESSION['mensaje'] = 'Publicación creada correctamente.';
                header('Location: ' . BASE_URL . '?page=publicaciones');
                exit;
            }
        }
        require_once '../app/views/modulos/publicaciones_form.php';
    }

    private function editarPublicacion() {
        // Carga una publicación para editarla.
        $id = (int) ($_GET['id'] ?? 0);
        $conn = get_db_connection();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $titulo = trim($_POST['titulo'] ?? '');
            $contenido = trim($_POST['contenido'] ?? '');
            $categoria = trim($_POST['categoria'] ?? 'General');
            $stmt = $conn->prepare('UPDATE publicaciones SET titulo = ?, contenido = ?, categoria = ? WHERE id = ?');
            $stmt->bind_param('sssi', $titulo, $contenido, $categoria, $id);
            $stmt->execute();
            $_SESSION['mensaje'] = 'Publicación actualizada correctamente.';
            header('Location: ' . BASE_URL . '?page=publicaciones');
            exit;
        }

        $stmt = $conn->prepare('SELECT * FROM publicaciones WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $publicacion = $stmt->get_result()->fetch_assoc();
        require_once '../app/views/modulos/publicaciones_form.php';
    }

    private function eliminarPublicacion() {
        // Borra una publicación si el id es válido.
        $id = (int) ($_GET['id'] ?? 0);
        if ($id > 0) {
            $conn = get_db_connection();
            $stmt = $conn->prepare('DELETE FROM publicaciones WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
        }
        header('Location: ' . BASE_URL . '?page=publicaciones');
        exit;
    }

    public function analiticas() {
        // Estadísticas simples tomadas de varias tablas.
        $conn = get_db_connection();
        $empleados = $conn->query('SELECT COUNT(*) as total FROM empleados')->fetch_assoc()['total'];
        $eventos = $conn->query('SELECT COUNT(*) as total FROM eventos')->fetch_assoc()['total'];
        $documentos = $conn->query('SELECT COUNT(*) as total FROM documentos')->fetch_assoc()['total'];
        $mensajes = $conn->query('SELECT COUNT(*) as total FROM mensajes')->fetch_assoc()['total'];
        require_once '../app/views/modulos/analiticas.php';
    }

    public function configuracion() {
        // Muestra y guarda las opciones del usuario.
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $tema = trim($_POST['tema'] ?? 'claro');
            $notificaciones = isset($_POST['notificaciones']) ? 1 : 0;
            $conn = get_db_connection();
            $stmt = $conn->prepare('UPDATE usuarios SET tema = ?, notificaciones = ? WHERE id = ?');
            $stmt->bind_param('sii', $tema, $notificaciones, $_SESSION['usuario_id']);
            $stmt->execute();
            $_SESSION['mensaje'] = 'Configuración guardada correctamente.';
            header('Location: ' . BASE_URL . '?page=configuracion');
            exit;
        }

        $conn = get_db_connection();
        $stmt = $conn->prepare('SELECT tema, notificaciones FROM usuarios WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $_SESSION['usuario_id']);
        $stmt->execute();
        $config = $stmt->get_result()->fetch_assoc();
        require_once '../app/views/modulos/configuracion.php';
    }
}
