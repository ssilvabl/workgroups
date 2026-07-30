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
        $stmt = $this->conn->prepare("SELECT * FROM {$this->table} WHERE empresa_id = ? ORDER BY fecha_creacion DESC");
        $stmt->bind_param('i', $empresa_id);
        $stmt->execute();
        return $stmt->get_result();
    }
    
    public function obtener($id) {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->table} WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
    
    public function crear() {
        $stmt = $this->conn->prepare("INSERT INTO {$this->table} (nombre, area, ruta_archivo, fecha_creacion, empresa_id) VALUES (?, ?, ?, NOW(), ?)");
        $stmt->bind_param('sssi', $this->nombre, $this->area, $this->ruta_archivo, $this->empresa_id);
        return $stmt->execute();
    }
}

?>
