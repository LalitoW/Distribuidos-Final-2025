<?php
require 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre   = trim($_POST['nombre'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $pass     = $_POST['password'] ?? '';
    $passConf = $_POST['password_confirm'] ?? '';
    $zona     = $_POST['zona_geografica'] ?? 'Desconocido';

    if ($nombre === '' || $email === '' || $pass === '' || $passConf === '') {
        echo 'Todos los campos son obligatorios.';
        exit;
    }

    if ($pass !== $passConf) {
        echo 'Las contraseñas no coinciden.';
        exit;
    }

    // Encriptar contraseña
    $hash = password_hash($pass, PASSWORD_DEFAULT);

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO usuarios (nombre, email, password_hash, zona_geografica) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$nombre, $email, $hash, $zona]);
    } catch (PDOException $e) {
        if (str_contains($e->getMessage(), 'Duplicate')) {
            echo 'Ese correo ya está registrado.';
            exit;
        }
        echo 'Error al registrar: ' . $e->getMessage();
        exit;
    }

    // Si todo bien, mandamos al login
    header('Location: login.html');
    exit;
} else {
    echo 'Método no permitido.';
}