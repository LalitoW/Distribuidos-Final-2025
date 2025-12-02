<?php
require 'config.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if ($email === '' || $pass === '') {
        echo 'Correo y contraseña son obligatorios.';
        exit;
    }

    // Buscar usuario por email
    $stmt = $pdo->prepare(
        'SELECT id_usuario, nombre, email, password_hash, rol
         FROM usuarios
         WHERE email = ?'
    );
    $stmt->execute([$email]);
    $usuario = $stmt->fetch();

    if (!$usuario) {
        echo 'Usuario no encontrado.';
        exit;
    }

    // Verificar contraseña
    if (!password_verify($pass, $usuario['password_hash'])) {
        echo 'Contraseña incorrecta.';
        exit;
    }

    // Guardar datos básicos en sesión
    $_SESSION['usuario_id']     = $usuario['id_usuario'];
    $_SESSION['usuario_nombre'] = $usuario['nombre'];
    $_SESSION['usuario_email']  = $usuario['email'];
    $_SESSION['usuario_rol']    = $usuario['rol'];

    // Redirigir al inicio por ahora
    header('Location: index.php');
    exit;
} else {
    echo 'Método no permitido.';
}