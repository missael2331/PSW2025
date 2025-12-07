<?php
// login_error.php - Para capturar error espec?fico
error_reporting(E_ALL);
ini_set("display_errors", 1);
ini_set("display_startup_errors", 1);

// Headers SIMPLES primero
header("Content-Type: text/plain");

try {
    echo "=== EJECUTANDO login.php ACTUAL ===\n";
    
    // Incluir tu login.php actual pero capturar output
    ob_start();
    include "login.php";
    $output = ob_get_clean();
    
    echo "Output de login.php:\n";
    echo $output;
    
} catch (Exception $e) {
    echo "=== ERROR CAPTURADO ===\n";
    echo "Mensaje: " . $e->getMessage() . "\n";
    echo "Archivo: " . $e->getFile() . "\n";
    echo "L?nea: " . $e->getLine() . "\n";
    echo "Trace:\n" . $e->getTraceAsString() . "\n";
}
?>
