<?php

// Modelo de documentos.
// Trabaja con la tabla de documentos y guarda metadatos.
class Documento {
    private $conn;
    private $table = 'documentos';
    
    public $id;
    public $nombre;
    public $area;
    public $ruta_archivo;
    public $fecha_creacion;
    public $empresa_id;
    
    public function __construct($conn) {
        $this->conn = $conn;
    }
    
    public function listar($empresa_id) {
        $sql = "SELECT * FROM $this->table WHERE empresa_id = $empresa_id ORDER BY fecha_creacion DESC";
        return $this->conn->query($sql);
    }
    
    public function obtener($id) {
        $sql = "SELECT * FROM $this->table WHERE id = $id";
        return $this->conn->query($sql)->fetch_assoc();
    }
    
    public function crear() {
        $sql = "INSERT INTO $this->table (nombre, area, ruta_archivo, fecha_creacion, empresa_id)
                VALUES ('$this->nombre', '$this->area', '$this->ruta_archivo', NOW(), $this->empresa_id)";
        return $this->conn->query($sql);
    }
}

?>
