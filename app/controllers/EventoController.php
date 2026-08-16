<?php

// Controlador de eventos: ver evento, crear, editar y borrar.
class EventoController {
    
    public function index() {
        // Maneja peticiones AJAX
        $ajax = $_GET['ajax'] ?? null;
        
        if ($ajax === 'list') {
            $this->listarAjax();
        } elseif ($ajax === 'seen') {
            $this->markSeenAjax();
        } elseif ($ajax === 'obtener') {
            $this->obtenerAjax();
        } else {
            json_error('Acción no válida', 400);
        }
    }

    private function listarAjax() {
        $conn = get_db_connection();
        $empresa_id = $_SESSION['empresa_id'] ?? null;
        $usuario_id = $_SESSION['usuario_id'] ?? null;
        
        if (!$usuario_id) {
            json_error('No autenticado', 401);
        }
        
        $stmt = $conn->prepare('SELECT id, nombre, descripcion, fecha, ubicacion, creado_por_id, creado_por_nombre, fecha_creacion FROM eventos WHERE empresa_id = ? ORDER BY fecha DESC');
        
        if (!$stmt) {
            json_error('Error en consulta: ' . $conn->error, 500);
        }
        
        $stmt->bind_param('i', $empresa_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $eventos = $result->fetch_all(MYSQLI_ASSOC);
        
        json_success(['eventos' => $eventos ?: []]);
    }

    private function markSeenAjax() {
        require_post_csrf_or_json($_POST['csrf_token'] ?? '');

        $usuario_id = (int) ($_SESSION['usuario_id'] ?? 0);
        $empresa_id = (int) ($_SESSION['empresa_id'] ?? 0);
        if ($usuario_id <= 0) {
            json_error('No autenticado', 401);
        }

        $conn = get_db_connection();
        $stmt = $conn->prepare('SELECT COALESCE(MAX(id), 0) AS max_id FROM eventos WHERE empresa_id = ?');
        $stmt->bind_param('i', $empresa_id);
        $stmt->execute();
        $maxId = (int) ($stmt->get_result()->fetch_assoc()['max_id'] ?? 0);
        $stmt->close();

        set_section_last_seen_id($conn, $usuario_id, 'eventos', $maxId);
        json_success(['last_seen_item_id' => $maxId]);
    }

    private function obtenerAjax() {
        $id = (int) ($_GET['id'] ?? 0);
        $conn = get_db_connection();
        $usuario_id = (int)($_SESSION['usuario_id'] ?? 0);
        
        if ($usuario_id <= 0 || $id <= 0) {
            json_error('Usuario no autenticado o evento inválido', 400);
        }
        
        $stmt = $conn->prepare('SELECT id, nombre, descripcion, fecha, ubicacion, creado_por_id, creado_por_nombre FROM eventos WHERE id = ?');
        
        if (!$stmt) {
            json_error('Error en consulta: ' . $conn->error, 500);
        }
        
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $evento = $stmt->get_result()->fetch_assoc();
        
        if (!$evento) {
            json_error('Evento no encontrado', 404);
        }
        
        // No verificar permisos de creador para lectura - solo para edición
        // Simplemente devolver el evento
        json_success(['evento' => $evento]);
    }
    
    public function listar() {
        // Trae todos los eventos y los manda a la vista de lista.
        $conn = get_db_connection();
        $result = $conn->query('SELECT * FROM eventos ORDER BY fecha DESC');
        $eventos = $result->fetch_all(MYSQLI_ASSOC);
        require_once __DIR__ . '/../views/eventos/listar.php';
    }

    public function crear() {
        // Controla el formulario de creación de evento.
        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            require_post_csrf_or_json($_POST['csrf_token'] ?? '');

            $nombre = trim($_POST['nombre'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');
            $fecha = trim($_POST['fecha'] ?? '');
            $ubicacion = trim($_POST['ubicacion'] ?? '');

            // Valida campos obligatorios.
            if ($nombre !== '' && $fecha !== '') {
                $conn = get_db_connection();
                $creador_id = (int)($_SESSION['usuario_id'] ?? 0);
                $creador_nombre = $_SESSION['usuario_nombre'] ?? 'Usuario';
                $empresa_id = (int)($_SESSION['empresa_id'] ?? 1);
                
                $stmt = $conn->prepare('INSERT INTO eventos (nombre, descripcion, fecha, ubicacion, creado_por_id, creado_por_nombre, empresa_id) VALUES (?, ?, ?, ?, ?, ?, ?)');
                
                if (!$stmt) {
                    json_error('Error en la consulta: ' . $conn->error, 500);
                }
                
                $stmt->bind_param('sssissi', $nombre, $descripcion, $fecha, $ubicacion, $creador_id, $creador_nombre, $empresa_id);
                
                if ($stmt->execute()) {
                    json_success(['evento_id' => $conn->insert_id]);
                } else {
                    json_error('Error al crear evento: ' . $stmt->error, 500);
                }
            }

            $error = 'Completa el nombre y la fecha para guardar el evento.';
        }

        require_once __DIR__ . '/../views/eventos/crear.php';
    }

    public function editar() {
        // Carga y guarda cambios de un evento.
        $id = (int) ($_GET['id'] ?? 0);
        $conn = get_db_connection();
        $usuario_id = (int)($_SESSION['usuario_id'] ?? 0);
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            require_post_csrf_or_json($_POST['csrf_token'] ?? '');

            $nombre = trim($_POST['nombre'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');
            $fecha = trim($_POST['fecha'] ?? '');
            $ubicacion = trim($_POST['ubicacion'] ?? '');

            // Verificar que sea el creador
            $stmt_check = $conn->prepare('SELECT creado_por_id FROM eventos WHERE id = ?');
            
            if (!$stmt_check) {
                json_error('Error en consulta: ' . $conn->error, 500);
            }
            
            $stmt_check->bind_param('i', $id);
            $stmt_check->execute();
            $evento_check = $stmt_check->get_result()->fetch_assoc();
            
            if (!$evento_check || (int)$evento_check['creado_por_id'] !== $usuario_id) {
                json_error('No tienes permisos', 403);
            }

            if ($nombre !== '' && $fecha !== '') {
                $stmt = $conn->prepare('UPDATE eventos SET nombre = ?, descripcion = ?, fecha = ?, ubicacion = ? WHERE id = ?');
                
                if (!$stmt) {
                    json_error('Error en consulta: ' . $conn->error, 500);
                }
                
                $stmt->bind_param('ssssi', $nombre, $descripcion, $fecha, $ubicacion, $id);

                if ($stmt->execute()) {
                    json_success();
                } else {
                    json_error('Error al actualizar: ' . $stmt->error, 500);
                }
            } else {
                json_error('Completa los campos obligatorios', 422);
            }
        }

        // Trae el evento actual para mostrarlo en el formulario.
        $stmt = $conn->prepare('SELECT * FROM eventos WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $evento = $stmt->get_result()->fetch_assoc();
        require_once __DIR__ . '/../views/eventos/editar.php';
    }

    public function eliminar() {
        // Borra un evento cuando se pide su eliminación.
        $id = (int) ($_GET['id'] ?? 0);
        $conn = get_db_connection();
        $usuario_id = (int)($_SESSION['usuario_id'] ?? 0);

        require_post_csrf_or_json($_POST['csrf_token'] ?? '');
        
        if ($id > 0) {
            // Verificar que sea el creador
            $stmt_check = $conn->prepare('SELECT creado_por_id FROM eventos WHERE id = ?');
            
            if (!$stmt_check) {
                json_error('Error en consulta: ' . $conn->error, 500);
            }
            
            $stmt_check->bind_param('i', $id);
            $stmt_check->execute();
            $evento_check = $stmt_check->get_result()->fetch_assoc();
            
            if ($evento_check && (int)$evento_check['creado_por_id'] === $usuario_id) {
                $stmt = $conn->prepare('DELETE FROM eventos WHERE id = ?');
                
                if (!$stmt) {
                    json_error('Error en consulta: ' . $conn->error, 500);
                }
                
                $stmt->bind_param('i', $id);
                
                if ($stmt->execute()) {
                    json_success();
                } else {
                    json_error('Error al eliminar: ' . $stmt->error, 500);
                }
            } else {
                json_error('No tienes permisos', 403);
            }
        }
        
        json_error('Evento no válido', 400);
    }
}

?>
