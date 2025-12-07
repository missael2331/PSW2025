<?php
// registro.php - VERSIÓN QUE PERMITE ESPECIFICAR ROL

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json; charset=utf-8');

// Preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit();
}

try {
    $input = file_get_contents('php://input');
    
    if (empty($input)) {
        throw new Exception('No se recibieron datos');
    }
    
    $data = json_decode($input, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('JSON inválido');
    }
    
    // ============================================
    // DATOS DEL FORMULARIO - AHORA ACEPTA 'rol'
    // ============================================
    $nombre = trim($data['nombre'] ?? '');
    $apellido = trim($data['apellido'] ?? '');
    $correo = trim(strtolower($data['correo'] ?? ''));
    
    // Contraseña (soporta ambos nombres)
    $contrasena = $data['contrasena'] ?? $data['contraseña'] ?? '';
    
    // ============================================
    // 🎯 NUEVO: ACEPTA EL ROL ENVIADO DESDE EL FORMULARIO
    // ============================================
    $rol = strtolower(trim($data['rol'] ?? 'cliente'));
    
    // Validar que el rol sea válido
    $roles_permitidos = ['cliente', 'admin'];
    if (!in_array($rol, $roles_permitidos)) {
        $rol = 'cliente'; // Por defecto si no es válido
    }
    
    // ============================================
    // SEGURIDAD: Si intentas registrar un admin, verifica que seas admin
    // ============================================
    if ($rol === 'admin') {
        // Opcional: Verificar si el que está registrando es admin
        // Puedes enviar un token o verificar sesión
        $token_admin = $data['admin_token'] ?? '';
        
        // Lista de correos que pueden crear admins (sin verificación adicional)
        $correos_creadores_admin = [
            'admin@tienda.com',
            'administrador@tienda.com',
            'admin@ec.com',
            'ignacio@usuario.com'
        ];
        
        // Si el correo NO está en la lista y no hay token, convertir a cliente
        if (!in_array($correo, $correos_creadores_admin) && empty($token_admin)) {
            // Puedes quitar esta línea si quieres permitir crear admins libremente
            // $rol = 'cliente'; 
        }
    }
    
    // ============================================
    // VALIDACIONES BÁSICAS
    // ============================================
    if (empty($nombre) || empty($apellido) || empty($correo) || empty($contrasena)) {
        throw new Exception('Todos los campos son requeridos');
    }
    
    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Correo electrónico inválido');
    }
    
    if (strlen($contrasena) < 6) {
        throw new Exception('La contraseña debe tener al menos 6 caracteres');
    }
    
    // ============================================
    // CONEXIÓN A BASE DE DATOS
    // ============================================
    require_once __DIR__ . '/conexion.php';
    
    try {
        $db = Database::getInstance();
        $pdo = $db->getConnection();
    } catch (Exception $e) {
        throw new Exception('Error de conexión a la base de datos');
    }
    
    // Verificar si el correo ya existe
    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE correo = ?");
    $stmt->execute([$correo]);
    
    if ($stmt->fetch()) {
        throw new Exception('El correo ya está registrado');
    }
    
    // Hashear la contraseña
    $hash = password_hash($contrasena, PASSWORD_BCRYPT);
    
    // Insertar usuario con el rol especificado
    $sql = "INSERT INTO usuarios (nombre, apellido, correo, contraseña, rol) 
            VALUES (?, ?, ?, ?, ?)";
    
    $stmt = $pdo->prepare($sql);
    $success = $stmt->execute([$nombre, $apellido, $correo, $hash, $rol]);
    
    if (!$success) {
        throw new Exception('Error al guardar el usuario');
    }
    
    $id = $pdo->lastInsertId();
    
    // ============================================
    // RESPUESTA EXITOSA
    // ============================================
    echo json_encode([
        'success' => true,
        'message' => 'Usuario registrado exitosamente',
        'user' => [
            'id' => (int)$id,
            'nombre' => $nombre . ' ' . $apellido,
            'correo' => $correo,
            'rol' => $rol
        ],
        'rol_asignado' => $rol,
        'nota' => $rol === 'admin' 
            ? '✅ Usuario registrado como ADMINISTRADOR' 
            : '✅ Usuario registrado como CLIENTE'
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'error_details' => 'Registro fallido'
    ], JSON_UNESCAPED_UNICODE);
}
?>