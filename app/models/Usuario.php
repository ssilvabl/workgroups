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
        $sql = "SELECT * FROM $this->table WHERE id = $id";
        return $this->conn->query($sql)->fetch_assoc();
    }
    
    public function obtenerPorCorreo($correo) {
        $sql = "SELECT * FROM $this->table WHERE correo = '$correo'";
        return $this->conn->query($sql)->fetch_assoc();
    }
    
    public function crear() {
        $sql = "INSERT INTO $this->table (nombre_empresa, nombre_completo, correo, contraseña, rol, plan, fecha_registro)
                VALUES ('$this->nombre_empresa', '$this->nombre_completo', '$this->correo', '$this->contraseña', '$this->rol', '$this->plan', NOW())";
        return $this->conn->query($sql);
    }
    
    public function actualizar() {
        $sql = "UPDATE $this->table SET nombre_completo = '$this->nombre_completo', correo = '$this->correo' WHERE id = $this->id";
        return $this->conn->query($sql);
    }
}

?>
