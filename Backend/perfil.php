<?php
// backend/perfil.php
header('Access-Control-Allow-Origin: http://localhost:4200');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json; charset=utf-8');

// Manejar preflight OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'conexion.php';

try {
    $db = Database::getInstance()->getConnection();

    // GET - Obtener perfil del usuario
    if ($_SERVER['REQUEST_METHOD'] == 'GET') {
        if (!isset($_GET['id'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'ID de usuario requerido']);
            exit();
        }

        $usuario_id = $_GET['id'];
        
        $sql = "SELECT id, nombre, apellido, correo, telefono, direccion, ciudad, rol, fecha_registro, foto_perfil 
                FROM usuarios 
                WHERE id = :id";
        
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':id', $usuario_id);
        $stmt->execute();
        
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($usuario) {
            // Formatear respuesta
            $usuario['id'] = (int)$usuario['id'];
            $usuario['nombre_completo'] = trim($usuario['nombre'] . ' ' . $usuario['apellido']);
            // Mapear foto_perfil a foto para el frontend
            $usuario['foto'] = $usuario['foto_perfil'];
            
            echo json_encode([
                'success' => true,
                'usuario' => $usuario
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'error' => 'Usuario no encontrado'
            ]);
        }
        exit();
    }

    // POST - Actualizar perfil (con o sin foto)
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        // Determinar si es JSON o FormData
        $contentType = isset($_SERVER["CONTENT_TYPE"]) ? trim($_SERVER["CONTENT_TYPE"]) : '';
        
        if (strpos($contentType, 'application/json') !== false) {
            // Es JSON
            $input = file_get_contents('php://input');
            $data = json_decode($input, true);
            
            if (!$data) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Datos JSON inválidos']);
                exit();
            }
            
            $usuario_id = $data['id'] ?? '';
            $nombre = $data['nombre'] ?? '';
            $correo = $data['correo'] ?? '';
            $telefono = $data['telefono'] ?? '';
            $direccion = $data['direccion'] ?? '';
            $ciudad = $data['ciudad'] ?? '';
            $foto_perfil = null;
            
        } else {
            // Es FormData (con posible foto)
            $usuario_id = $_POST['id'] ?? '';
            $nombre = $_POST['nombre'] ?? '';
            $correo = $_POST['correo'] ?? '';
            $telefono = $_POST['telefono'] ?? '';
            $direccion = $_POST['direccion'] ?? '';
            $ciudad = $_POST['ciudad'] ?? '';
            
            // Manejar archivo de foto
            $foto_perfil = null;
            if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
                $foto_temp = $_FILES['foto']['tmp_name'];
                $foto_nombre = uniqid() . '_' . $_FILES['foto']['name'];
                $foto_destino = 'uploads/' . $foto_nombre;
                
                // Crear directorio si no existe
                if (!is_dir('uploads')) {
                    mkdir('uploads', 0755, true);
                }
                
                if (move_uploaded_file($foto_temp, $foto_destino)) {
                    $foto_perfil = $foto_nombre;
                }
            }
        }

        // Validaciones básicas
        if (empty($usuario_id)) {
            echo json_encode(['success' => false, 'error' => 'ID de usuario requerido']);
            exit();
        }

        if (empty($nombre) || empty($correo)) {
            echo json_encode(['success' => false, 'error' => 'Nombre y correo son obligatorios']);
            exit();
        }

        // Verificar que el usuario existe
        $sql_check = "SELECT id FROM usuarios WHERE id = :id";
        $stmt_check = $db->prepare($sql_check);
        $stmt_check->bindParam(':id', $usuario_id);
        $stmt_check->execute();
        
        if ($stmt_check->rowCount() === 0) {
            echo json_encode(['success' => false, 'error' => 'Usuario no encontrado']);
            exit();
        }

        // Actualizar perfil 
        if ($foto_perfil) {
            $sql = "UPDATE usuarios 
                    SET nombre = :nombre, correo = :correo, telefono = :telefono, 
                        direccion = :direccion, ciudad = :ciudad, foto_perfil = :foto_perfil 
                    WHERE id = :id";
        } else {
            $sql = "UPDATE usuarios 
                    SET nombre = :nombre, correo = :correo, telefono = :telefono, 
                        direccion = :direccion, ciudad = :ciudad 
                    WHERE id = :id";
        }
        
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':nombre', $nombre);
        $stmt->bindParam(':correo', $correo);
        $stmt->bindParam(':telefono', $telefono);
        $stmt->bindParam(':direccion', $direccion);
        $stmt->bindParam(':ciudad', $ciudad);
        $stmt->bindParam(':id', $usuario_id);
        
        if ($foto_perfil) {
            $stmt->bindParam(':foto_perfil', $foto_perfil);
        }
        
        if ($stmt->execute()) {
            // Obtener datos actualizados 
            $sql_updated = "SELECT id, nombre, apellido, correo, telefono, direccion, ciudad, rol, foto_perfil 
                           FROM usuarios WHERE id = :id";
            $stmt_updated = $db->prepare($sql_updated);
            $stmt_updated->bindParam(':id', $usuario_id);
            $stmt_updated->execute();
            $usuario_actualizado = $stmt_updated->fetch(PDO::FETCH_ASSOC);
            
            // Mapear foto_perfil a foto para el frontend
            if ($usuario_actualizado) {
                $usuario_actualizado['foto'] = $usuario_actualizado['foto_perfil'];
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'Perfil actualizado correctamente',
                'usuario' => $usuario_actualizado
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'error' => 'Error al actualizar el perfil'
            ]);
        }
        exit();
    }

    // Método no permitido
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Método no permitido']);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Error del servidor: ' . $e->getMessage()]);
}
?>