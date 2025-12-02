<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require 'config.php';

echo "Conexión exitosa a la base de datos<br>";

$stmt = $pdo->query("SELECT COUNT(*) AS total FROM usuarios");
$row = $stmt->fetch();
echo "Usuarios en la tabla: " . $row['total'];