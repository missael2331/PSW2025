<?php
include 'conexion.php';

// Script para resetear contraseñas a valores conocidos
$usuarios = [
    ['id' => 1, 'email' => 'luis@email.com', 'password' => 'admin123'],
    ['id' => 2, 'email' => 'ana@email.com', 'password' => 'cliente123'],
    ['id' => 3, 'email' => 'carlos@email.com', 'password' => 'cliente123'],
    ['id' => 4, 'email' => 'maria@email.com', 'password' => 'admin123'], // María es admin
    ['id' => 5, 'email' => 'jorge@email.com', 'password' => 'cliente123']
];

foreach ($usuarios as $user) {
    $password_hash = password_hash($user['password'], PASSWORD_DEFAULT);
    $sql = "UPDATE usuarios SET contraseña = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $password_hash, $user['id']);
    
    if ($stmt->execute()) {
        echo "Contraseña actualizada para {$user['email']}: {$user['password']}<br>";
    } else {
        echo "Error actualizando {$user['email']}<br>";
    }
}

echo "¡Todas las contraseñas han sido reseteadas!";
$conn->close();
?>