<?php
// --- Configuración CORS ---
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-User-Id, X-User-Role");
header("Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

// --- Includes ---
require_once __DIR__ . '/views/jsonResponse.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/UsuarioController.php';
require_once __DIR__ . '/controllers/OfertaController.php';
require_once __DIR__ . '/controllers/PostulacionController.php';

// --- Helpers ---
$method = $_SERVER['REQUEST_METHOD'];
$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$base   = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
$path   = trim(preg_replace('#^'.$base.'#', '', $uri), '/');
$seg    = $path ? explode('/', $path) : [];

function getJsonInput() {
    $raw = file_get_contents('php://input');
    return $raw ? json_decode($raw, true) : [];
}

// --- Rutas públicas (sin autenticación) ---
// Ruta raíz
if (empty($seg)) {
    jsonResponse(["mensaje" => "API Cliente Feliz"], 200);
    exit;
}

// Registro de candidatos
if ($seg[0] === 'usuarios' && $method === 'POST') {
    $data = getJsonInput();
    if (isset($data['rol']) && $data['rol'] === 'Candidato') {
        (new UsuarioController())->store($data);
        exit;
    }
}

// Login
if ($seg[0] === 'login' && $method === 'POST') {
    (new AuthController())->login(getJsonInput());
    exit;
}

// --- A partir de aquí, todo requiere autenticación ---
$headers = function_exists('getallheaders') ? getallheaders() : [];
$auth = $headers['Authorization'] ?? $headers['authorization'] ?? '';
if ($auth !== 'Bearer 12345678') {
    jsonResponse(["error" => "No autorizado"], 401);
}
$loggedUser = [
    "id" => $headers['X-User-Id'] ?? null,
    "rol" => $headers['X-User-Role'] ?? null
];
if (!$loggedUser['id'] || !$loggedUser['rol']) {
    jsonResponse(["error" => "Faltan cabeceras X-User-Id y X-User-Role"], 401);
}

// --- Rutas protegidas ---

//  Ofertas
if ($seg && $seg[0] === 'ofertas') {
    $ctrl = new OfertaController($loggedUser);

    if ($method === 'GET' && count($seg) === 1)  { $ctrl->index($_GET); }
    if ($method === 'POST' && count($seg) === 1) { $ctrl->store(getJsonInput()); }

    if ($method === 'PUT' && isset($seg[1])) {
        $ctrl->update((int)$seg[1], getJsonInput());
    }
    if ($method === 'PATCH' && isset($seg[1], $seg[2]) && $seg[2]==='estado') {
        $ctrl->cambiarEstado((int)$seg[1], getJsonInput());
    }
    if ($method === 'GET' && isset($seg[1], $seg[2]) && $seg[2]==='postulaciones') {
        $ctrl->postulantesPorOferta((int)$seg[1]);
    }
}

//  Postulaciones
if ($seg && $seg[0] === 'postulaciones') {
    $ctrl = new PostulacionController($loggedUser);

    if ($method === 'POST' && count($seg) === 1) { $ctrl->store(getJsonInput()); }
    if ($method === 'GET'  && count($seg) === 1) { $ctrl->byCandidato($_GET); }

    if ($method === 'PATCH' && isset($seg[1], $seg[2]) && $seg[2]==='estado') {
        $ctrl->cambiarEstado((int)$seg[1], getJsonInput());
    }
}

// --- Fallback ---
jsonResponse(["error" => "Ruta no encontrada"], 404);
    if ($method === 'PATCH' && isset($seg[1], $seg[2]) && $seg[2]==='estado') {
        $ctrl->cambiarEstado((int)$seg[1], getJsonInput());
    }
// --- Fallback ---
jsonResponse(["error" => "Ruta no encontrada"], 404);


