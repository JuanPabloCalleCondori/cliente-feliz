<?php
require_once __DIR__ . '/../config/Database.php';

class Usuario {
    private $conn;
    private $table = "Usuario"; // respeta el nombre del SQL

    public function __construct() { $this->conn = (new Database())->getConnection(); }

    public function findByEmail($email) {
        $sql = "SELECT id, nombre, apellido, email, rol, estado, `contraseña` AS contrasena
                FROM {$this->table} WHERE email = ? AND estado = 'Activo' LIMIT 1";
        $st = $this->conn->prepare($sql);
        $st->execute([$email]);
        return $st->fetch();
    }

    public function existsById($id) {
        $st = $this->conn->prepare("SELECT id FROM {$this->table} WHERE id = ? LIMIT 1");
        $st->execute([$id]);
        return (bool) $st->fetch();
    }
}
