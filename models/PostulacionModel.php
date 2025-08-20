<?php
require_once __DIR__ . '/../config/Database.php';

class PostulacionModel {
    private $conn;

    private $allowedEstados = [
        'Postulando','Revisando','Entrevista Psicológica','Entrevista Personal','Seleccionado','Descartado'
    ];

    public function __construct() { $this->conn = (new Database())->getConnection(); }

    private function ofertaVigente($ofertaId) {
        $sql = "SELECT id FROM OfertaLaboral
                WHERE id=? AND estado='Vigente' AND (fecha_cierre IS NULL OR fecha_cierre >= CURDATE())";
        $st = $this->conn->prepare($sql);
        $st->execute([$ofertaId]);
        return (bool) $st->fetch();
    }

    public function create($candidatoId, $ofertaId) {
        // Transacción: validar integridad y crear
        $this->conn->beginTransaction();
        try {
            // chequear oferta vigente
            if (!$this->ofertaVigente($ofertaId)) {
                throw new InvalidArgumentException("La oferta no está vigente");
            }
            // chequear duplicado (mismo candidato + misma oferta)
            $st = $this->conn->prepare("SELECT id FROM Postulacion WHERE candidato_id=? AND oferta_laboral_id=? LIMIT 1");
            $st->execute([$candidatoId, $ofertaId]);
            if ($st->fetch()) throw new RuntimeException("Ya existe una postulación para esta oferta");

            $sql = "INSERT INTO Postulacion (candidato_id, oferta_laboral_id) VALUES (?,?)";
            $st = $this->conn->prepare($sql);
            $st->execute([$candidatoId, $ofertaId]);

            $id = $this->conn->lastInsertId();
            $this->conn->commit();
            return $this->getById($id);
        } catch (Throwable $e) {
            $this->conn->rollBack();
            throw $e;
        }
    }

    public function getById($id) {
        $st = $this->conn->prepare("SELECT * FROM Postulacion WHERE id=?");
        $st->execute([$id]);
        return $st->fetch();
    }

    public function listByOferta($ofertaId) {
        $sql = "SELECT p.*, u.nombre, u.apellido
                FROM Postulacion p JOIN Usuario u ON u.id=p.candidato_id
                WHERE p.oferta_laboral_id=? ORDER BY p.fecha_postulacion DESC";
        $st = $this->conn->prepare($sql);
        $st->execute([$ofertaId]);
        return $st->fetchAll();
    }

    public function listByCandidato($candidatoId) {
        $sql = "SELECT p.*, o.titulo, o.ubicacion
                FROM Postulacion p JOIN OfertaLaboral o ON o.id=p.oferta_laboral_id
                WHERE p.candidato_id=? ORDER BY p.fecha_postulacion DESC";
        $st = $this->conn->prepare($sql);
        $st->execute([$candidatoId]);
        return $st->fetchAll();
    }

    public function cambiarEstado($id, $estado, $comentario) {
        if (!in_array($estado, $this->allowedEstados)) {
            throw new InvalidArgumentException("estado_postulacion inválido");
        }
        $this->conn->beginTransaction();
        try {
            $st = $this->conn->prepare("UPDATE Postulacion SET estado_postulacion=?, comentario=? WHERE id=?");
            $st->execute([$estado, $comentario, $id]);
            $this->conn->commit();
            return $this->getById($id);
        } catch (Throwable $e) {
            $this->conn->rollBack();
            throw $e;
        }
    }
}
