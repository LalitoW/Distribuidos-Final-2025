<?php
require 'config.php';

try {
    // 1. Tabla Calificaciones Recorridos
    $sql1 = "CREATE TABLE IF NOT EXISTS calificaciones_recorridos (
        id_calificacion INT AUTO_INCREMENT PRIMARY KEY,
        id_punto INT NOT NULL,
        id_usuario INT NOT NULL,
        estrellas INT NOT NULL CHECK (estrellas BETWEEN 1 AND 5),
        comentario TEXT,
        fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (id_punto) REFERENCES puntos_interes(id_punto) ON DELETE CASCADE,
        FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    $pdo->exec($sql1);
    echo "Tabla 'calificaciones_recorridos' verificada.<br>";

    // 2. Tabla Calificaciones Guías
    $sql2 = "CREATE TABLE IF NOT EXISTS calificaciones_guias (
        id_calificacion INT AUTO_INCREMENT PRIMARY KEY,
        id_guia INT NOT NULL,
        id_usuario INT NOT NULL,
        estrellas INT NOT NULL CHECK (estrellas BETWEEN 1 AND 5),
        comentario TEXT,
        fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (id_guia) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
        FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    $pdo->exec($sql2);
    echo "Tabla 'calificaciones_guias' verificada.<br>";

    // 3. Agregar columna 'puntos' a usuarios si no existe
    $stmt = $pdo->query("SHOW COLUMNS FROM usuarios LIKE 'puntos'");
    if ($stmt->rowCount() == 0) {
        $pdo->exec("ALTER TABLE usuarios ADD COLUMN puntos INT DEFAULT 0");
        echo "Columna 'puntos' agregada a tabla usuarios.<br>";
    } else {
        echo "Columna 'puntos' ya existe en usuarios.<br>";
    }

} catch (PDOException $e) {
    die("Error en DB: " . $e->getMessage());
}
?>
