<?php
require 'config.php';

try {
    // Mapeo ID -> Nombre de archivo real
    $updates = [
        1 => 'elcastillo.jpg',
        2 => 'eljuegodepelota.jpg',
        3 => 'elobservatorio.jpg',
        4 => 'templodeguerreros.jpg',
        5 => 'cenotesagrado.jpg'
    ];

    $stmt = $pdo->prepare("UPDATE puntos_interes SET imagen_principal = ? WHERE id_punto = ?");

    foreach ($updates as $id => $img) {
        $stmt->execute([$img, $id]);
        echo "Actualizado ID $id a $img<br>";
    }
    echo "Corrección de imágenes completada.";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
