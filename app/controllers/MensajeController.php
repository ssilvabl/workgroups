<?php

class MensajeController {
    
    private $conn;
    
    public function __construct() {
        global $conn;
        $this->conn = $conn;
    }
    
    public function index() {
        $sql = "SELECT * FROM mensajes WHERE usuario_id = {$_SESSION['usuario_id']} ORDER BY fecha_creacion DESC";
        $result = $this->conn->query($sql);
        $mensajes = [];
        
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $mensajes[] = $row;
            }
        }
        
        require_once '../app/views/mensajes/index.php';
    }
    
    public function enviar() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $contenido = $_POST['contenido'];
            $canal = $_POST['canal'];
            
            $sql = "INSERT INTO mensajes (usuario_id, contenido, canal, fecha_creacion) 
                    VALUES ({$_SESSION['usuario_id']}, '$contenido', '$canal', NOW())";
            $this->conn->query($sql);
        }
    }
}

?>
