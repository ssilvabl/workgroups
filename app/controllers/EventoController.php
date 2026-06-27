<?php

// Controlador de eventos: ver evento, crear, editar y borrar.
class EventoController {
    public function listar() {
        // Trae todos los eventos y los manda a la vista de lista.
        $conn = get_db_connection();
        $result = $conn->query('SELECT * FROM eventos ORDER BY fecha DESC');
        $eventos = $result->fetch_all(MYSQLI_ASSOC);
        require_once '../app/views/eventos/listar.php';
    }

    public function crear() {
        // Controla el formulario de creación de evento.
        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $titulo = trim($_POST['titulo'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');
            $fecha = trim($_POST['fecha'] ?? '');
            $ubicacion = trim($_POST['ubicacion'] ?? '');

            // Valida campos obligatorios.
            if ($titulo !== '' && $fecha !== '' && $ubicacion !== '') {
                $conn = get_db_connection();
                $stmt = $conn->prepare('INSERT INTO eventos (titulo, descripcion, fecha, ubicacion) VALUES (?, ?, ?, ?)');
                $stmt->bind_param('ssss', $titulo, $descripcion, $fecha, $ubicacion);
                $stmt->execute();

                $_SESSION['mensaje'] = 'Evento creado correctamente.';
                header('Location: ' . BASE_URL . '?page=eventos');
                exit;
            }

            $error = 'Completa el título, la fecha y la ubicación para guardar el evento.';
        }

        require_once '../app/views/eventos/crear.php';
    }

    public function editar() {
        // Carga y guarda cambios de un evento.
        $id = (int) ($_GET['id'] ?? 0);
        $conn = get_db_connection();
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $titulo = trim($_POST['titulo'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');
            $fecha = trim($_POST['fecha'] ?? '');
            $ubicacion = trim($_POST['ubicacion'] ?? '');

            if ($titulo !== '' && $fecha !== '' && $ubicacion !== '') {
                $stmt = $conn->prepare('UPDATE eventos SET titulo = ?, descripcion = ?, fecha = ?, ubicacion = ? WHERE id = ?');
                $stmt->bind_param('ssssi', $titulo, $descripcion, $fecha, $ubicacion, $id);
                $stmt->execute();

                $_SESSION['mensaje'] = 'Evento actualizado correctamente.';
                header('Location: ' . BASE_URL . '?page=eventos');
                exit;
            }

            $error = 'Revisa los campos obligatorios antes de guardar.';
        }

        // Trae el evento actual para mostrarlo en el formulario.
        $stmt = $conn->prepare('SELECT * FROM eventos WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $evento = $stmt->get_result()->fetch_assoc();
        require_once '../app/views/eventos/editar.php';
    }

    public function eliminar() {
        // Borra un evento cuando se pide su eliminación.
        $id = (int) ($_GET['id'] ?? 0);
        if ($id > 0) {
            $conn = get_db_connection();
            $stmt = $conn->prepare('DELETE FROM eventos WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
        }
        header('Location: ' . BASE_URL . '?page=eventos');
        exit;
    }
}

?>
