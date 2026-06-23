<?php

class EmpleadoController {
    
    private $conn;
    
    public function __construct() {
        global $conn;
        $this->conn = $conn;
    }
    
    public function listar() {
        $sql = "SELECT * FROM empleados WHERE empresa_id = (SELECT empresa_id FROM usuarios WHERE id = {$_SESSION['usuario_id']})";
        $result = $this->conn->query($sql);
        $empleados = [];
        
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $empleados[] = $row;
            }
        }
        
        require_once '../app/views/empleados/listar.php';
    }
    
    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $nombre = $_POST['nombre'];
            $departamento = $_POST['departamento'];
            $rol = $_POST['rol'];
            
            $sql = "INSERT INTO empleados (nombre, departamento, rol, estado) VALUES ('$nombre', '$departamento', '$rol', 'Activo')";
            $this->conn->query($sql);
        }
        require_once '../app/views/empleados/crear.php';
    }
}

?>
