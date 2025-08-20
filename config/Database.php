<?php
class Database {
    private $host = "localhost"; // <-- CORREGIDO: sin :8000
    private $db_name = "cliente_feliz";
    private $username = "root";
    private $password = "";
    private $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $dsn = "mysql:host={$this->host};dbname={$this->db_name};charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ];
            $this->conn = new PDO($dsn, $this->username, $this->password, $options);
            // Quita este echo después de probar
            echo "Conexión exitosa"; exit;
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(["error" => "DB connection failed", "detail" => $e->getMessage()]);
            exit;
        }
        return $this->conn;
    }
}
