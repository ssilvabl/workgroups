<?php

class EventoController {
    
    private $conn;
    
    public function __construct() {
        global $conn;
        $this->conn = $conn;
    }
    
    public function listar() {
        $sql = "SELECT * FROM eventos WHERE empresa_id = (SELECT empresa_id FROM usuarios WHERE id = {$_SESSION['usuario_id']})";
        $result = $this->conn->query($sql);
        $eventos = [];
        
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $eventos[] = $row;
            }
        }
        
        require_once '../app/views/eventos/listar.php';
    }
    
    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $titulo = $_POST['titulo'];
            $fecha = $_POST['fecha'];
            $ubicacion = $_POST['ubicacion'];
            
            $sql = "INSERT INTO eventos (titulo, fecha, ubicacion) VALUES ('$titulo', '$fecha', '$ubicacion')";
            $this->conn->query($sql);
        }
        require_once '../app/views/eventos/crear.php';
    }
}

?>
