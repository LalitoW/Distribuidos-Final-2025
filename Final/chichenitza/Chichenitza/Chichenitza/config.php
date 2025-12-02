<?php
$host = '127.0.0.1';
$db   = 'chichenitza1';
$user = 'chichen_user';      // <--- NUEVO USUARIO
$pass = '12345';        // <--- LA MISMA CONTRASEÑA QUE PUSISTE
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    die('Error de conexión a la BD: ' . $e->getMessage());
}