<?php
include 'conexion.php';

header("Access-Control-Allow-Origin: http://localhost:4200");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// Manejar preflight OPTIONS
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// PUT - Cambiar contraseña de usuario
if ($_SERVER['REQUEST_METHOD'] == 'PUT') {
    $input = json_decode(file_get_contents("php://input"), true);
    
    $usuario_id = $input['usuario_id'] ?? '';
    $nueva_contrasena = $input['nueva_contrasena'] ?? '';
    
    if (empty($usuario_id) || empty($nueva_contrasena)) {
        echo json_encode(["success" => false, "error" => "Datos incompletos"]);
        exit();
    }
    
    // Encriptar la nueva contraseña
    $contrasena_encriptada = password_hash($nueva_contrasena, PASSWORD_DEFAULT);
    
    // Actualizar en la base de datos
    $sql = "UPDATE usuarios SET contraseña = ?, updated_at = NOW() WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $contrasena_encriptada, $usuario_id);
    
    if ($stmt->execute()) {
        // Registrar el cambio en un log (opcional)
        $log_sql = "INSERT INTO logs_contrasenas (usuario_id, accion, fecha) VALUES (?, 'Contraseña cambiada por administrador', NOW())";
        $log_stmt = $conn->prepare($log_sql);
        $log_stmt->bind_param("i", $usuario_id);
        $log_stmt->execute();
        
        echo json_encode(["success" => true, "mensaje" => "Contraseña actualizada correctamente"]);
    } else {
        echo json_encode(["success" => false, "error" => "Error al actualizar contraseña: " . $conn->error]);
    }
    exit();
}

// GET - Obtener historial de cambios de contraseña (opcional)
if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    $usuario_id = $_GET['usuario_id'] ?? '';
    
    if ($usuario_id) {
        // Obtener historial específico del usuario
        $sql = "SELECT * FROM logs_contrasenas WHERE usuario_id = ? ORDER BY fecha DESC LIMIT 10";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $usuario_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $historial = [];
        while($row = $result->fetch_assoc()) {
            $historial[] = $row;
        }
        
        echo json_encode(["success" => true, "historial" => $historial]);
    } else {
        // Obtener estadísticas generales
        $sql = "SELECT 
                COUNT(*) as total_usuarios,
                SUM(CASE WHEN updated_at > DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as contrasenas_recientes
                FROM usuarios";
        $result = $conn->query($sql);
        $estadisticas = $result->fetch_assoc();
        
        echo json_encode(["success" => true, "estadisticas" => $estadisticas]);
    }
    exit();
}

echo json_encode(["success" => false, "error" => "Método no permitido"]);
$conn->close();
?>