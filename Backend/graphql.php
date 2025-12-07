<?php
require_once 'conexion.php';
header("Access-Control-Allow-Origin: http://localhost:4200");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $query = $input['query'] ?? '';
    
    // Simulación de resolvers GraphQL
    if (strpos($query, 'productos') !== false) {
        $sql = "SELECT * FROM productos WHERE estado = 1";
        $result = $conn->query($sql);
        $productos = [];
        
        while($row = $result->fetch_assoc()) {
            $productos[] = $row;
        }
        
        echo json_encode([
            'data' => [
                'productos' => $productos
            ]
        ]);
    }
}
?>