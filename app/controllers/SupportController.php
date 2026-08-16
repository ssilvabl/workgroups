<?php

// Controlador para soporte y solicitudes de tickets.
class SupportController {
    public function soporte() {
        $conn = get_db_connection();
        $usuario_id = $_SESSION['usuario_id'] ?? null;
        $usuario_nombre = $_SESSION['usuario_nombre'] ?? 'Usuario';
        $usuario_rol = $_SESSION['usuario_rol'] ?? 'colaborador';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $asunto = trim($_POST['asunto'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');
            if ($asunto !== '' && $descripcion !== '') {
                $destino_id = null;
                $destino_nombre = null;
                $destino_rol = 'administrador';
                $estado = 'Pendiente';
                $stmt = $conn->prepare('INSERT INTO solicitudes (origen_id, origen_nombre, origen_rol, destino_id, destino_nombre, destino_rol, asunto, descripcion, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->bind_param('ississsss', $usuario_id, $usuario_nombre, $usuario_rol, $destino_id, $destino_nombre, $destino_rol, $asunto, $descripcion, $estado);
                $stmt->execute();
                set_flash('soporte', 'Solicitud enviada correctamente.');
                header('Location: ' . BASE_URL . '?page=soporte');
                exit;
            }
        }

        require_once __DIR__ . '/../views/support/soporte.php';
    }

    public function solicitudes() {
        $conn = get_db_connection();
        $usuario_id = (int)($_SESSION['usuario_id'] ?? 0);
        $usuario_rol = $_SESSION['usuario_rol'] ?? 'colaborador';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = trim($_POST['action'] ?? '');
            $solicitud_id = (int)($_POST['solicitud_id'] ?? 0);
            $observaciones = trim((string)($_POST['observaciones'] ?? ''));

            if ($solicitud_id > 0) {
                if ($usuario_rol === 'administrador' && $action === 'update_estado') {
                    $nuevo_estado = trim($_POST['estado'] ?? 'Pendiente');
                    $allowed = ['Pendiente', 'En revisión', 'Completada'];
                    if (in_array($nuevo_estado, $allowed, true) && $observaciones !== '') {
                        $stmt = $conn->prepare('UPDATE solicitudes SET estado = ?, observaciones = ? WHERE id = ?');
                        $stmt->bind_param('ssi', $nuevo_estado, $observaciones, $solicitud_id);
                        $stmt->execute();
                        set_flash('solicitudes', 'Estado actualizado correctamente.');
                    }
                }

                if (($usuario_rol === 'empresa' || $usuario_rol === 'colaborador') && $action === 'cancelar') {
                    $observaciones = trim((string)($_POST['observaciones'] ?? ''));
                    $stmt_check = $conn->prepare('SELECT origen_id, estado FROM solicitudes WHERE id = ? LIMIT 1');
                    $stmt_check->bind_param('i', $solicitud_id);
                    $stmt_check->execute();
                    $row = $stmt_check->get_result()->fetch_assoc();
                    if ($row && (int)$row['origen_id'] === $usuario_id && $row['estado'] !== 'Completada' && $observaciones !== '') {
                        $estado_cancelado = 'Cancelada';
                        $stmt_upd = $conn->prepare('UPDATE solicitudes SET estado = ?, observaciones = ? WHERE id = ?');
                        $stmt_upd->bind_param('ssi', $estado_cancelado, $observaciones, $solicitud_id);
                        $stmt_upd->execute();
                        set_flash('solicitudes', 'Solicitud cancelada.');
                    }
                }
            }

            header('Location: ' . BASE_URL . '?page=solicitudes');
            exit;
        }

        if ($usuario_rol === 'administrador') {
            $result = $conn->query("SELECT * FROM solicitudes WHERE origen_rol = 'empresa' ORDER BY fecha_creacion DESC");
        } else {
            $stmt = $conn->prepare('SELECT * FROM solicitudes WHERE origen_id = ? ORDER BY fecha_creacion DESC');
            $stmt->bind_param('i', $usuario_id);
            $stmt->execute();
            $result = $stmt->get_result();
        }

        $solicitudes = $result->fetch_all(MYSQLI_ASSOC);
        require_once __DIR__ . '/../views/support/solicitudes.php';
    }
}
