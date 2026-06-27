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
        $sql = "SELECT * FROM $this->table WHERE empresa_id = $empresa_id";
        return $this->conn->query($sql);
    }
    
    public function obtener($id) {
        $sql = "SELECT * FROM $this->table WHERE id = $id";
        return $this->conn->query($sql)->fetch_assoc();
    }
    
    public function crear() {
        $sql = "INSERT INTO $this->table (nombre, departamento, rol, estado, empresa_id)
                VALUES ('$this->nombre', '$this->departamento', '$this->rol', '$this->estado', $this->empresa_id)";
        return $this->conn->query($sql);
    }
    
    public function actualizar() {
        $sql = "UPDATE $this->table SET nombre = '$this->nombre', departamento = '$this->departamento', rol = '$this->rol', estado = '$this->estado' WHERE id = $this->id";
        return $this->conn->query($sql);
    }
    
    public function eliminar($id) {
        $sql = "DELETE FROM $this->table WHERE id = $id";
        return $this->conn->query($sql);
    }
}

?>
