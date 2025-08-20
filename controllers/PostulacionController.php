<?php
require_once __DIR__ . '/../models/PostulacionModel.php';
require_once __DIR__ . '/../models/Usuario.php';
require_once __DIR__ . '/../views/jsonResponse.php';

class PostulacionController {
    private $model;
    private $user;

    public function __construct($user) {
        $this->model = new PostulacionModel();
        $this->user = $user;
    }

    public function store($body) {
        if ($this->user['rol'] !== 'Candidato') {
            jsonResponse(["error" => "Solo candidatos pueden postular"], 403);
        }
        $p = $this->model->create($this->user['id'], $body['oferta_laboral_id']);
        jsonResponse($p, 201);
    }

    public function byCandidato($query) {
        if ($this->user['rol'] !== 'Candidato') {
            jsonResponse(["error" => "Solo candidatos pueden ver sus postulaciones"], 403);
        }
        $rows = $this->model->listByCandidato($this->user['id']);
        jsonResponse($rows);
    }

    public function cambiarEstado($id, $body) {
        if ($this->user['rol'] !== 'Reclutador') {
            jsonResponse(["error" => "Solo reclutadores pueden cambiar estados"], 403);
        }
        $estado = $body['estado_postulacion'] ?? null;
        $coment = $body['comentario'] ?? null;
        $p = $this->model->cambiarEstado($id, $estado, $coment);
        jsonResponse($p);
    }
}

