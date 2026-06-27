<?php

// Controlador de documentos: lista, crear, editar y borrar.
class DocumentoController {
    public function listar() {
        $conn = get_db_connection();
        $result = $conn->query('SELECT * FROM documentos ORDER BY id DESC');
        $documentos = $result->fetch_all(MYSQLI_ASSOC);
        require_once '../app/views/documentos/listar.php';
    }

    public function crear() {
        // Controla el formulario para subir un documento nuevo.
        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nombre = trim($_POST['nombre'] ?? '');
            $area = trim($_POST['area'] ?? '');
            $fecha = trim($_POST['fecha'] ?? '');
            if ($nombre !== '' && $area !== '' && $fecha !== '') {
                $conn = get_db_connection();
                $stmt = $conn->prepare('INSERT INTO documentos (nombre, area, fecha) VALUES (?, ?, ?)');
                $stmt->bind_param('sss', $nombre, $area, $fecha);
                $stmt->execute();
                $_SESSION['mensaje'] = 'Documento creado correctamente.';
                header('Location: ' . BASE_URL . '?page=documentos');
                exit;
            }
            $error = 'Completa el nombre, el área y la fecha para guardar el documento.';
        }
        require_once '../app/views/documentos/crear.php';
    }

    public function editar() {
        // Controla la edición de un documento existente.
        $id = (int) ($_GET['id'] ?? 0);
        $conn = get_db_connection();
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nombre = trim($_POST['nombre'] ?? '');
            $area = trim($_POST['area'] ?? '');
            $fecha = trim($_POST['fecha'] ?? '');
            if ($nombre !== '' && $area !== '' && $fecha !== '') {
                $stmt = $conn->prepare('UPDATE documentos SET nombre = ?, area = ?, fecha = ? WHERE id = ?');
                $stmt->bind_param('sssi', $nombre, $area, $fecha, $id);
                $stmt->execute();
                $_SESSION['mensaje'] = 'Documento actualizado correctamente.';
                header('Location: ' . BASE_URL . '?page=documentos');
                exit;
            }
            $error = 'Revisa los campos antes de guardar los cambios.';
        }

        // Trae el documento actual y muestra el formulario con datos.
        $stmt = $conn->prepare('SELECT * FROM documentos WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $documento = $stmt->get_result()->fetch_assoc();
        require_once '../app/views/documentos/editar.php';
    }

    public function eliminar() {
        // Borra un documento si existe id.
        $id = (int) ($_GET['id'] ?? 0);
        if ($id > 0) {
            $conn = get_db_connection();
            $stmt = $conn->prepare('DELETE FROM documentos WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
        }
        header('Location: ' . BASE_URL . '?page=documentos');
        exit;
    }
}

?>
