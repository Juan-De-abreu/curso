<?php
// controllers/UsuarioController.php

require_once __DIR__ . '/../config/database.php';

class UsuarioController {

    // GET /api/usuarios
    public function getAll() {
        global $pdo;
        try {
            $stmt = $pdo->query("
                SELECT id, nombre, usuario, fechacreacion 
                FROM usuarios 
                ORDER BY nombre
            ");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($rows);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Error al obtener usuarios: ' . $e->getMessage()]);
        }
    }

    // GET /api/usuarios/:id
    public function getById($id) {
        global $pdo;
        try {
            $stmt = $pdo->prepare("
                SELECT id, nombre, usuario, fechacreacion 
                FROM usuarios 
                WHERE id = ?
            ");
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                http_response_code(404);
                echo json_encode(['message' => 'Usuario no encontrado']);
                return;
            }

            echo json_encode($row);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Error al obtener usuario: ' . $e->getMessage()]);
        }
    }

    // POST /api/usuarios
    public function create($data) {
        global $pdo;

        $nombre = $data['nombre'] ?? null;
        $usuario = $data['usuario'] ?? null;
        $clave = $data['clave'] ?? null;
        $fechacreacion = $data['fechacreacion'] ?? date('Y-m-d');

        // Validaciones
        if (!$nombre || !is_string($nombre) || trim($nombre) === '') {
            http_response_code(400);
            echo json_encode(['error' => 'El campo nombre es requerido']);
            return;
        }
        $nombre = trim($nombre);
        if (strlen($nombre) > 50) {
            http_response_code(400);
            echo json_encode(['error' => 'El nombre no puede exceder 50 caracteres']);
            return;
        }

        if (!$usuario || !is_string($usuario) || trim($usuario) === '') {
            http_response_code(400);
            echo json_encode(['error' => 'El campo usuario es requerido']);
            return;
        }
        $usuario = trim($usuario);
        if (strlen($usuario) > 50) {
            http_response_code(400);
            echo json_encode(['error' => 'El usuario no puede exceder 50 caracteres']);
            return;
        }

        if (!$clave || !is_string($clave) || strlen($clave) === 0) {
            http_response_code(400);
            echo json_encode(['error' => 'La clave es requerida']);
            return;
        }
        if (strlen($clave) > 20) {
            http_response_code(400);
            echo json_encode(['error' => 'La clave no puede exceder 20 caracteres']);
            return;
        }

        if ($fechacreacion && !strtotime($fechacreacion)) {
            http_response_code(400);
            echo json_encode(['error' => 'Fecha de creación no válida']);
            return;
        }

        try {
            // Verificar si el usuario (nombre de usuario) ya existe
            $stmt = $pdo->prepare("SELECT 1 FROM usuarios WHERE LOWER(TRIM(usuario)) = ?");
            $stmt->execute([strtolower($usuario)]);
            if ($stmt->fetch()) {
                http_response_code(400);
                echo json_encode(['error' => "El nombre de usuario \"{$usuario}\" ya está en uso"]);
                return;
            }

            // Insertar
            $stmt = $pdo->prepare("INSERT INTO usuarios (nombre, usuario, clave, fechacreacion) VALUES (?, ?, ?, ?)");
            $stmt->execute([$nombre, $usuario, $clave, $fechacreacion]);

            // Respuesta
            http_response_code(201);
            echo json_encode([
                'id' => $pdo->lastInsertId(),
                'nombre' => $nombre,
                'usuario' => $usuario,
                'fechacreacion' => $fechacreacion
            ]);
        } catch (Exception $e) {
            error_log('Error al crear usuario: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Error interno al crear el usuario']);
        }
    }

    // PUT /api/usuarios/:id
    public function update($id, $data) {
        global $pdo;

        $nombre = $data['nombre'] ?? null;
        $usuario = $data['usuario'] ?? null;
        $clave = $data['clave'] ?? null;
        $fechacreacion = $data['fechacreacion'] ?? null;

        if ($nombre === null && $usuario === null && $clave === null && $fechacreacion === null) {
            http_response_code(400);
            echo json_encode(['error' => 'Debe proporcionar al menos un campo para actualizar']);
            return;
        }

        try {
            $stmt = $pdo->prepare("SELECT usuario FROM usuarios WHERE id = ?");
            $stmt->execute([$id]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$existing) {
                http_response_code(404);
                echo json_encode(['message' => 'Usuario no encontrado']);
                return;
            }

            $updates = [];
            $values = [];

            if ($nombre !== null) {
                $nombre = trim($nombre);
                if ($nombre === '') {
                    http_response_code(400);
                    echo json_encode(['error' => 'Nombre no válido']);
                    return;
                }
                if (strlen($nombre) > 50) {
                    http_response_code(400);
                    echo json_encode(['error' => 'Nombre demasiado largo']);
                    return;
                }
                $updates[] = "nombre = ?";
                $values[] = $nombre;
            }

            if ($usuario !== null) {
                $usuario = trim($usuario);
                if ($usuario === '') {
                    http_response_code(400);
                    echo json_encode(['error' => 'Usuario no válido']);
                    return;
                }
                if (strlen($usuario) > 50) {
                    http_response_code(400);
                    echo json_encode(['error' => 'Usuario demasiado largo']);
                    return;
                }
                // Verificar duplicado
                $stmt = $pdo->prepare("SELECT 1 FROM usuarios WHERE LOWER(TRIM(usuario)) = ? AND id != ?");
                $stmt->execute([strtolower($usuario), $id]);
                if ($stmt->fetch()) {
                    http_response_code(400);
                    echo json_encode(['error' => "El usuario \"{$usuario}\" ya está en uso"]);
                    return;
                }
                $updates[] = "usuario = ?";
                $values[] = $usuario;
            }

            if ($clave !== null) {
                if (strlen($clave) === 0 || strlen($clave) > 20) {
                    http_response_code(400);
                    echo json_encode(['error' => 'La clave debe tener entre 1 y 20 caracteres']);
                    return;
                }
                $updates[] = "clave = ?";
                $values[] = $clave;
            }

            if ($fechacreacion !== null) {
                if (!strtotime($fechacreacion)) {
                    http_response_code(400);
                    echo json_encode(['error' => 'Fecha no válida']);
                    return;
                }
                $updates[] = "fechacreacion = ?";
                $values[] = $fechacreacion;
            }

            if (empty($updates)) {
                http_response_code(400);
                echo json_encode(['error' => 'No hay datos para actualizar']);
                return;
            }

            $values[] = $id;
            $sql = "UPDATE usuarios SET " . implode(', ', $updates) . " WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($values);

            echo json_encode(array_filter([
                'id' => (int)$id,
                'nombre' => $nombre,
                'usuario' => $usuario,
                'fechacreacion' => $fechacreacion
            ]));
        } catch (Exception $e) {
            error_log('Error al actualizar usuario: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Error interno']);
        }
    }

    // DELETE /api/usuarios/:id
    public function delete($id) {
        global $pdo;
        try {
            $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = ?");
            $stmt->execute([$id]);

            if ($stmt->rowCount() === 0) {
                http_response_code(404);
                echo json_encode(['message' => 'Usuario no encontrado']);
                return;
            }

            http_response_code(200);
            echo json_encode([
                'message' => 'Usuario eliminado con éxito',
                'id' => (int)$id
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Error al eliminar: ' . $e->getMessage()]);
        }
    }
}