<?php
// index.php

// Habilitar CORS
require_once __DIR__ . '/./core/core.php';
// Incluir conexión
require_once 'config/database.php';

// Obtener la ruta
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Eliminar la base (/backjuegos) y limpiar barras
$basePath = '/backtareas';
$cleanPath = trim(str_replace($basePath, '', $path), '/');

// Rutas

if (preg_match('/^api\/tareas/', $cleanPath)) {
    require_once 'routes/tareaRoutes.php';
} elseif (preg_match('/^api\/usuarios/', $cleanPath)) {
    require_once 'routes/usuarioRoutes.php';
} elseif (preg_match('/^api\/tipotarea/', $cleanPath)) {
    require_once 'routes/tipotareaRoutes.php';
} else {
    if ($cleanPath === '') {
        // Mostrar archivo HTML estático con documentación
        header('Content-Type: text/html; charset=UTF-8');
        readfile(__DIR__ . '/views/index.html');
        exit;
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Ruta no encontrada']);
    }
}
?>