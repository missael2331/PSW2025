<?php
// diagnostico_corregido.php - Usa tu conexion.php real
error_reporting(E_ALL);

echo "=== DIAGNÓSTICO CORREGIDO ===\n\n";

// 1. Incluir conexion.php REAL
include 'conexion.php';

// 2. Obtener conexión como lo hace tu código
try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    echo "✓ Conexión PDO establecida\n\n";
    
    // 3. Ver todas las columnas (con PDO)
    $stmt = $pdo->query("SHOW COLUMNS FROM usuarios");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "=== COLUMNAS EN TABLA 'usuarios' ===\n";
    echo str_repeat("-", 60) . "\n";
    
    $columna_password = '';
    foreach ($columns as $row) {
        $campo = $row['Field'];
        $tipo = $row['Type'];
        
        echo sprintf("%-20s %-20s", $campo, $tipo);
        
        if (stripos($campo, 'contrase') !== false) {
            echo " ← ¡COLUMNA CONTRASEÑA!";
            $columna_password = $campo;
        }
        echo "\n";
    }
    
    echo "\n";
    
    if ($columna_password) {
        echo "✓ COLUMNA ENCONTRADA: '$columna_password'\n\n";
        
        // 4. Mostrar algunos usuarios
        echo "=== MUESTRA DE USUARIOS ===\n";
        $stmt = $pdo->query("SELECT correo, LEFT($columna_password, 25) as hash_inicio, 
                            LENGTH($columna_password) as len FROM usuarios LIMIT 5");
        $usuarios = $stmt->fetchAll();
        
        foreach ($usuarios as $user) {
            echo sprintf("%-30s %-35s %-10s\n",
                $user['correo'],
                $user['hash_inicio'] . '...',
                $user['len'] . ' chars');
        }
        
        echo "\n";
        
        // 5. Verificar 'mercy@gmail.com' específicamente
        echo "=== ANÁLISIS DE 'mercy@gmail.com' ===\n";
        $stmt = $pdo->prepare("SELECT $columna_password, LENGTH($columna_password) as len 
                              FROM usuarios WHERE correo = ?");
        $stmt->execute(['mercy@gmail.com']);
        $result = $stmt->fetch();
        
        if ($result) {
            $hash = $result[$columna_password];
            $len = $result['len'];
            
            echo "Hash: " . substr($hash, 0, 30) . "...\n";
            echo "Longitud: $len caracteres\n\n";
            
            // Determinar tipo
            if ($len == 32) {
                echo "🚨 PROBLEMA: MD5 detectado\n";
                echo "   login.php usa password_verify() que NO funciona con MD5\n";
                echo "   Solución: Cambiar registro.php línea 95 a usar password_hash()\n";
            } elseif ($len == 40) {
                echo "🚨 PROBLEMA: SHA1 detectado\n";
            } elseif ($len >= 60) {
                echo "✓ CORRECTO: Bcrypt (password_hash) detectado\n";
                echo "   El hash es correcto. El problema está en:\n";
                echo "   1. Nombre de columna en SELECT de login.php\n";
                echo "   2. Código de verificación en login.php\n";
            }
            
            // Probar password_verify
            echo "\n=== PRUEBA password_verify() ===\n";
            $test_pass = "password123";
            $verificado = password_verify($test_pass, $hash);
            echo "password_verify('$test_pass', hash) = " . 
                 ($verificado ? "✓ VERDADERO" : "✗ FALSO") . "\n";
            
            if (!$verificado && $len == 32) {
                echo "\n=== PRUEBA MD5 ===\n";
                $md5_test = md5($test_pass);
                echo "MD5('$test_pass') = $md5_test\n";
                echo "Coincide con BD? " . ($md5_test === $hash ? "✓ SÍ" : "✗ NO") . "\n";
            }
            
        } else {
            echo "✗ Usuario 'mercy@gmail.com' no encontrado\n";
        }
        
    } else {
        echo "✗ No se encontró columna de contraseña\n";
    }
    
} catch (Exception $e) {
    echo "✗ ERROR: " . $e->getMessage() . "\n";
}

echo "\n=== VERIFICACIÓN DE ARCHIVOS ===\n";
echo "1. registro.php línea 95: " . (file_exists('registro.php') ? "EXISTE" : "NO EXISTE") . "\n";
echo "2. login.php: " . (file_exists('login.php') ? "EXISTE" : "NO EXISTE") . "\n";

// Leer línea 95 de registro.php
if (file_exists('registro.php')) {
    $lines = file('registro.php');
    if (isset($lines[94])) { // Línea 95 es índice 94
        echo "\nregistro.php línea 95: " . trim($lines[94]) . "\n";
    }
}
?>
