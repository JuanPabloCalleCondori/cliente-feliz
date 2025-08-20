<?php
require_once __DIR__ . '/../models/Usuario.php';
require_once __DIR__ . '/../views/jsonResponse.php';

class AuthController {
    public function login($body) {
        $email = $body['email'] ?? null;
        $pass  = $body['password'] ?? null;

        if (!$email || !$pass) {
            jsonResponse(["error" => "email y password requeridos"], 400);
        }

        $u = (new Usuario())->findByEmail($email);
        if (!$u) {
            jsonResponse(["error" => "Usuario no encontrado o inactivo"], 404);
        }

        if ($pass !== ($u['contrasena'] ?? '')) {
            jsonResponse(["error" => "Credenciales inválidas"], 401);
        }

        // Respuesta con id y rol
        jsonResponse([
            "token" => "12345678",   // token simple de demo
            "user"  => [
                "id" => $u['id'],
                "nombre" => $u['nombre'],
                "apellido" => $u['apellido'],
                "rol" => $u['rol']
            ]
        ]);
    }
}
