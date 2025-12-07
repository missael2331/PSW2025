<?php
// backend/pedidos_cliente.php
header('Access-Control-Allow-Origin: http://localhost:4200');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit();
}

require_once 'conexion.php';

try {
    $db = Database::getInstance()->getConnection();
    
    // Obtener el ID del usuario desde los parámetros GET
    $usuario_id = $_GET['usuario_id'] ?? null;
    
    if (!$usuario_id) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => 'ID de usuario requerido'
        ]);
        exit();
    }

    // Consulta para obtener solo los pedidos del usuario específico
    $sql = "SELECT p.*, u.nombre as usuario_nombre, u.apellido as usuario_apellido 
            FROM pedidos p 
            LEFT JOIN usuarios u ON p.usuario_id = u.id 
            WHERE p.usuario_id = :usuario_id
            ORDER BY p.fecha_pedido DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->bindParam(':usuario_id', $usuario_id);
    $stmt->execute();
    
    $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Formatear respuesta
    foreach ($pedidos as &$pedido) {
        $pedido['id'] = (int)$pedido['id'];
        $pedido['usuario_id'] = (int)$pedido['usuario_id'];
        $pedido['total'] = floatval($pedido['total']);
        $pedido['subtotal'] = floatval($pedido['subtotal']);
        $pedido['iva'] = floatval($pedido['iva']);
    }
    
    echo json_encode($pedidos);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Error al cargar pedidos: ' . $e->getMessage()
    ]);
}
?>