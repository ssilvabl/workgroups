<?php

// Controlador de la parte pública del sitio: inicio, planes y contacto.
class HomeController {
    
    public function index() {
        // Muestra la página principal.
        require_once __DIR__ . '/../views/home/index.php';
    }
    
    public function planes() {
        // Público: vista de planes. Administrador: CRUD de planes.
        $isLogged = isset($_SESSION['usuario_id']);
        $isAdmin = isset($_SESSION['usuario_rol']) && $_SESSION['usuario_rol'] === 'administrador';

        // Usuarios logueados no administradores no deben ver esta página.
        if ($isLogged && !$isAdmin) {
            header('Location: ' . BASE_URL . '?page=inicio');
            exit;
        }

        $conn = get_db_connection();

        if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = trim($_POST['crud_action'] ?? '');
            if ($action === 'create') {
                $this->createPlan($conn);
            } elseif ($action === 'update') {
                $this->updatePlan($conn);
            } elseif ($action === 'delete') {
                $this->deletePlan($conn);
            }

            header('Location: ' . BASE_URL . '?page=planes');
            exit;
        }

        if ($isAdmin) {
            $result = $conn->query('SELECT * FROM planes ORDER BY orden ASC, id ASC');
        } else {
            $result = $conn->query('SELECT * FROM planes WHERE activo = 1 ORDER BY orden ASC, id ASC');
        }
        $planes = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

        require_once __DIR__ . '/../views/home/planes.php';
    }

    private function createPlan(mysqli $conn) {
        $nombre = trim($_POST['nombre'] ?? '');
        $precio = trim($_POST['precio'] ?? '');
        $colaboradores = trim($_POST['colaboradores'] ?? '');
        $caracteristicas = trim($_POST['caracteristicas'] ?? '');
        $cta_texto = trim($_POST['cta_texto'] ?? 'Contactar Ventas');
        $cta_url = trim($_POST['cta_url'] ?? '');
        $orden = (int)($_POST['orden'] ?? 0);
        $destacado = isset($_POST['destacado']) ? 1 : 0;
        $activo = isset($_POST['activo']) ? 1 : 0;

        if ($nombre === '' || $precio === '' || $colaboradores === '' || $caracteristicas === '' || $cta_url === '') {
            return;
        }

        $stmt = $conn->prepare('INSERT INTO planes (nombre, precio, colaboradores, caracteristicas, cta_texto, cta_url, destacado, orden, activo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        if (!$stmt) return;
        $stmt->bind_param('ssssssiii', $nombre, $precio, $colaboradores, $caracteristicas, $cta_texto, $cta_url, $destacado, $orden, $activo);
        $stmt->execute();
        $stmt->close();
    }

    private function updatePlan(mysqli $conn) {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) return;

        $nombre = trim($_POST['nombre'] ?? '');
        $precio = trim($_POST['precio'] ?? '');
        $colaboradores = trim($_POST['colaboradores'] ?? '');
        $caracteristicas = trim($_POST['caracteristicas'] ?? '');
        $cta_texto = trim($_POST['cta_texto'] ?? 'Contactar Ventas');
        $cta_url = trim($_POST['cta_url'] ?? '');
        $orden = (int)($_POST['orden'] ?? 0);
        $destacado = isset($_POST['destacado']) ? 1 : 0;
        $activo = isset($_POST['activo']) ? 1 : 0;

        if ($nombre === '' || $precio === '' || $colaboradores === '' || $caracteristicas === '' || $cta_url === '') {
            return;
        }

        $stmt = $conn->prepare('UPDATE planes SET nombre = ?, precio = ?, colaboradores = ?, caracteristicas = ?, cta_texto = ?, cta_url = ?, destacado = ?, orden = ?, activo = ? WHERE id = ?');
        if (!$stmt) return;
        $stmt->bind_param('ssssssiiii', $nombre, $precio, $colaboradores, $caracteristicas, $cta_texto, $cta_url, $destacado, $orden, $activo, $id);
        $stmt->execute();
        $stmt->close();
    }

    private function deletePlan(mysqli $conn) {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) return;

        $stmt = $conn->prepare('DELETE FROM planes WHERE id = ?');
        if (!$stmt) return;
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
    }
    
    public function contacto() {
        $contactStatus = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
                $contactStatus = ['type' => 'error', 'message' => 'La solicitud no es válida. Recarga la página e inténtalo de nuevo.'];
            } else {
                $nombre = trim($_POST['nombre'] ?? '');
                $correo = trim($_POST['correo'] ?? '');
                $mensaje = trim($_POST['mensaje'] ?? '');
                if ($nombre === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL) || $mensaje === '') {
                    $contactStatus = ['type' => 'error', 'message' => 'Completa todos los campos con información válida.'];
                } else {
                    try {
                        $conn = get_db_connection();
                        $stmt = $conn->prepare('INSERT INTO contactos (nombre, correo, mensaje) VALUES (?, ?, ?)');
                        $stmt->bind_param('sss', $nombre, $correo, $mensaje);
                        $stmt->execute();
                        $stmt->close();
                        $contactStatus = ['type' => 'success', 'message' => 'Tu mensaje fue enviado correctamente. Nuestro equipo lo revisará pronto.'];
                    } catch (Throwable $e) {
                        $contactStatus = ['type' => 'error', 'message' => 'No fue posible enviar el mensaje. Inténtalo nuevamente.'];
                    }
                }
            }
        }
        require_once __DIR__ . '/../views/home/contacto.php';
    }
}

?>
