<?php

// Controlador de eventos: ver evento, crear, editar y borrar.
class EventoController {
    
    public function index() {
        // Maneja peticiones AJAX
        header('Content-Type: application/json');
        $ajax = $_GET['ajax'] ?? null;
        
        if ($ajax === 'list') {
            $this->listarAjax();
        } elseif ($ajax === 'obtener') {
            $this->obtenerAjax();
        } else {
            echo json_encode(['success' => false, 'error' => 'Acción no válida']);
        }
        exit;
    }

    private function listarAjax() {
        $conn = get_db_connection();
        $empresa_id = $_SESSION['empresa_id'] ?? null;
        $usuario_id = $_SESSION['usuario_id'] ?? null;
        
        if (!$usuario_id) {
            echo json_encode(['success' => false, 'error' => 'No autenticado']);
            exit;
        }
        
        $stmt = $conn->prepare('SELECT id, nombre, descripcion, fecha, ubicacion, creado_por_id, creado_por_nombre, fecha_creacion FROM eventos WHERE empresa_id = ? ORDER BY fecha DESC');
        
        if (!$stmt) {
            echo json_encode(['success' => false, 'error' => 'Error en consulta: ' . $conn->error]);
            exit;
        }
        
        $stmt->bind_param('i', $empresa_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $eventos = $result->fetch_all(MYSQLI_ASSOC);
        
        echo json_encode(['success' => true, 'eventos' => $eventos ?: []]);
        exit;
    }

    private function obtenerAjax() {
        $id = (int) ($_GET['id'] ?? 0);
        $conn = get_db_connection();
        $usuario_id = (int)($_SESSION['usuario_id'] ?? 0);
        
        if ($usuario_id <= 0 || $id <= 0) {
            echo json_encode(['success' => false, 'error' => 'Usuario no autenticado o evento inválido']);
            exit;
        }
        
        $stmt = $conn->prepare('SELECT id, nombre, descripcion, fecha, ubicacion, creado_por_id, creado_por_nombre FROM eventos WHERE id = ?');
        
        if (!$stmt) {
            echo json_encode(['success' => false, 'error' => 'Error en consulta: ' . $conn->error]);
            exit;
        }
        
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $evento = $stmt->get_result()->fetch_assoc();
        
        if (!$evento) {
            echo json_encode(['success' => false, 'error' => 'Evento no encontrado']);
            exit;
        }
        
        // No verificar permisos de creador para lectura - solo para edición
        // Simplemente devolver el evento
        echo json_encode(['success' => true, 'evento' => $evento]);
        exit;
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
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'error' => 'Error en la consulta: ' . $conn->error]);
                    exit;
                }
                
                $stmt->bind_param('sssissi', $nombre, $descripcion, $fecha, $ubicacion, $creador_id, $creador_nombre, $empresa_id);
                
                if ($stmt->execute()) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => true, 'evento_id' => $conn->insert_id]);
                    exit;
                } else {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'error' => 'Error al crear evento: ' . $stmt->error]);
                    exit;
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
            $nombre = trim($_POST['nombre'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');
            $fecha = trim($_POST['fecha'] ?? '');
            $ubicacion = trim($_POST['ubicacion'] ?? '');

            // Verificar que sea el creador
            $stmt_check = $conn->prepare('SELECT creado_por_id FROM eventos WHERE id = ?');
            
            if (!$stmt_check) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'Error en consulta: ' . $conn->error]);
                exit;
            }
            
            $stmt_check->bind_param('i', $id);
            $stmt_check->execute();
            $evento_check = $stmt_check->get_result()->fetch_assoc();
            
            if (!$evento_check || (int)$evento_check['creado_por_id'] !== $usuario_id) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'No tienes permisos']);
                exit;
            }

            if ($nombre !== '' && $fecha !== '') {
                $stmt = $conn->prepare('UPDATE eventos SET nombre = ?, descripcion = ?, fecha = ?, ubicacion = ? WHERE id = ?');
                
                if (!$stmt) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'error' => 'Error en consulta: ' . $conn->error]);
                    exit;
                }
                
                $stmt->bind_param('ssssi', $nombre, $descripcion, $fecha, $ubicacion, $id);

                if ($stmt->execute()) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => true]);
                    exit;
                } else {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'error' => 'Error al actualizar: ' . $stmt->error]);
                    exit;
                }
            } else {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'Completa los campos obligatorios']);
                exit;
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
        
        if ($id > 0) {
            // Verificar que sea el creador
            $stmt_check = $conn->prepare('SELECT creado_por_id FROM eventos WHERE id = ?');
            
            if (!$stmt_check) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'Error en consulta: ' . $conn->error]);
                exit;
            }
            
            $stmt_check->bind_param('i', $id);
            $stmt_check->execute();
            $evento_check = $stmt_check->get_result()->fetch_assoc();
            
            if ($evento_check && (int)$evento_check['creado_por_id'] === $usuario_id) {
                $stmt = $conn->prepare('DELETE FROM eventos WHERE id = ?');
                
                if (!$stmt) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'error' => 'Error en consulta: ' . $conn->error]);
                    exit;
                }
                
                $stmt->bind_param('i', $id);
                
                if ($stmt->execute()) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => true]);
                    exit;
                } else {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'error' => 'Error al eliminar: ' . $stmt->error]);
                    exit;
                }
            } else {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'No tienes permisos']);
                exit;
            }
        }
        
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Evento no válido']);
        exit;
    }
}

?>
