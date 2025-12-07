<?php
// login.php - ESTRUCTURA EXACTA para base de datos "ec"
error_reporting(E_ALL);
ini_set("display_errors", 1);
ini_set("display_startup_errors", 1);

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: http://localhost:4200");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// CORS preflight
if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(200);
    exit();
}

// GET para testing
if ($_SERVER["REQUEST_METHOD"] === "GET") {
    echo json_encode([
        "success" => true,
        "message" => "Login endpoint ready",
        "database" => "ec",
        "table" => "usuarios",
        "columns" => ["id", "nombre", "apellido", "correo", "contraseña", "rol"],
        "time" => date("H:i:s")
    ]);
    exit;
}

// POST para login REAL
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    try {
        // 1. Leer input
        $input = file_get_contents("php://input");
        
        if (empty($input)) {
            echo json_encode(["success" => false, "message" => "No se recibieron datos"]);
            exit;
        }
        
        // 2. Decodificar JSON
        $data = json_decode($input, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            echo json_encode([
                "success" => false,
                "message" => "Formato JSON inválido",
                "error" => json_last_error_msg()
            ]);
            exit;
        }
        
        // 3. Extraer credenciales (la columna se llama "contraseña" con ñ)
        $email = trim($data["correo"] ?? "");
        $password = $data["contraseña"] ?? "";
        
        if (empty($email)) {
            // Intentar con "email" también
            $email = trim($data["email"] ?? "");
        }
        
        if (empty($password)) {
            // Intentar con "contrasena" sin ñ
            $password = $data["contrasena"] ?? $data["contraseña"] ?? "";
        }
        
        if (empty($email) || empty($password)) {
            echo json_encode([
                "success" => false, 
                "message" => "Correo y contraseña son requeridos",
                "hint" => "Usa: {\"correo\":\"email\",\"contraseña\":\"password\"}"
            ]);
            exit;
        }
        
        // 4. Conectar a base de datos "ec"
        $host = "localhost";
        $dbname = "ec";
        $username = "root";
        $dbpass = "";
        
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $dbpass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // 5. Buscar usuario
        // COLUMNA: "contraseña" (con ñ)
        $sql = "SELECT id, nombre, apellido, correo, contraseña, rol, telefono, direccion, ciudad 
                FROM usuarios 
                WHERE correo = :correo";
        
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(":correo", $email);
        $stmt->execute();
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$usuario) {
            echo json_encode([
                "success" => false,
                "message" => "Usuario no encontrado",
                "email_buscado" => $email
            ]);
            exit;
        }
        
        // 6. Verificar contraseña
        // La columna en la BD es "contraseña" (con ñ)
        if (password_verify($password, $usuario["contraseña"])) {
            // Login exitoso
            echo json_encode([
                "success" => true,
                "message" => "Login exitoso",
                "user" => [
                    "id" => (int)$usuario["id"],
                    "nombre" => $usuario["nombre"] . " " . $usuario["apellido"],
                    "correo" => $usuario["correo"],
                    "rol" => $usuario["rol"],
                    "telefono" => $usuario["telefono"],
                    "direccion" => $usuario["direccion"],
                    "ciudad" => $usuario["ciudad"]
                ]
            ]);
        } else {
            echo json_encode([
                "success" => false,
                "message" => "Contraseña incorrecta",
                "hint" => "La contraseña no coincide con el hash almacenado"
            ]);
        }
        
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode([
            "success" => false,
            "message" => "Error de base de datos",
            "error" => $e->getMessage(),
            "code" => $e->getCode()
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            "success" => false,
            "message" => "Error del servidor",
            "error" => $e->getMessage()
        ]);
    }
}
?>
