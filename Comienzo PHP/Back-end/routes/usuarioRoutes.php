<?php
// routes/usuarioRoutes.php

require_once __DIR__ . '/../controllers/usuarioController.php';
require_once __DIR__ . '/../core/core.php';

$controller = new UsuarioController();

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];
$id = null;

// Extraer ID de la URL: /api/usuarios/5
$matches = [];
preg_match('/\/api\/usuarios\/(\d+)$/', $path, $matches);
if (!empty($matches)) {
    $id = (int)$matches[1];
}

// Obtener datos del cuerpo (POST/PUT)
$data = json_decode(file_get_contents('php://input'), true);

switch ($method) {
    case 'GET':
        if ($id) {
            $controller->getById($id);
        } else {
            $controller->getAll();
        }
        break;

    case 'POST':
        $controller->create($data);
        break;

    case 'PUT':
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'ID requerido en la URL (ej: /api/usuarios/5)']);
            break;
        }
        $controller->update($id, $data);
        break;

    case 'DELETE':
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'ID requerido en la URL (ej: /api/usuarios/5)']);
            break;
        }
        $controller->delete($id);
        break;

    default:
        http_response_code(405);
        echo json_encode(['error' => 'Método no permitido']);
}
?>