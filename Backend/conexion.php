<?php
class DatabaseConfig {
    public static $host = 'localhost';
    public static $dbname = 'ec';
    public static $username = 'root';
    public static $password = ''; 
    public static $charset = 'utf8mb4';
}

class Database {
    private $pdo;
    private static $instance = null;

    private function __construct() {
        try {
            $dsn = "mysql:host=" . DatabaseConfig::$host . ";dbname=" . DatabaseConfig::$dbname . ";charset=" . DatabaseConfig::$charset;
            $this->pdo = new PDO($dsn, DatabaseConfig::$username, DatabaseConfig::$password);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            
            // Verificar conexión
            $this->pdo->query("SELECT 1");
            
        } catch (PDOException $e) {
            throw new Exception("Error de conexión a la base de datos: " . $e->getMessage());
        }
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->pdo;
    }
}
?>