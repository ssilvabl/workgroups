<?php

// Modelo de usuario con consultas simples.
// Nota: este modelo usa SQL sin preparación, así que hay que usarlo con cuidado.
class Usuario {
    private $conn;
    private $table = 'usuarios';
    
    public $id;
    public $nombre_empresa;
    public $nombre_completo;
    public $correo;
    public $contraseña;
    public $rol;
    public $plan;
    public $fecha_registro;
    
    public function __construct($conn) {
        $this->conn = $conn;
    }
    
    public function obtener($id) {
        $stmt = $this->conn->prepare("SELECT * FROM $this->table WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
    
    public function obtenerPorCorreo($correo) {
        $stmt = $this->conn->prepare("SELECT * FROM $this->table WHERE correo = ?");
        $stmt->bind_param('s', $correo);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
    
    public function crear() {
        $stmt = $this->conn->prepare("INSERT INTO $this->table (nombre_empresa, nombre_completo, correo, password, rol, plan, fecha_registro) VALUES (?, ?, ?, ?, ?, ?, NOW())");
        $password = $this->contraseña;
        $stmt->bind_param('ssssss', $this->nombre_empresa, $this->nombre_completo, $this->correo, $password, $this->rol, $this->plan);
        return $stmt->execute();
    }
    
    public function actualizar() {
        $stmt = $this->conn->prepare("UPDATE $this->table SET nombre_completo = ?, correo = ? WHERE id = ?");
        $stmt->bind_param('ssi', $this->nombre_completo, $this->correo, $this->id);
        return $stmt->execute();
    }
}

?>
