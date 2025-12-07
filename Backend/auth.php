<?php
// backend/auth.php - VERSIÓN CORREGIDA

// 1. ERROR REPORTING AL INICIO
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// 2. HEADERS - Deben ir ANTES de cualquier output
header('Access-Control-Allow-Origin: http://localhost:4200');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json; charset=utf-8');

// 3. Manejar preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// 4. Solo procesar POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'error' => 'Método no permitido'
    ]);
    exit();
}

// 5. Función para conectar a la base de datos
function conectarBD() {
    $host = 'localhost';
    $dbname = 'futbolshop_completa';
    $username = 'root';
    $password = '';
    
    try {
        $dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";
        $pdo = new PDO($dsn, $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        return $pdo;
    } catch (PDOException $e) {
        // NO usar echo aquí - solo throw exception
        throw new Exception('Error de conexión a la base de datos: ' . $e->getMessage());
    }
}

try {
    // 6. Obtener datos del request
    $input = file_get_contents('php://input');
    
    if (empty($input)) {
        throw new Exception('No se recibieron datos');
    }
    
    $data = json_decode($input, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('Error decodificando JSON: ' . json_last_error_msg());
    }
    
    // 7. Validar campos requeridos
    if (!isset($data['correo']) || !isset($data['contraseña'])) {
        throw new Exception('Correo y contraseña son requeridos');
    }
    
    $correo = trim($data['correo']);
    $contrasena = $data['contraseña'];
    
    if (empty($correo)) {
        throw new Exception('El correo electrónico es requerido');
    }
    
    if (empty($contrasena)) {
        throw new Exception('La contraseña es requerida');
    }
    
    // 8. Conectar a la base de datos
    $pdo = conectarBD();
    
    // 9. Buscar usuario en la base de datos
    $sql = "SELECT id, nombre, apellido, correo, rol, contraseña FROM usuarios WHERE correo = :correo";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':correo', $correo, PDO::PARAM_STR);
    $stmt->execute();
    
    $usuario = $stmt->fetch();
    
    if (!$usuario) {
        // Usuario no encontrado
        echo json_encode([
            'success' => false,
            'error' => 'Usuario no encontrado'
        ]);
        exit();
    }
    
    // 10. Verificar contraseña directamente
    if (isset($usuario['contraseña']) && password_verify($contrasena, $usuario['contraseña'])) {
        // Login exitoso
        $response = [
            'success' => true,
            'message' => 'Login exitoso',
            'user' => [
                'id' => (int)$usuario['id'],
                'nombre' => $usuario['nombre'] . ' ' . $usuario['apellido'],
                'correo' => $usuario['correo'],
                'rol' => $usuario['rol']
            ]
        ];
        
        echo json_encode($response);
    } else {
        // Contraseña incorrecta
        echo json_encode([
            'success' => false,
            'error' => 'Contraseña incorrecta'
        ]);
    }
    
} catch (Exception $e) {
    // 11. Error general - usar error_log para debugging
    error_log('Error en auth.php: ' . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Error del servidor. Por favor, intente más tarde.'
        // Para debugging, puedes mostrar el error real temporalmente:
        // 'error' => 'Error: ' . $e->getMessage()
    ]);
}
?>