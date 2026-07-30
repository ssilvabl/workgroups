<?php

// Controlador de empleados: lista, crear, editar y borrar.
class EmpleadoController {
    public function listar() {
        $conn = get_db_connection();
        $result = $conn->query('SELECT * FROM empleados ORDER BY id DESC');
        $empleados = $result->fetch_all(MYSQLI_ASSOC);
        require_once __DIR__ . '/../views/empleados/listar.php';
    }

    public function crear() {
        // Controla el formulario de nuevo empleado.
        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
                $error = 'Solicitud no válida.';
                require_once __DIR__ . '/../views/empleados/crear.php';
                return;
            }

            $nombre = trim($_POST['nombre'] ?? '');
            $departamento = trim($_POST['departamento'] ?? '');
            $rol = trim($_POST['rol'] ?? '');

            if ($nombre !== '' && $departamento !== '' && $rol !== '') {
                $conn = get_db_connection();
                $stmt = $conn->prepare('INSERT INTO empleados (nombre, departamento, rol, estado) VALUES (?, ?, ?, ?)');
                $estado = 'Activo';
                $stmt->bind_param('ssss', $nombre, $departamento, $rol, $estado);
                $stmt->execute();

                $_SESSION['mensaje'] = 'Empleado agregado correctamente.';
                header('Location: ' . BASE_URL . '?page=empleados');
                exit;
            }

            $error = 'Completa todos los campos obligatorios para crear el empleado.';
        }

        require_once __DIR__ . '/../views/empleados/crear.php';
    }

    public function editar() {
        // Controla el formulario de edición de empleado.
        $id = (int) ($_GET['id'] ?? 0);
        $conn = get_db_connection();
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
                $error = 'Solicitud no válida.';
                $stmt = $conn->prepare('SELECT * FROM empleados WHERE id = ?');
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $empleado = $stmt->get_result()->fetch_assoc();
                require_once __DIR__ . '/../views/empleados/editar.php';
                return;
            }

            $nombre = trim($_POST['nombre'] ?? '');
            $departamento = trim($_POST['departamento'] ?? '');
            $rol = trim($_POST['rol'] ?? '');
            $estado = trim($_POST['estado'] ?? 'Activo');

            if ($nombre !== '' && $departamento !== '' && $rol !== '') {
                $stmt = $conn->prepare('UPDATE empleados SET nombre = ?, departamento = ?, rol = ?, estado = ? WHERE id = ?');
                $stmt->bind_param('ssssi', $nombre, $departamento, $rol, $estado, $id);
                $stmt->execute();

                $_SESSION['mensaje'] = 'Empleado actualizado correctamente.';
                header('Location: ' . BASE_URL . '?page=empleados');
                exit;
            }

            $error = 'Revisa los campos antes de guardar los cambios.';
        }

        // Carga los datos actuales del empleado.
        $stmt = $conn->prepare('SELECT * FROM empleados WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $empleado = $stmt->get_result()->fetch_assoc();
        require_once __DIR__ . '/../views/empleados/editar.php';
    }

    public function eliminar() {
        // Elimina un empleado por id.
        $id = (int) ($_GET['id'] ?? 0);
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            redirect_to(BASE_URL . '?page=empleados');
        }

        require_valid_csrf_or_redirect($_POST['csrf_token'] ?? '', BASE_URL . '?page=empleados');

        if ($id > 0) {
            $conn = get_db_connection();
            $stmt = $conn->prepare('DELETE FROM empleados WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
        }
        redirect_to(BASE_URL . '?page=empleados');
    }
}

?>
