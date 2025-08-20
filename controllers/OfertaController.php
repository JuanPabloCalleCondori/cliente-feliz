<?php
require_once __DIR__ . '/../models/OfertaModel.php';
require_once __DIR__ . '/../views/jsonResponse.php';

class OfertaController {
    private $model;
    private $user; // usuario logueado

    public function __construct($user) {
        $this->model = new OfertaModel();
        $this->user = $user;
    }

    public function store($body) {
        if ($this->user['rol'] !== 'Reclutador') {
            jsonResponse(["error" => "Solo reclutadores pueden crear ofertas"], 403);
        }
        $body['reclutador_id'] = $this->user['id']; // fuerza el ID
        $oferta = $this->model->create($body);
        jsonResponse($oferta, 201);
    }

    public function update($id, $body) {
        if ($this->user['rol'] !== 'Reclutador') {
            jsonResponse(["error" => "Solo reclutadores pueden editar ofertas"], 403);
        }
        $oferta = $this->model->update($id, $body);
        jsonResponse($oferta);
    }

    public function cambiarEstado($id, $body) {
        if ($this->user['rol'] !== 'Reclutador') {
            jsonResponse(["error" => "Solo reclutadores pueden dar de baja ofertas"], 403);
        }
        $estado = $body['estado'] ?? null;
        $oferta = $this->model->cambiarEstado($id, $estado);
        jsonResponse($oferta);
    }

    public function postulantesPorOferta($id) {
        if ($this->user['rol'] !== 'Reclutador') {
            jsonResponse(["error" => "Solo reclutadores pueden ver postulantes"], 403);
        }
        $rows = $this->model->postulacionesPorOferta($id);
        jsonResponse($rows);
    }

    public function index($query) {
        // Candidatos pueden ver solo vigentes
        if ($this->user['rol'] === 'Candidato') {
            $query['estado'] = 'Vigente';
        }
        $data = $this->model->list($query);
        jsonResponse($data);
    }
}

