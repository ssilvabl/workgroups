<?php

// Modelo de eventos.
// Consulta eventos y guarda nuevos registros.
class Evento {
    private $conn;
    private $table = 'eventos';
    
    public $id;
    public $titulo;
    public $descripcion;
    public $fecha;
    public $ubicacion;
    public $empresa_id;
    
    public function __construct($conn) {
        $this->conn = $conn;
    }
    
    public function listar($empresa_id) {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->table} WHERE empresa_id = ? ORDER BY fecha DESC");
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
        $stmt = $this->conn->prepare("INSERT INTO {$this->table} (titulo, descripcion, fecha, ubicacion, empresa_id) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param('ssssi', $this->titulo, $this->descripcion, $this->fecha, $this->ubicacion, $this->empresa_id);
        return $stmt->execute();
    }
}

?>
