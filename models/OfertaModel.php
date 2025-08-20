<?php
require_once __DIR__ . '/../config/Database.php';

class OfertaModel {
    private $conn;
    private $table = "OfertaLaboral";
    private $allowedEstados = ['Vigente','Cerrada','Baja'];
    private $allowedContratos = ['Indefinido','Temporal','Honorarios','Práctica'];

    public function __construct() { $this->conn = (new Database())->getConnection(); }

    public function list($filters = []) {
        $where = []; $params = [];
        if (!empty($filters['estado'])) {
            $where[] = "estado = ?";
            $params[] = $filters['estado'];
        }
        // Solo vigentes y sin cerrar expirada (opcional)
        if (!empty($filters['solo_publicas'])) {
            $where[] = "(estado='Vigente' AND (fecha_cierre IS NULL OR fecha_cierre >= CURDATE()))";
        }
        $sql = "SELECT * FROM {$this->table}" . ($where ? " WHERE ".implode(" AND ", $where) : "") . " ORDER BY fecha_publicacion DESC";
        $st = $this->conn->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public function getById($id) {
        $st = $this->conn->prepare("SELECT * FROM {$this->table} WHERE id = ?");
        $st->execute([$id]);
        return $st->fetch();
    }

    public function create($data) {
        // Validaciones básicas
        if (empty($data['titulo'])) throw new InvalidArgumentException("titulo requerido");
        if (!empty($data['tipo_contrato']) && !in_array($data['tipo_contrato'], $this->allowedContratos)) {
            throw new InvalidArgumentException("tipo_contrato inválido");
        }
        $sql = "INSERT INTO {$this->table}
                (titulo, descripcion, ubicacion, salario, tipo_contrato, fecha_cierre, reclutador_id)
                VALUES (:titulo,:descripcion,:ubicacion,:salario,:tipo_contrato,:fecha_cierre,:reclutador_id)";
        $st = $this->conn->prepare($sql);
        $st->execute([
            ":titulo" => $data['titulo'],
            ":descripcion" => $data['descripcion'] ?? null,
            ":ubicacion" => $data['ubicacion'] ?? null,
            ":salario" => $data['salario'] ?? null,
            ":tipo_contrato" => $data['tipo_contrato'] ?? 'Indefinido',
            ":fecha_cierre" => $data['fecha_cierre'] ?? null,
            ":reclutador_id" => $data['reclutador_id'] ?? 1, // demo
        ]);
        return $this->getById($this->conn->lastInsertId());
    }

    public function update($id, $data) {
        $oferta = $this->getById($id);
        if (!$oferta) throw new RuntimeException("Oferta no encontrada");

        if (!empty($data['tipo_contrato']) && !in_array($data['tipo_contrato'], $this->allowedContratos)) {
            throw new InvalidArgumentException("tipo_contrato inválido");
        }
        if (!empty($data['estado']) && !in_array($data['estado'], $this->allowedEstados)) {
            throw new InvalidArgumentException("estado inválido");
        }

        $sql = "UPDATE {$this->table} SET
            titulo=:titulo, descripcion=:descripcion, ubicacion=:ubicacion, salario=:salario,
            tipo_contrato=:tipo_contrato, fecha_cierre=:fecha_cierre, estado=:estado
            WHERE id=:id";
        $st = $this->conn->prepare($sql);
        $st->execute([
            ":titulo" => $data['titulo'] ?? $oferta['titulo'],
            ":descripcion" => $data['descripcion'] ?? $oferta['descripcion'],
            ":ubicacion" => $data['ubicacion'] ?? $oferta['ubicacion'],
            ":salario" => $data['salario'] ?? $oferta['salario'],
            ":tipo_contrato" => $data['tipo_contrato'] ?? $oferta['tipo_contrato'],
            ":fecha_cierre" => $data['fecha_cierre'] ?? $oferta['fecha_cierre'],
            ":estado" => $data['estado'] ?? $oferta['estado'],
            ":id" => $id
        ]);
        return $this->getById($id);
    }

    public function cambiarEstado($id, $estado) {
        if (!in_array($estado, $this->allowedEstados)) throw new InvalidArgumentException("estado inválido");
        $st = $this->conn->prepare("UPDATE {$this->table} SET estado=? WHERE id=?");
        $st->execute([$estado, $id]);
        return $this->getById($id);
    }

    public function postulacionesPorOferta($ofertaId) {
        $sql = "SELECT p.*, u.nombre, u.apellido, u.email
                FROM Postulacion p
                JOIN Usuario u ON u.id = p.candidato_id
                WHERE p.oferta_laboral_id = ?
                ORDER BY p.fecha_postulacion DESC";
        $st = $this->conn->prepare($sql);
        $st->execute([$ofertaId]);
        return $st->fetchAll();
    }
}
