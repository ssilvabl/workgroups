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
        $sql = "SELECT * FROM $this->table WHERE empresa_id = $empresa_id ORDER BY fecha DESC";
        return $this->conn->query($sql);
    }
    
    public function obtener($id) {
        $sql = "SELECT * FROM $this->table WHERE id = $id";
        return $this->conn->query($sql)->fetch_assoc();
    }
    
    public function crear() {
        $sql = "INSERT INTO $this->table (titulo, descripcion, fecha, ubicacion, empresa_id)
                VALUES ('$this->titulo', '$this->descripcion', '$this->fecha', '$this->ubicacion', $this->empresa_id)";
        return $this->conn->query($sql);
    }
}

?>
