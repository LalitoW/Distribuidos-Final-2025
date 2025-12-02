<?php
require 'config.php';

try {
    $stmt = $pdo->query("SELECT id_punto, nombre, imagen_principal FROM puntos_interes");
    $puntos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h2>Puntos de Interés y sus Imágenes</h2>";
    echo "<ul>";
    foreach ($puntos as $p) {
        echo "<li>ID: {$p['id_punto']} - {$p['nombre']} - Img: {$p['imagen_principal']}</li>";
    }
    echo "</ul>";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
