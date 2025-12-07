<?php
// diagnostico_simple.php
include 'conexion.php';

echo "=== DIAGNÓSTICO SIMPLE ===\n\n";

// 1. Ver todas las columnas
$result = $conn->query("SHOW COLUMNS FROM usuarios");

$columna_password = '';
echo "Columnas en tabla 'usuarios':\n";
echo str_repeat("-", 50) . "\n";

while ($row = $result->fetch_assoc()) {
    $campo = $row['Field'];
    $tipo = $row['Type'];
    
    printf("%-20s %-20s", $campo, $tipo);
    
    // Buscar columna de contraseña
    if (stripos($campo, 'contrase') !== false) {
        echo " ← ¡COLUMNA CONTRASEÑA!";
        $columna_password = $campo;
    }
    echo "\n";
}

echo "\n";

if ($columna_password) {
    echo "RESULTADO: La columna se llama '$columna_password'\n\n";
    
    // 2. Ver un ejemplo de hash
    $sql = "SELECT correo, LEFT($columna_password, 30) as hash_inicio, 
            LENGTH($columna_password) as len 
            FROM usuarios LIMIT 3";
    
    $result2 = $conn->query($sql);
    
    echo "Ejemplos de hashes:\n";
    echo str_repeat("-", 80) . "\n";
    
    while ($row = $result2->fetch_assoc()) {
        printf("%-25s %-35s %-10s", 
            $row['correo'], 
            $row['hash_inicio'] . '...', 
            $row['len'] . ' chars');
        
        // Determinar tipo
        if ($row['len'] == 32) {
            echo " ← MD5\n";
        } elseif ($row['len'] == 40) {
            echo " ← SHA1\n";
        } elseif ($row['len'] >= 60) {
            echo " ← BCRYPT (password_hash)\n";
        } else {
            echo " ← Desconocido\n";
        }
    }
    
    // 3. Verificar usuario específico
    echo "\n=== Para el usuario 'mercy@gmail.com' ===\n";
    $sql3 = "SELECT $columna_password, LENGTH($columna_password) as len 
             FROM usuarios WHERE correo = 'mercy@gmail.com'";
    $result3 = $conn->query($sql3);
    
    if ($row = $result3->fetch_assoc()) {
        echo "Hash: " . substr($row[$columna_password], 0, 30) . "...\n";
        echo "Longitud: " . $row['len'] . " caracteres\n";
        
        if ($row['len'] == 32) {
            echo "PROBLEMA: Usa MD5. Debes cambiar registro.php a password_hash()\n";
        } elseif ($row['len'] >= 60) {
            echo "CORRECTO: Usa password_hash(). El problema está en otra parte.\n";
        }
    } else {
        echo "Usuario 'mercy@gmail.com' no encontrado\n";
    }
    
} else {
    echo "ERROR: No se encontró columna de contraseña\n";
    echo "¿Estás seguro que la tabla se llama 'usuarios'?\n";
}

$conn->close();
?>
