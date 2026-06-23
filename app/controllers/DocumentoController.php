<?php

class DocumentoController {
    
    private $conn;
    
    public function __construct() {
        global $conn;
        $this->conn = $conn;
    }
    
    public function listar() {
        $sql = "SELECT * FROM documentos WHERE empresa_id = (SELECT empresa_id FROM usuarios WHERE id = {$_SESSION['usuario_id']})";
        $result = $this->conn->query($sql);
        $documentos = [];
        
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $documentos[] = $row;
            }
        }
        
        require_once '../app/views/documentos/listar.php';
    }
}

?>
