<?php

// Controlador de mensajería interna.
// Aquí se cargan mensajes y se publica un nuevo mensaje en el canal.
class MensajeController {
    public function index() {
        // Carga los mensajes del chat y muestra la vista.
        $conn = get_db_connection();
        $result = $conn->query('SELECT * FROM mensajes ORDER BY id DESC');
        $mensajes = $result->fetch_all(MYSQLI_ASSOC);
        $grupos = [
            ['id' => 1, 'nombre' => 'Marketing', 'miembros' => 12],
            ['id' => 2, 'nombre' => 'RRHH', 'miembros' => 8],
            ['id' => 3, 'nombre' => 'Tecnología', 'miembros' => 15]
        ];
        // Canales y chats privados de ejemplo.
        $privados = [
            ['id' => 1, 'nombre' => 'Ana López', 'estado' => 'En línea'],
            ['id' => 2, 'nombre' => 'Carlos Ramírez', 'estado' => 'Disponible'],
            ['id' => 3, 'nombre' => 'Laura Gómez', 'estado' => 'Ocupado']
        ];
        require_once '../app/views/mensajes/index.php';
    }

    public function enviar() {
        // Recibe el formulario de mensaje y guarda el texto.
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $contenido = trim($_POST['contenido'] ?? '');
            $canal = trim($_POST['canal'] ?? 'General');
            if ($contenido !== '') {
                $conn = get_db_connection();
                $usuario = $_SESSION['usuario_nombre'] ?? 'Usuario';
                $stmt = $conn->prepare('INSERT INTO mensajes (usuario, contenido, canal) VALUES (?, ?, ?)');
                $stmt->bind_param('sss', $usuario, $contenido, $canal);
                $stmt->execute();
                $_SESSION['mensaje'] = 'Mensaje enviado correctamente.';
            }
            header('Location: ' . BASE_URL . '?page=mensajes');
            exit;
        }
    }
}

?>
