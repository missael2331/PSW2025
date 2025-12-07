<?php
// test_hash_verify_FIXED.php
error_reporting(E_ALL);
ini_set("display_errors", 1);

// INCLUIR conexion.php de la forma CORRECTA
require_once 'conexion.php';

// Verificar si la conexión existe
if (!isset($conn)) {
    // Intentar crear conexión manualmente
    $host = "localhost";
    $username = "root";
    $dbpass = "";
    $dbname = "ec";
    
    $conn = new mysqli($host, $username, $dbpass, $dbname);
    
    if ($conn->connect_error) {
        die("Conexión fallida: " . $conn->connect_error);
    }
}

echo "<h2>1. Conexión establecida ✓</h2>";

// 1. Verificar método de hash usado actualmente
echo "<h2>2. Analizar usuario existente</h2>";
$email = "mercy@gmail.com"; // Cambia si es necesario

$sql = "SELECT contraseña, LENGTH(contraseña) as len FROM usuarios WHERE correo = ?";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    echo "Error preparando consulta: " . $conn->error . "<br>";
    // Intentar consulta directa
    $sql_direct = "SELECT contraseña, LENGTH(contraseña) as len FROM usuarios WHERE correo = '$email'";
    $result = $conn->query($sql_direct);
    
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $db_hash = $row['contraseña'];
        $hash_len = $row['len'];
        
        echo "Usuario encontrado (consulta directa)<br>";
    } else {
        echo "Usuario no encontrado o error en consulta<br>";
        // Mostrar todos los emails disponibles
        $sql_all = "SELECT correo FROM usuarios LIMIT 10";
        $result_all = $conn->query($sql_all);
        
        echo "Emails disponibles:<br>";
        while($row_all = $result_all->fetch_assoc()) {
            echo "- " . $row_all['correo'] . "<br>";
        }
        $db_hash = null;
    }
} else {
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->bind_result($db_hash, $hash_len);
    $stmt->fetch();
}

if ($db_hash) {
    echo "Usuario encontrado: $email<br>";
    echo "Hash en BD: " . htmlspecialchars(substr($db_hash, 0, 50)) . "...<br>";
    echo "Longitud: $hash_len caracteres<br>";
    
    // Detectar tipo de hash
    echo "<h3>3. Detección tipo de hash:</h3>";
    if ($hash_len == 32) {
        echo "Tipo: <strong>MD5</strong> (32 chars) - <span style='color:red'>INSECURO</span><br>";
    } elseif ($hash_len == 40) {
        echo "Tipo: <strong>SHA1</strong> (40 chars) - <span style='color:red'>INSECURO</span><br>";
    } elseif ($hash_len >= 60 && strpos($db_hash, '$2y$') === 0) {
        echo "Tipo: <strong>bcrypt (password_hash)</strong> - <span style='color:green'>SEGURO ✓</span><br>";
    } elseif (strpos($db_hash, '$2a$') === 0) {
        echo "Tipo: <strong>bcrypt (antiguo)</strong> - <span style='color:orange'>ACEPTABLE</span><br>";
    } elseif ($hash_len < 20) {
        echo "Tipo: <strong>Texto plano o encriptado débil</strong> - <span style='color:red'>MUY PELIGROSO</span><br>";
    } else {
        echo "Tipo: <strong>Desconocido</strong><br>";
    }
    
    // Probar diferentes verificaciones
    echo "<h3>4. Pruebas de verificación:</h3>";
    
    // Lista de passwords comunes a probar
    $test_passwords = [
        "password123",
        "Password123", 
        "123456",
        "admin123",
        "mercy123",
        ""  // vacío
    ];
    
    foreach ($test_passwords as $test_pass) {
        $md5_test = md5($test_pass);
        $sha1_test = sha1($test_pass);
        $bcrypt_test = password_verify($test_pass, $db_hash);
        
        echo "<div style='margin-bottom:10px;'>";
        echo "<strong>Password probado:</strong> '" . htmlspecialchars($test_pass) . "'<br>";
        echo "  - MD5 match: " . ($md5_test == $db_hash ? "<span style='color:green'>✓ COINCIDE</span>" : "<span style='color:gray'>✗ no</span>") . "<br>";
        echo "  - SHA1 match: " . ($sha1_test == $db_hash ? "<span style='color:green'>✓ COINCIDE</span>" : "<span style='color:gray'>✗ no</span>") . "<br>";
        echo "  - bcrypt match: " . ($bcrypt_test ? "<span style='color:green'>✓ COINCIDE</span>" : "<span style='color:gray'>✗ no</span>") . "<br>";
        echo "</div>";
    }
} else {
    echo "<span style='color:red'>Usuario no encontrado en la BD</span><br>";
}

// 2. Verificar cómo se registran nuevos usuarios
echo "<h2>5. Test de password_hash() vs otros métodos:</h2>";

$test_password = "TestPassword123";

// Método A: password_hash (CORRECTO)
$hash_correcto = password_hash($test_password, PASSWORD_DEFAULT);

// Método B: MD5 (INCORRECTO pero común)
$hash_md5 = md5($test_password);

// Método C: SHA1 (INCORRECTO)
$hash_sha1 = sha1($test_password);

echo "Password de prueba: $test_password<br>";
echo "<strong>Hash correcto (bcrypt):</strong> " . substr($hash_correcto, 0, 30) . "... (60 chars)<br>";
echo "<strong>Hash MD5:</strong> $hash_md5 (32 chars)<br>";
echo "<strong>Hash SHA1:</strong> $hash_sha1 (40 chars)<br>";

echo "<h3>Verificación con password_verify():</h3>";
echo "password_verify con bcrypt: " . (password_verify($test_password, $hash_correcto) ? "<span style='color:green'>✓ FUNCIONA</span>" : "<span style='color:red'>✗ NO funciona</span>") . "<br>";
echo "password_verify con MD5: " . (password_verify($test_password, $hash_md5) ? "<span style='color:green'>✓ FUNCIONA</span>" : "<span style='color:red'>✗ NO funciona</span>") . "<br>";
echo "password_verify con SHA1: " . (password_verify($test_password, $hash_sha1) ? "<span style='color:green'>✓ FUNCIONA</span>" : "<span style='color:red'>✗ NO funciona</span>") . "<br>";

echo "<h2>6. CONCLUSIÓN:</h2>";
echo "<p style='color:blue; font-weight:bold;'>";
echo "Si los hashes en tu BD son de 32 chars (MD5) o 40 chars (SHA1),<br>";
echo "entonces <strong>registro.php</strong> NO está usando password_hash(),<br>";
echo "y por eso <strong>login.php</strong> falla con password_verify().";
echo "</p>";

$conn->close();
?>
