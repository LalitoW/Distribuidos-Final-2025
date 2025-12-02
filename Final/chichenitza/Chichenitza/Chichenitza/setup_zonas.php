<?php
require 'config.php';

try {
    // Table: zonas
    $sql1 = "CREATE TABLE IF NOT EXISTS zonas (
        id_zona INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(100) NOT NULL,
        descripcion TEXT,
        imagen VARCHAR(255),
        audio VARCHAR(255),
        creado_por INT,
        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql1);
    echo "Tabla 'zonas' creada o verificada.<br>";

    // Table: zona_accesos
    $sql2 = "CREATE TABLE IF NOT EXISTS zona_accesos (
        id_acceso INT AUTO_INCREMENT PRIMARY KEY,
        id_zona INT NOT NULL,
        id_usuario INT NOT NULL,
        fecha_asignacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_acceso (id_zona, id_usuario)
    )";
    $pdo->exec($sql2);
    echo "Tabla 'zona_accesos' creada o verificada.<br>";

    // Update: Add 'zona_geografica' to 'usuarios' if not exists
    $colCheck = $pdo->query("SHOW COLUMNS FROM usuarios LIKE 'zona_geografica'");
    if ($colCheck->rowCount() == 0) {
        $pdo->exec("ALTER TABLE usuarios ADD COLUMN zona_geografica VARCHAR(100) DEFAULT 'Desconocido'");
        echo "Columna 'zona_geografica' agregada a tabla 'usuarios'.<br>";
    }

    echo "Setup completado exitosamente.";
} catch (PDOException $e) {
    die("Error en setup: " . $e->getMessage());
}
?>
