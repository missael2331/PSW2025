<?php
// backend/carrito.php
header('Access-Control-Allow-Origin: http://localhost:4200');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');

// Manejar preflight OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'conexion.php';

class CarritoController {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    // Obtener carrito del usuario
    public function getCarrito($usuario_id) {
        try {
            $sql = "SELECT c.*, p.nombre, p.precio, p.imagen1 as imagen_url, p.stock
                    FROM carrito c
                    JOIN productos p ON c.producto_id = p.id
                    WHERE c.usuario_id = :usuario_id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':usuario_id', $usuario_id);
            $stmt->execute();
            
            $carrito = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Calcular totales
            foreach ($carrito as &$item) {
                $item['subtotal'] = floatval($item['precio']) * intval($item['cantidad']);
                $item['id'] = (int)$item['id'];
                $item['producto_id'] = (int)$item['producto_id'];
                $item['cantidad'] = (int)$item['cantidad'];
            }
            
            return $carrito;
            
        } catch (Exception $e) {
            throw new Exception('Error al obtener carrito: ' . $e->getMessage());
        }
    }

    // Agregar producto al carrito
    public function agregarAlCarrito($data) {
        try {
            // Validar datos requeridos
            if (!isset($data['usuario_id']) || !isset($data['producto_id'])) {
                throw new Exception('Datos incompletos: usuario_id y producto_id son requeridos');
            }

            // Verificar si el producto existe y tiene stock
            $sql_check_producto = "SELECT id, stock FROM productos WHERE id = :producto_id AND estado = 'disponible'";
            $stmt_check = $this->db->prepare($sql_check_producto);
            $stmt_check->bindParam(':producto_id', $data['producto_id']);
            $stmt_check->execute();
            $producto = $stmt_check->fetch();

            if (!$producto) {
                throw new Exception('Producto no disponible o no encontrado');
            }

            if ($producto['stock'] < 1) {
                throw new Exception('Producto sin stock disponible');
            }

            // Verificar si el producto ya está en el carrito
            $sql = "SELECT * FROM carrito 
                    WHERE usuario_id = :usuario_id AND producto_id = :producto_id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':usuario_id', $data['usuario_id']);
            $stmt->bindParam(':producto_id', $data['producto_id']);
            $stmt->execute();
            
            $existe = $stmt->fetch();
            
            if ($existe) {
                // Actualizar cantidad
                $sql = "UPDATE carrito SET cantidad = cantidad + 1 
                        WHERE usuario_id = :usuario_id AND producto_id = :producto_id";
            } else {
                // Insertar nuevo item
                $sql = "INSERT INTO carrito (usuario_id, producto_id, cantidad, personalizacion_jugador, personalizacion_numero) 
                        VALUES (:usuario_id, :producto_id, :cantidad, :personalizacion_jugador, :personalizacion_numero)";
            }
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':usuario_id', $data['usuario_id']);
            $stmt->bindParam(':producto_id', $data['producto_id']);
            $stmt->bindParam(':cantidad', $data['cantidad']);
            $stmt->bindParam(':personalizacion_jugador', $data['personalizacion_jugador']);
            $stmt->bindParam(':personalizacion_numero', $data['personalizacion_numero']);
            
            $success = $stmt->execute();
            
            if ($success) {
                return ['success' => true, 'message' => 'Producto agregado al carrito'];
            } else {
                throw new Exception('Error al ejecutar la consulta');
            }
            
        } catch (Exception $e) {
            throw new Exception('Error al agregar al carrito: ' . $e->getMessage());
        }
    }

    // Eliminar producto del carrito
    public function eliminarDelCarrito($usuario_id, $producto_id) {
        try {
            $sql = "DELETE FROM carrito 
                    WHERE usuario_id = :usuario_id AND producto_id = :producto_id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':usuario_id', $usuario_id);
            $stmt->bindParam(':producto_id', $producto_id);
            $stmt->execute();
            
            return ['success' => true, 'message' => 'Producto eliminado del carrito'];
            
        } catch (Exception $e) {
            throw new Exception('Error al eliminar del carrito: ' . $e->getMessage());
        }
    }
}

// Manejo de rutas
$carritoController = new CarritoController();
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            if (isset($_GET['usuario_id'])) {
                $carrito = $carritoController->getCarrito($_GET['usuario_id']);
                echo json_encode($carrito);
            } else {
                http_response_code(400);
                echo json_encode(['error' => 'usuario_id es requerido']);
            }
            break;
            
        case 'POST':
            $data = json_decode(file_get_contents('php://input'), true);
            if ($data === null) {
                http_response_code(400);
                echo json_encode(['error' => 'JSON inválido']);
                break;
            }
            $result = $carritoController->agregarAlCarrito($data);
            echo json_encode($result);
            break;
            
        case 'DELETE':
            $data = json_decode(file_get_contents('php://input'), true);
            if (isset($data['usuario_id']) && isset($data['producto_id'])) {
                $result = $carritoController->eliminarDelCarrito($data['usuario_id'], $data['producto_id']);
                echo json_encode($result);
            } else {
                http_response_code(400);
                echo json_encode(['error' => 'usuario_id y producto_id son requeridos']);
            }
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['error' => 'Método no permitido']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>