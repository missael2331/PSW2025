<?php
// backend/get_productos.php
header('Access-Control-Allow-Origin: http://localhost:4200');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');

// CAMBIA ESTA LÍNEA - usa conexion.php en lugar de models/Database.php
require_once 'conexion.php';

try {
    $db = Database::getInstance()->getConnection();
    
    // Consulta para obtener productos con información de equipos
    $sql = "SELECT 
                p.id,
                p.nombre,
                p.descripcion,
                p.precio,
                p.stock as existencia,
                p.imagen1 as imagen_url,
                p.estado,
                p.talla,
                p.tipo,
                p.material,
                p.color,
                e.nombre as equipo_nombre,
                l.nombre as liga_nombre
            FROM productos p
            LEFT JOIN equipos e ON p.equipo_id = e.id
            LEFT JOIN ligas l ON e.liga_id = l.id
            WHERE p.estado = 'disponible' 
            ORDER BY p.created_at DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute();
    
    $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Formatear la respuesta
    foreach ($productos as &$producto) {
        $producto['id'] = (int)$producto['id'];
        $producto['precio'] = floatval($producto['precio']);
        $producto['existencia'] = intval($producto['existencia']);
        
        // Si no hay imagen, usar una por defecto
        if (empty($producto['imagen_url'])) {
            $producto['imagen_url'] = 'assets/default-product.png';
        }
    }
    
    echo json_encode($productos);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Error al cargar productos: ' . $e->getMessage()
    ]);
}
?>