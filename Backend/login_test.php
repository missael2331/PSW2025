?php
// login.php - VERSI?N REAL CON BASE DE DATOS
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:4200');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// CORS preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Para testing
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    echo json_encode([
        'status' => 'login endpoint (REAL)',
        'method' => 'POST con JSON',
        'example' => '{"correo":"email@ejemplo.com","contrase?a":"password"}',
        'time' => date('H:i:s')
    ]);
    exit();
}

// Login REAL
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Leer JSON
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);
        
        if (!$data || json_last_error() !== JSON_ERROR_NONE) {
            echo json_encode([
                'success' => false,
                'message' => 'JSON inv?lido',
                'error' => json_last_error_msg()
            ]);
            exit();
        }
        
        // Validar
        if (empty($data['correo']) || empty($data['contrase?a'])) {
            echo json_encode([
                'success' => false,
                'message' => 'Correo y contrase?a son requeridos'
            ]);
            exit();
        }
        
        $correo = trim($data['correo']);
        $password = $data['contrase?a'];
        
        // CONEXI?N A BD
        $host = 'localhost';
        $dbname = 'futbolshop_completa';
        $username = 'root';
        $password_db = '';
        
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password_db);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Buscar usuario
        $stmt = $pdo->prepare("SELECT id, nombre, apellido, correo, contrase?a, rol FROM usuarios WHERE correo = ?");
        $stmt->execute([$correo]);
        $usuario = $stmt->fetch();
        
        if (!$usuario) {
            echo json_encode([
                'success' => false,
                'message' => 'Usuario no encontrado'
            ]);
            exit();
        }
        
        // Verificar contrase?a
        if (password_verify($password, $usuario['contrase?a'])) {
            echo json_encode([
                'success' => true,
                'message' => 'Login exitoso',
                'user' => [
                    'id' => (int)$usuario['id'],
                    'nombre' => $usuario['nombre'] . ' ' . $usuario['apellido'],
                    'correo' => $usuario['correo'],
                    'rol' => $usuario['rol']
                ]
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Contrase?a incorrecta'
            ]);
        }
        
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Error de base de datos',
            'error' => $e->getMessage()
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Error del servidor',
            'error' => $e->getMessage()
        ]);
    }
}
?>

