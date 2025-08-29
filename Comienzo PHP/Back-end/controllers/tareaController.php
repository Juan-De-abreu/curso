<?php
// controllers/TareaController.php

require_once __DIR__ . '/../config/database.php';

class TareaController {

    // GET /api/tareas
    public function getAll() {
        global $pdo;
        try {
            $stmt = $pdo->query("
                SELECT 
                    t.id, t.idusuario, t.idtipodetarea, t.tarea, t.descripcion, 
                    t.completado, t.fechacreacion, t.fecharealizacion, u.nombre
                FROM tareas t inner join usuarios u on t.idusuario = u.id
                ORDER BY t.fechacreacion DESC
            ");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($rows);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Error al obtener tareas: ' . $e->getMessage()]);
        }
    }

    // GET /api/tareas/:id
    public function getById($id) {
        global $pdo;
        try {
            $stmt = $pdo->prepare("
                SELECT 
                    t.id, t.idusuario, t.idtipodetarea, t.tarea, t.descripcion, 
                    t.completado, t.fechacreacion, t.fecharealizacion
                FROM tareas t
                WHERE t.id = ?
            ");
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                http_response_code(404);
                echo json_encode(['message' => 'Tarea no encontrada']);
                return;
            }

            echo json_encode($row);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Error al obtener tarea: ' . $e->getMessage()]);
        }
    }

    // POST /api/tareas
    public function create($data) {
        global $pdo;

        // Extraer datos
        $idusuario = $data['idusuario'] ?? null;
        $idtipodetarea = $data['idtipodetarea'] ?? null;
        $tarea = $data['tarea'] ?? null;
        $descripcion = $data['descripcion'] ?? '';
        $completado = $data['completado'] ?? 'No'; // Por defecto 'No'
        $fechacreacion = $data['fechacreacion'] ?? date('Y-m-d'); // Hoy
        $fecharealizacion = $data['fecharealizacion'] ?? null;

        // Validaciones
        if (!is_numeric($idusuario) || $idusuario <= 0) {
            http_response_code(400);
            echo json_encode(['error' => 'idusuario es requerido y debe ser un número positivo']);
            return;
        }

        if (!is_numeric($idtipodetarea) || $idtipodetarea <= 0) {
            http_response_code(400);
            echo json_encode(['error' => 'idtipodetarea es requerido y debe ser un número positivo']);
            return;
        }

        if (!$tarea || !is_string($tarea) || trim($tarea) === '') {
            http_response_code(400);
            echo json_encode(['error' => 'El campo tarea es requerido']);
            return;
        }
        $tarea = trim($tarea);

        if (strlen($tarea) > 100) {
            http_response_code(400);
            echo json_encode(['error' => 'El campo tarea no puede exceder los 100 caracteres']);
            return;
        }

        if (strlen($descripcion) > 250) {
            http_response_code(400);
            echo json_encode(['error' => 'La descripción no puede exceder 250 caracteres']);
            return;
        }

        if (!in_array($completado, ['Si', 'No'])) {
            http_response_code(400);
            echo json_encode(['error' => 'completado debe ser "Si" o "No"']);
            return;
        }

        if (!strtotime($fechacreacion)) {
            http_response_code(400);
            echo json_encode(['error' => 'fechacreacion no es una fecha válida']);
            return;
        }

        if ($fecharealizacion !== null && !strtotime($fecharealizacion)) {
            http_response_code(400);
            echo json_encode(['error' => 'fecharealizacion no es una fecha válida']);
            return;
        }

        try {
            // Evitar duplicados: misma tarea, usuario, tipo y fecha
            $stmt = $pdo->prepare("
                SELECT 1 FROM tareas 
                WHERE idusuario = ? 
                  AND idtipodetarea = ? 
                  AND LOWER(TRIM(tarea)) = ? 
                  AND fechacreacion = ?
                LIMIT 1
            ");
            $stmt->execute([$idusuario, $idtipodetarea, strtolower($tarea), $fechacreacion]);

            if ($stmt->fetch()) {
                http_response_code(400);
                echo json_encode(['error' => 'Ya existe una tarea similar para este usuario y fecha']);
                return;
            }

            // Insertar
            $stmt = $pdo->prepare("
                INSERT INTO tareas 
                (idusuario, idtipodetarea, tarea, descripcion, completado, fechacreacion, fecharealizacion)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $idusuario,
                $idtipodetarea,
                $tarea,
                $descripcion,
                $completado,
                $fechacreacion,
                $fecharealizacion
            ]);

            // Respuesta
            http_response_code(201);
            echo json_encode([
                'id' => $pdo->lastInsertId(),
                'idusuario' => (int)$idusuario,
                'idtipodetarea' => (int)$idtipodetarea,
                'tarea' => $tarea,
                'descripcion' => $descripcion,
                'completado' => $completado,
                'fechacreacion' => $fechacreacion,
                'fecharealizacion' => $fecharealizacion
            ]);
        } catch (Exception $e) {
            error_log('Error al crear tarea: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Error interno al crear la tarea']);
        }
    }

    // PUT /api/tareas/:id
    public function update($id, $data) {
        global $pdo;

        // Campos opcionales
        $idusuario = $data['idusuario'] ?? null;
        $idtipodetarea = $data['idtipodetarea'] ?? null;
        $tarea = $data['tarea'] ?? null;
        $descripcion = $data['descripcion'] ?? null;
        $completado = $data['completado'] ?? null;
        $fechacreacion = $data['fechacreacion'] ?? null;
        $fecharealizacion = $data['fecharealizacion'] ?? null;

        // Verificar si hay algún campo para actualizar
        if (empty(array_filter($data))) {
            http_response_code(400);
            echo json_encode(['error' => 'No se proporcionaron datos para actualizar']);
            return;
        }

        try {
            // Verificar existencia
            $stmt = $pdo->prepare("SELECT * FROM tareas WHERE id = ?");
            $stmt->execute([$id]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$existing) {
                http_response_code(404);
                echo json_encode(['message' => 'Tarea no encontrada']);
                return;
            }

            $updates = [];
            $values = [];

            // Validar y preparar cada campo
            if ($idusuario !== null) {
                if (!is_numeric($idusuario) || $idusuario <= 0) {
                    http_response_code(400);
                    echo json_encode(['error' => 'idusuario debe ser un número positivo']);
                    return;
                }
                $updates[] = "idusuario = ?";
                $values[] = (int)$idusuario;
            }

            if ($idtipodetarea !== null) {
                if (!is_numeric($idtipodetarea) || $idtipodetarea <= 0) {
                    http_response_code(400);
                    echo json_encode(['error' => 'idtipodetarea debe ser un número positivo']);
                    return;
                }
                $updates[] = "idtipodetarea = ?";
                $values[] = (int)$idtipodetarea;
            }

            if ($tarea !== null) {
                $tarea = trim($tarea);
                if ($tarea === '') {
                    http_response_code(400);
                    echo json_encode(['error' => 'tarea no puede estar vacía']);
                    return;
                }
                if (strlen($tarea) > 100) {
                    http_response_code(400);
                    echo json_encode(['error' => 'tarea no puede exceder 100 caracteres']);
                    return;
                }

                // Evitar duplicado (excepto si es la misma tarea)
                $stmt = $pdo->prepare("
                    SELECT 1 FROM tareas 
                    WHERE idusuario = ? 
                      AND idtipodetarea = ? 
                      AND LOWER(TRIM(tarea)) = ? 
                      AND fechacreacion = ? 
                      AND id != ?
                    LIMIT 1
                ");
                $stmt->execute([
                    $existing['idusuario'],
                    $existing['idtipodetarea'],
                    strtolower($tarea),
                    $existing['fechacreacion'],
                    $id
                ]);
                if ($stmt->fetch()) {
                    http_response_code(400);
                    echo json_encode(['error' => 'Ya existe una tarea similar para este usuario y fecha']);
                    return;
                }
                $updates[] = "tarea = ?";
                $values[] = $tarea;
            }

            if ($descripcion !== null) {
                if (strlen($descripcion) > 250) {
                    http_response_code(400);
                    echo json_encode(['error' => 'La descripción no puede exceder 250 caracteres']);
                    return;
                }
                $updates[] = "descripcion = ?";
                $values[] = $descripcion;
            }

            if ($completado !== null) {
                if (!in_array($completado, ['Si', 'No'])) {
                    http_response_code(400);
                    echo json_encode(['error' => 'completado debe ser "Si" o "No"']);
                    return;
                }
                $updates[] = "completado = ?";
                $values[] = $completado;
            }

            if ($fechacreacion !== null) {
                if (!strtotime($fechacreacion)) {
                    http_response_code(400);
                    echo json_encode(['error' => 'fechacreacion no es una fecha válida']);
                    return;
                }
                $updates[] = "fechacreacion = ?";
                $values[] = $fechacreacion;
            }

            if ($fecharealizacion !== null) {
                if ($fecharealizacion !== '' && !strtotime($fecharealizacion)) {
                    http_response_code(400);
                    echo json_encode(['error' => 'fecharealizacion no es una fecha válida']);
                    return;
                }
                $updates[] = "fecharealizacion = ?";
                $values[] = $fecharealizacion ?: null;
            }

            if (empty($updates)) {
                http_response_code(400);
                echo json_encode(['error' => 'No hay datos válidos para actualizar']);
                return;
            }

            // Ejecutar actualización
            $values[] = $id;
            $sql = "UPDATE tareas SET " . implode(', ', $updates) . " WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($values);

            // Respuesta
            $response = [
                'id' => (int)$id,
                'idusuario' => $idusuario ?? $existing['idusuario'],
                'idtipodetarea' => $idtipodetarea ?? $existing['idtipodetarea'],
                'tarea' => $tarea ?? $existing['tarea'],
                'descripcion' => $descripcion ?? $existing['descripcion'],
                'completado' => $completado ?? $existing['completado'],
                'fechacreacion' => $fechacreacion ?? $existing['fechacreacion'],
                'fecharealizacion' => $fecharealizacion ?? $existing['fecharealizacion']
            ];

            echo json_encode($response);
        } catch (Exception $e) {
            error_log('Error al actualizar tarea: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Error interno al actualizar la tarea']);
        }
    }

    // DELETE /api/tareas/:id
    public function delete($id) {
        global $pdo;
        try {
            $stmt = $pdo->prepare("DELETE FROM tareas WHERE id = ?");
            $stmt->execute([$id]);

            if ($stmt->rowCount() === 0) {
                http_response_code(404);
                echo json_encode(['message' => 'Tarea no encontrada']);
                return;
            }

            http_response_code(200);
            echo json_encode([
                'message' => 'Tarea eliminada con éxito',
                'id' => (int)$id
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Error al eliminar: ' . $e->getMessage()]);
        }
    }
}