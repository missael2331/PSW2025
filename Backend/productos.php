<?php
// backend/productos.php

// HEADERS CORS PRIMERO
header("Access-Control-Allow-Origin: http://localhost:4200");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// Manejar preflight OPTIONS
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Usar tu conexión PDO
require_once 'conexion.php';

try {
    $db = Database::getInstance()->getConnection();
    
    // GET - Obtener todos los productos
    if ($_SERVER['REQUEST_METHOD'] == 'GET') {
        $sql = "SELECT * FROM productos";
        $stmt = $db->prepare($sql);
        $stmt->execute();
        
        $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode($productos);
        exit;
    }

    // Leer datos de entrada para otras operaciones
    $input = file_get_contents("php://input");
    $data = json_decode($input, true);

    // DELETE via POST
    if (isset($data['action']) && $data['action'] == 'delete' && isset($data['id'])) {
        $id = $data['id'];
        
        // Validar que el ID sea numérico
        if (!is_numeric($id)) {
            echo json_encode(["success" => false, "error" => "ID invalido"]);
            exit;
        }
        
        // Verificar si el producto existe
        $check_sql = "SELECT id FROM productos WHERE id = ?";
        $check_stmt = $db->prepare($check_sql);
        $check_stmt->execute([$id]);
        
        if ($check_stmt->rowCount() === 0) {
            echo json_encode(["success" => false, "error" => "Producto no encontrado"]);
            exit;
        }
        
        // Eliminar el producto
        $sql = "DELETE FROM productos WHERE id = ?";
        $stmt = $db->prepare($sql);
        
        if ($stmt->execute([$id])) {
            echo json_encode(["success" => true, "message" => "Producto eliminado correctamente"]);
        } else {
            echo json_encode(["success" => false, "error" => "Error al eliminar producto"]);
        }
        exit;
    }

    // POST - Crear producto
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && (!isset($data['action']) || $data['action'] != 'delete')) {
        $sql = "INSERT INTO productos (nombre, descripcion, precio, stock, tipo, talla, equipo_id, estado) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $db->prepare($sql);
        
        $success = $stmt->execute([
            $data['nombre'],
            $data['descripcion'], 
            $data['precio'],
            $data['stock'],
            $data['tipo'],
            $data['talla'],
            $data['equipo_id'],
            $data['estado']
        ]);
        
        if ($success) {
            echo json_encode(["success" => true, "message" => "Producto creado", "id" => $db->lastInsertId()]);
        } else {
            echo json_encode(["success" => false, "error" => "Error al crear producto"]);
        }
        exit;
    }

    // PUT - Actualizar producto
    if ($_SERVER['REQUEST_METHOD'] == 'PUT') {
        $id = $data['id'];
        
        $sql = "UPDATE productos SET nombre=?, descripcion=?, precio=?, stock=?, tipo=?, talla=?, equipo_id=?, estado=? WHERE id=?";
        $stmt = $db->prepare($sql);
        
        $success = $stmt->execute([
            $data['nombre'],
            $data['descripcion'],
            $data['precio'],
            $data['stock'],
            $data['tipo'],
            $data['talla'],
            $data['equipo_id'],
            $data['estado'],
            $id
        ]);
        
        if ($success) {
            echo json_encode(["success" => true, "message" => "Producto actualizado"]);
        } else {
            echo json_encode(["success" => false, "error" => "Error al actualizar producto"]);
        }
        exit;
    }

    // Si no coincide con ningún método
    echo json_encode(["error" => "Metodo no soportado"]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "error" => "Error del servidor: " . $e->getMessage()]);
}
?>