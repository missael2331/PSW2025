<?php
// login_debug.php - PARA VER EL ERROR REAL
error_reporting(E_ALL);
ini_set("display_errors", 1);
ini_set("display_startup_errors", 1);

header("Content-Type: text/plain"); // Texto plano para ver errores claramente

try {
    echo "=== INICIO DEBUG ===\n";
    echo "PHP Version: " . phpversion() . "\n";
    echo "Request Method: " . $_SERVER["REQUEST_METHOD"] . "\n";
    
    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        echo "--- Procesando POST ---\n";
        $input = file_get_contents("php://input");
        echo "Raw input: " . $input . "\n";
        
        $data = json_decode($input, true);
        echo "JSON decode error: " . json_last_error_msg() . "\n";
        
        if ($data) {
            echo "Data received: " . print_r($data, true) . "\n";
        }
    }
    
    echo "=== FIN DEBUG ===\n";
    
} catch (Exception $e) {
    echo "=== EXCEPCI?N ===\n";
    echo "Error: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
}
?>
