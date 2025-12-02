<?php
require 'config.php';

try {
    $sql = "CREATE TABLE IF NOT EXISTS chat_tours (
        id_chat INT AUTO_INCREMENT PRIMARY KEY,
        id_punto INT NOT NULL,
        id_usuario INT NOT NULL,
        mensaje TEXT NOT NULL,
        fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (id_punto) REFERENCES puntos_interes(id_punto) ON DELETE CASCADE,
        FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";

    $pdo->exec($sql);
    echo "Tabla chat_tours creada correctamente.";
} catch (PDOException $e) {
    echo "Error al crear tabla: " . $e->getMessage();
}
?>
