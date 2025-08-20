<?php
require_once __DIR__ . '/../models/Usuario.php';
require_once __DIR__ . '/../views/jsonResponse.php';

class UsuarioController {
    public function store($data) {
        // Validar datos mínimos
        if (empty($data['nombre']) || empty($data['apellido']) || empty($data['email']) || empty($data['contraseña'])) {
            jsonResponse(['error' => 'Faltan datos obligatorios'], 400);
        }

        $usuarioModel = new Usuario();

        // Verificar si el email ya existe
        if ($usuarioModel->findByEmail($data['email'])) {
            jsonResponse(['error' => 'El email ya está registrado'], 409);
        }

        // Insertar usuario (ajusta los campos según tu base de datos)
        $sql = "INSERT INTO Usuario (nombre, apellido, email, `contraseña`, rol, estado)
                VALUES (?, ?, ?, ?, ?, ?)";
        $st = $usuarioModel->conn->prepare($sql);
        $ok = $st->execute([
            $data['nombre'],
            $data['apellido'],
            $data['email'],
            password_hash($data['contraseña'], PASSWORD_DEFAULT),
            $data['rol'] ?? 'Candidato',
            'Activo'
        ]);

        if ($ok) {
            jsonResponse(['mensaje' => 'Usuario registrado correctamente'], 201);
        } else {
            jsonResponse(['error' => 'Error al registrar usuario'], 500);
        }
    }
}
