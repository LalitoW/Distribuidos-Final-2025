<?php
require 'config.php';

$id = 0;
$nombre = 'ADMIN';
$email = 'administracion@chichenitza.com';
$pass = 'ADMINPASS';
$rol = 'admin';

// Generar el hash de la contraseña
$hash = password_hash($pass, PASSWORD_DEFAULT);

try {
    // Configurar el modo SQL para permitir insertar el ID 0
    $pdo->exec("SET SESSION sql_mode='NO_AUTO_VALUE_ON_ZERO'");

    // Verificar si ya existe para evitar errores de duplicado
    $check = $pdo->prepare("SELECT id_usuario FROM usuarios WHERE id_usuario = ? OR email = ?");
    $check->execute([$id, $email]);
    
    if ($check->fetch()) {
        // Si existe, lo actualizamos
        $stmt = $pdo->prepare("UPDATE usuarios SET nombre = ?, password_hash = ?, rol = ? WHERE id_usuario = ? OR email = ?");
        $stmt->execute([$nombre, $hash, $rol, $id, $email]);
        echo "Usuario Admin actualizado correctamente (ID 0 o Email existente).";
    } else {
        // Si no existe, lo insertamos
        $stmt = $pdo->prepare("INSERT INTO usuarios (id_usuario, nombre, email, password_hash, rol) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$id, $nombre, $email, $hash, $rol]);
        echo "Usuario Admin creado correctamente con ID 0.";
    }

} catch (PDOException $e) {
    echo "Error al crear/actualizar usuario admin: " . $e->getMessage();
}
?>
