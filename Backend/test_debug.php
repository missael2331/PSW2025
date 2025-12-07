<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Headers simples
header('Access-Control-Allow-Origin: *');
header('Content-Type: text/plain; charset=utf-8');

echo "=== DEBUG ===\n\n";

// Mostrar input RAW
$input = file_get_contents('php://input');
echo "1. INPUT RAW:\n";
echo $input . "\n\n";

// Mostrar como texto
echo "2. Como texto:\n";
var_dump($input);
echo "\n\n";

// Intentar decode
echo "3. JSON decode:\n";
$data = json_decode($input, true);
if ($data === null) {
    echo "ERROR JSON: " . json_last_error_msg() . "\n";
} else {
    echo "OK - Datos recibidos:\n";
    foreach ($data as $key => $value) {
        echo "  '$key' => '$value'\n";
    }
}

echo "\n4. Campos específicos:\n";
echo "  nombre: " . ($data['nombre'] ?? 'NO') . "\n";
echo "  contraseña: " . ($data['contraseña'] ?? 'NO') . "\n";
echo "  contrasena: " . ($data['contrasena'] ?? 'NO') . "\n";
?>
