<?php
// test_hash_verify.php
error_reporting(E_ALL);
ini_set("display_errors", 1);

include 'conexion.php';

// 1. Verificar método de hash usado actualmente
echo "<h2>1. Analizar usuario existente</h2>";
$email = "mercy@gmail.com"; // Cambia si es necesario

$sql = "SELECT contraseña, LENGTH(contraseña) as len FROM usuarios WHERE correo = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->bind_result($db_hash, $hash_len);
$stmt->fetch();

if ($db_hash) {
    echo "Hash encontrado para $email<br>";
    echo "Longitud: $hash_len caracteres<br>";
    echo "Primeros 30 chars: " . substr($db_hash, 0, 30) . "...<br>";
    
    // Detectar tipo de hash
    if ($hash_len == 32) {
        echo "Tipo: MD5 (32 chars)<br>";
    } elseif ($hash_len == 40) {
        echo "Tipo: SHA1 (40 chars)<br>";
    } elseif (strpos($db_hash, '$2y$') === 0) {
        echo "Tipo: bcrypt (password_hash)<br>";
    } elseif (strpos($db_hash, '$2a$') === 0) {
        echo "Tipo: bcrypt (antiguo)<br>";
    } else {
        echo "Tipo: Desconocido (¿texto plano?)<br>";
    }
    
    // Probar diferentes verificaciones
    echo "<h3>Pruebas de verificación:</h3>";
    $test_passwords = ["password123", "Password123", "123456", ""];
    
    foreach ($test_passwords as $test_pass) {
        $md5_test = md5($test_pass);
        $sha1_test = sha1($test_pass);
        $bcrypt_test = password_verify($test_pass, $db_hash);
        
        echo "Password: '$test_pass'<br>";
        echo "  - MD5 match: " . ($md5_test == $db_hash ? "✓" : "✗") . "<br>";
        echo "  - SHA1 match: " . ($sha1_test == $db_hash ? "✓" : "✗") . "<br>";
        echo "  - bcrypt match: " . ($bcrypt_test ? "✓" : "✗") . "<br><br>";
    }
} else {
    echo "Usuario no encontrado<br>";
}

// 2. Verificar cómo se registran nuevos usuarios
echo "<h2>2. Test de registro nuevo</h2>";
$test_email = "test_" . time() . "@example.com";
$test_password = "TestPassword123";

// Método A: password_hash (CORRECTO)
$hash_correcto = password_hash($test_password, PASSWORD_DEFAULT);

// Método B: MD5 (INCORRECTO pero común)
$hash_md5 = md5($test_password);

// Método C: SHA1 (INCORRECTO)
$hash_sha1 = sha1($test_password);

echo "Email de prueba: $test_email<br>";
echo "Password: $test_password<br>";
echo "Hash correcto (bcrypt): " . substr($hash_correcto, 0, 30) . "...<br>";
echo "Hash MD5: $hash_md5<br>";
echo "Hash SHA1: $hash_sha1<br>";

// Verificar que password_verify solo funciona con bcrypt
echo "<h3>Verificación:</h3>";
echo "password_verify con bcrypt: " . (password_verify($test_password, $hash_correcto) ? "✓" : "✗") . "<br>";
echo "password_verify con MD5: " . (password_verify($test_password, $hash_md5) ? "✓" : "✗") . "<br>";
echo "password_verify con SHA1: " . (password_verify($test_password, $hash_sha1) ? "✓" : "✗") . "<br>";

$conn->close();
?>
