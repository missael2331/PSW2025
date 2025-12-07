<?php
header("Access-Control-Allow-Origin: http://localhost:4200");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

$servername = "localhost";
$username = "root";
$password = "";
$database = "futbolshop_completa";

$conn = new mysqli($servername, $username, $password, $database);

if ($conn->connect_error) {
    die(json_encode(["success" => false, "error" => "Conexion fallida: " . $conn->connect_error]));
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Verificar si se recibió un archivo
    if (!isset($_FILES['imagen']) || $_FILES['imagen']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(["success" => false, "error" => "No se recibio ninguna imagen valida"]);
        exit;
    }

    $producto_id = $_POST['producto_id'];
    $numero_imagen = $_POST['numero_imagen'] ?? 1;

    // Validaciones
    if (!is_numeric($producto_id)) {
        echo json_encode(["success" => false, "error" => "ID de producto invalido"]);
        exit;
    }

    // Verificar que el producto existe
    $check_sql = "SELECT id FROM productos WHERE id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("i", $producto_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows === 0) {
        echo json_encode(["success" => false, "error" => "Producto no encontrado"]);
        exit;
    }

    // Información del archivo
    $file = $_FILES['imagen'];
    $file_name = $file['name'];
    $file_tmp = $file['tmp_name'];
    $file_size = $file['size'];
    $file_error = $file['error'];

    // Validar tipo de archivo
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
    $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    
    if (!in_array($file_extension, $allowed_extensions)) {
        echo json_encode(["success" => false, "error" => "Solo se permiten archivos JPG, JPEG, PNG y GIF"]);
        exit;
    }

    // Validar tamaño (máximo 5MB)
    if ($file_size > 5 * 1024 * 1024) {
        echo json_encode(["success" => false, "error" => "La imagen es demasiado grande (maximo 5MB)"]);
        exit;
    }

    // Generar nombre único para el archivo
    $new_file_name = "producto_" . $producto_id . "_imagen" . $numero_imagen . "." . $file_extension;
    $upload_path = "uploads/" . $new_file_name;

    // Mover el archivo a la carpeta uploads
    if (move_uploaded_file($file_tmp, $upload_path)) {
        // Actualizar la base de datos
        $campo_imagen = "imagen" . $numero_imagen;
        $update_sql = "UPDATE productos SET $campo_imagen = ? WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("si", $new_file_name, $producto_id);
        
        if ($update_stmt->execute()) {
            echo json_encode([
                "success" => true, 
                "message" => "Imagen subida correctamente",
                "imagen_url" => $new_file_name
            ]);
        } else {
            // Si falla la BD, eliminar la imagen subida
            unlink($upload_path);
            echo json_encode(["success" => false, "error" => "Error al guardar en la base de datos"]);
        }
        
        $update_stmt->close();
    } else {
        echo json_encode(["success" => false, "error" => "Error al subir la imagen"]);
    }

    $check_stmt->close();
}

$conn->close();
?>