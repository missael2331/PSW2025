<?php
// backend/pedidos.php

// HEADERS para CORS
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

    // GET - Obtener todos los pedidos
    if ($_SERVER['REQUEST_METHOD'] == 'GET') {
        $sql = "SELECT p.*, u.nombre as usuario_nombre, u.apellido as usuario_apellido 
                FROM pedidos p 
                LEFT JOIN usuarios u ON p.usuario_id = u.id 
                ORDER BY p.fecha_pedido DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute();
        
        $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode($pedidos);
        exit();
    }

    // PUT - Actualizar estado del pedido
    if ($_SERVER['REQUEST_METHOD'] == 'PUT') {
        $input = file_get_contents("php://input");
        $data = json_decode($input, true);
        
        if (isset($data['id']) && isset($data['estado'])) {
            $estados_permitidos = ['pendiente', 'confirmado', 'enviado', 'entregado', 'cancelado'];
            
            if (!in_array($data['estado'], $estados_permitidos)) {
                http_response_code(400);
                echo json_encode(["success" => false, "error" => "Estado no válido"]);
                exit();
            }
            
            $sql = "UPDATE pedidos SET estado = ?, updated_at = NOW() WHERE id = ?";
            $stmt = $db->prepare($sql);
            $success = $stmt->execute([$data['estado'], $data['id']]);
            
            if ($success) {
                echo json_encode(["success" => true, "mensaje" => "Estado del pedido actualizado correctamente"]);
            } else {
                echo json_encode(["success" => false, "error" => "Error al actualizar estado"]);
            }
        } else {
            echo json_encode(["success" => false, "error" => "Datos incompletos"]);
        }
        exit();
    }

    // Método no permitido
    http_response_code(405);
    echo json_encode(["success" => false, "error" => "Método no permitido"]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "error" => "Error del servidor: " . $e->getMessage()]);
}
?>