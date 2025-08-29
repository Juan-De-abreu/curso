<?php
// controllers/TipoTareaController.php

require_once __DIR__ . '/../config/database.php';

class TipoTareaController {

    // GET /api/tipodetarea
    public function getAll() {
        global $pdo;
        try {
            $stmt = $pdo->query("SELECT id, nombre, descripcion FROM tipodetarea ORDER BY nombre");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($rows);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Error al obtener tipos de tarea: ' . $e->getMessage()]);
        }
    }

    // GET /api/tipodetarea/:id
    public function getById($id) {
        global $pdo;
        try {
            $stmt = $pdo->prepare("SELECT id, nombre, descripcion FROM tipodetarea WHERE id = ?");
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                http_response_code(404);
                echo json_encode(['message' => 'Tipo de tarea no encontrado']);
                return;
            }

            echo json_encode($row);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Error al obtener tipo de tarea: ' . $e->getMessage()]);
        }
    }

    // POST /api/tipodetarea
    public function create($data) {
        global $pdo;

        $nombre = $data['nombre'] ?? null;
        $descripcion = $data['descripcion'] ?? '';

        // Validaciones
        if (!$nombre || !is_string($nombre) || trim($nombre) === '') {
            http_response_code(400);
            echo json_encode(['error' => 'El campo nombre es requerido']);
            return;
        }
        $nombre = trim($nombre);

        if (strlen($nombre) > 100) {
            http_response_code(400);
            echo json_encode(['error' => 'El nombre no puede exceder 100 caracteres']);
            return;
        }

        if (strlen($descripcion) > 250) {
            http_response_code(400);
            echo json_encode(['error' => 'La descripción no puede exceder 250 caracteres']);
            return;
        }

        try {
            // Evitar duplicados (case-insensitive)
            $stmt = $pdo->prepare("SELECT 1 FROM tipodetarea WHERE LOWER(TRIM(nombre)) = ?");
            $stmt->execute([strtolower($nombre)]);
            if ($stmt->fetch()) {
                http_response_code(400);
                echo json_encode(['error' => "Ya existe un tipo de tarea con nombre \"{$nombre}\""]);
                return;
            }

            // Insertar
            $stmt = $pdo->prepare("INSERT INTO tipodetarea (nombre, descripcion) VALUES (?, ?)");
            $stmt->execute([$nombre, $descripcion]);

            // Respuesta
            http_response_code(201);
            echo json_encode([
                'id' => $pdo->lastInsertId(),
                'nombre' => $nombre,
                'descripcion' => $descripcion
            ]);
        } catch (Exception $e) {
            error_log('Error al crear tipo de tarea: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Error interno al crear el tipo de tarea']);
        }
    }

    // PUT /api/tipodetarea/:id
    public function update($id, $data) {
        global $pdo;

        $nombre = $data['nombre'] ?? null;
        $descripcion = $data['descripcion'] ?? null;

        // Verificar que haya al menos un campo
        if ($nombre === null && $descripcion === null) {
            http_response_code(400);
            echo json_encode(['error' => 'Debe proporcionar al menos nombre o descripcion']);
            return;
        }

        try {
            // Verificar existencia
            $stmt = $pdo->prepare("SELECT nombre FROM tipodetarea WHERE id = ?");
            $stmt->execute([$id]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$existing) {
                http_response_code(404);
                echo json_encode(['message' => 'Tipo de tarea no encontrado']);
                return;
            }

            $updates = [];
            $values = [];

            // Validar y preparar nombre
            if ($nombre !== null && trim($nombre) !== '') {
                $nombreLimpio = trim($nombre);
                if (strlen($nombreLimpio) > 100) {
                    http_response_code(400);
                    echo json_encode(['error' => 'Nombre no puede exceder 100 caracteres']);
                    return;
                }
                // Evitar duplicado (excepto el actual)
                $stmt = $pdo->prepare("SELECT 1 FROM tipodetarea WHERE LOWER(TRIM(nombre)) = ? AND id != ?");
                $stmt->execute([strtolower($nombreLimpio), $id]);
                if ($stmt->fetch()) {
                    http_response_code(400);
                    echo json_encode(['error' => "Ya existe un tipo de tarea con nombre \"{$nombreLimpio}\""]);
                    return;
                }
                $updates[] = "nombre = ?";
                $values[] = $nombreLimpio;
            }

            // Descripción
            if ($descripcion !== null) {
                if (strlen($descripcion) > 250) {
                    http_response_code(400);
                    echo json_encode(['error' => 'Descripción no puede exceder 250 caracteres']);
                    return;
                }
                $updates[] = "descripcion = ?";
                $values[] = $descripcion;
            }

            // ¿Hay algo que actualizar?
            if (empty($updates)) {
                http_response_code(400);
                echo json_encode(['error' => 'No hay datos válidos para actualizar']);
                return;
            }

            // Ejecutar
            $values[] = $id;
            $sql = "UPDATE tipodetarea SET " . implode(', ', $updates) . " WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($values);

            // Respuesta
            $response = [
                'id' => (int)$id,
                'nombre' => $nombre ?? $existing['nombre'],
                'descripcion' => $descripcion ?? $existing['descripcion']
            ];
            echo json_encode($response);
        } catch (Exception $e) {
            error_log('Error al actualizar tipo de tarea: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Error interno al actualizar']);
        }
    }

    // DELETE /api/tipodetarea/:id
    public function delete($id) {
        global $pdo;
        try {
            $stmt = $pdo->prepare("DELETE FROM tipodetarea WHERE id = ?");
            $stmt->execute([$id]);

            if ($stmt->rowCount() === 0) {
                http_response_code(404);
                echo json_encode(['message' => 'Tipo de tarea no encontrado']);
                return;
            }

            http_response_code(200);
            echo json_encode([
                'message' => 'Tipo de tarea eliminado con éxito',
                'id' => (int)$id
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Error al eliminar: ' . $e->getMessage()]);
        }
    }
}