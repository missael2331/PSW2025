<?php
header("Access-Control-Allow-Origin: http://localhost:4200");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

$servername = "localhost";
$username = "root";
$password = "";
$database = "futbolshop_completa";

$conn = new mysqli($servername, $username, $password, $database);

if ($conn->connect_error) {
    $response = ["success" => false, "error" => "Conexion fallida: " . $conn->connect_error];
    echo json_encode($response);
    exit();
}

$input = file_get_contents("php://input");
$data = json_decode($input, true);

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    $response = ["success" => false, "error" => "Metodo no permitido. Use POST"];
    echo json_encode($response);
    exit();
}

if (!isset($data['id']) || !is_numeric($data['id'])) {
    $response = ["success" => false, "error" => "ID invalido o faltante"];
    echo json_encode($response);
    exit();
}

$id = intval($data['id']);

try {
    // Verificar si el producto existe
    $check_sql = "SELECT id, nombre FROM productos WHERE id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("i", $id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows === 0) {
        $response = ["success" => false, "error" => "Producto no encontrado"];
        echo json_encode($response);
        exit();
    }
    
    $producto = $check_result->fetch_assoc();
    $check_stmt->close();

    // INICIAR TRANSACCIÓN
    $conn->begin_transaction();

    // 1. Eliminar de resenas (si existe)
    $delete_resenas_sql = "DELETE FROM resenas WHERE producto_id = ?";
    $delete_resenas_stmt = $conn->prepare($delete_resenas_sql);
    $delete_resenas_stmt->bind_param("i", $id);
    $delete_resenas_stmt->execute();
    $delete_resenas_stmt->close();

    // 2. Eliminar de carrito
    $delete_carrito_sql = "DELETE FROM carrito WHERE producto_id = ?";
    $delete_carrito_stmt = $conn->prepare($delete_carrito_sql);
    $delete_carrito_stmt->bind_param("i", $id);
    $delete_carrito_stmt->execute();
    $delete_carrito_stmt->close();

    // 3. Eliminar de detalles_pedido
    $delete_detalles_sql = "DELETE FROM detalles_pedido WHERE producto_id = ?";
    $delete_detalles_stmt = $conn->prepare($delete_detalles_sql);
    $delete_detalles_stmt->bind_param("i", $id);
    $delete_detalles_stmt->execute();
    $delete_detalles_stmt->close();

    // 4. Finalmente eliminar el producto
    $delete_producto_sql = "DELETE FROM productos WHERE id = ?";
    $delete_producto_stmt = $conn->prepare($delete_producto_sql);
    $delete_producto_stmt->bind_param("i", $id);
    
    if ($delete_producto_stmt->execute()) {
        // CONFIRMAR TRANSACCIÓN
        $conn->commit();
        $response = [
            "success" => true, 
            "message" => "Producto '{$producto['nombre']}' eliminado correctamente"
        ];
        echo json_encode($response);
    } else {
        // REVERTIR TRANSACCIÓN EN CASO DE ERROR
        $conn->rollback();
        $response = ["success" => false, "error" => "Error al eliminar producto: " . $delete_producto_stmt->error];
        echo json_encode($response);
    }
    
    $delete_producto_stmt->close();
    
} catch (Exception $e) {
    // REVERTIR TRANSACCIÓN EN CASO DE EXCEPCIÓN
    if ($conn) {
        $conn->rollback();
    }
    $response = ["success" => false, "error" => "Excepcion: " . $e->getMessage()];
    echo json_encode($response);
}

$conn->close();
?>