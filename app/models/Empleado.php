<?php

// Modelo de empleados.
// Hace consultas básicas sobre la tabla empleados.
class Empleado {
    private $conn;
    private $table = 'empleados';
    
    public $id;
    public $nombre;
    public $departamento;
    public $rol;
    public $estado;
    public $empresa_id;
    
    public function __construct($conn) {
        $this->conn = $conn;
    }
    
    public function listar($empresa_id) {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->table} WHERE empresa_id = ?");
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
        $stmt = $this->conn->prepare("INSERT INTO {$this->table} (nombre, departamento, rol, estado, empresa_id) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param('ssssi', $this->nombre, $this->departamento, $this->rol, $this->estado, $this->empresa_id);
        return $stmt->execute();
    }
    
    public function actualizar() {
        $stmt = $this->conn->prepare("UPDATE {$this->table} SET nombre = ?, departamento = ?, rol = ?, estado = ? WHERE id = ?");
        $stmt->bind_param('ssssi', $this->nombre, $this->departamento, $this->rol, $this->estado, $this->id);
        return $stmt->execute();
    }
    
    public function eliminar($id) {
        $stmt = $this->conn->prepare("DELETE FROM {$this->table} WHERE id = ?");
        $stmt->bind_param('i', $id);
        return $stmt->execute();
    }
}

?>
