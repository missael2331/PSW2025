<?php
// backend/usuarios.php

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

$foto_perfil = null;
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '../uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $fileName = uniqid() . '_' . basename($_FILES['foto']['name']);
        $uploadFile = $uploadDir . $fileName;
        
        if (move_uploaded_file($_FILES['foto']['tmp_name'], $uploadFile)) {
            $foto_perfil = $fileName;
        }
    }
    
    if ($foto_perfil) {
        $sql = "UPDATE usuarios SET nombre=?, correo=?, telefono=?, direccion=?, foto_perfil=? WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssi", $data['nombre'], $data['correo'], $data['telefono'], $data['direccion'], $foto_perfil, $data['id']);
    } else {
        $sql = "UPDATE usuarios SET nombre=?, correo=?, telefono=?, direccion=? WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssi", $data['nombre'], $data['correo'], $data['telefono'], $data['direccion'], $data['id']);
    }

// Usar tu conexión PDO
require_once 'conexion.php';

try {
    $db = Database::getInstance()->getConnection();
    
    $action = $_GET['action'] ?? 'list';
    $id = $_GET['id'] ?? 0;

    // LISTAR USUARIOS
    if ($action === 'list') {
        $sql = "SELECT id, nombre, apellido, correo, telefono, ciudad, rol, fecha_registro FROM usuarios";
        $stmt = $db->prepare($sql);
        $stmt->execute();
        
        $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode($usuarios);
        exit;
    }

    // ELIMINAR USUARIO
    else if ($action === 'delete') {
        if ($id > 0) {
            // DESACTIVAR RESTRICCIONES DE CLAVES FORÁNEAS
            $db->exec("SET FOREIGN_KEY_CHECKS=0");
            
            try {
                // Iniciar transacción
                $db->beginTransaction();
                
                // 1. Eliminar detalles_pedido relacionados con los pedidos del usuario
                $sql1 = "DELETE FROM detalles_pedido WHERE pedido_id IN (SELECT id FROM pedidos WHERE usuario_id = ?)";
                $stmt1 = $db->prepare($sql1);
                $stmt1->execute([$id]);
                
                // 2. Eliminar pedidos del usuario
                $sql2 = "DELETE FROM pedidos WHERE usuario_id = ?";
                $stmt2 = $db->prepare($sql2);
                $stmt2->execute([$id]);
                
                // 3. Eliminar carrito del usuario
                $sql3 = "DELETE FROM carrito WHERE usuario_id = ?";
                $stmt3 = $db->prepare($sql3);
                $stmt3->execute([$id]);
                
                // 4. Eliminar reseñas del usuario
                $sql4 = "DELETE FROM resenas WHERE usuario_id = ?";
                $stmt4 = $db->prepare($sql4);
                $stmt4->execute([$id]);
                
                // 5. Finalmente eliminar el usuario
                $sql5 = "DELETE FROM usuarios WHERE id = ?";
                $stmt5 = $db->prepare($sql5);
                $stmt5->execute([$id]);
                
                $db->commit();
                
                if ($stmt5->rowCount() > 0) {
                    echo json_encode(["success" => true, "mensaje" => "Usuario eliminado correctamente"]);
                } else {
                    echo json_encode(["success" => false, "error" => "Usuario no encontrado"]);
                }
                
            } catch (Exception $e) {
                $db->rollBack();
                echo json_encode(["success" => false, "error" => "Error al eliminar usuario: " . $e->getMessage()]);
            }
            
            // REACTIVAR RESTRICCIONES
            $db->exec("SET FOREIGN_KEY_CHECKS=1");
            
        } else {
            echo json_encode(["success" => false, "error" => "ID inválido"]);
        }
        exit;
    }

    // ACTUALIZAR ROL
    else if ($action === 'update') {
        $rol = $_GET['rol'] ?? '';
        
        if ($id > 0 && in_array($rol, ['admin', 'cliente'])) {
            $sql = "UPDATE usuarios SET rol = ? WHERE id = ?";
            $stmt = $db->prepare($sql);
            $success = $stmt->execute([$rol, $id]);
            
            if ($success && $stmt->rowCount() > 0) {
                echo json_encode(["success" => true, "mensaje" => "Rol actualizado"]);
            } else {
                echo json_encode(["success" => false, "error" => "Error al actualizar o usuario no encontrado"]);
            }
        } else {
            echo json_encode(["success" => false, "error" => "Datos inválidos"]);
        }
        exit;
    }

    // ACCIÓN NO VÁLIDA
    else {
        echo json_encode(["success" => false, "error" => "Acción no válida"]);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "error" => "Error del servidor: " . $e->getMessage()]);
}
?>