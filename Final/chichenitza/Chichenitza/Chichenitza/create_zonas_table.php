<?php
require 'config.php';

try {
    $sql = "CREATE TABLE IF NOT EXISTS zonas (
        id_zona INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(100) NOT NULL,
        descripcion TEXT,
        imagen_url VARCHAR(255),
        capacidad INT DEFAULT 50,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";

    $pdo->exec($sql);
    echo "Tabla 'zonas' creada o verificada correctamente.<br>";
    
    // Insertar datos de prueba si está vacía
    $stmt = $pdo->query("SELECT COUNT(*) FROM zonas");
    if ($stmt->fetchColumn() == 0) {
        $sqlInsert = "INSERT INTO zonas (nombre, descripcion, capacidad) VALUES 
            ('El Castillo', 'La pirámide principal de Kukulkán.', 100),
            ('Juego de Pelota', 'El campo de juego de pelota más grande de Mesoamérica.', 80),
            ('Cenote Sagrado', 'Lugar de ofrendas y rituales sagrados.', 50)";
        $pdo->exec($sqlInsert);
        echo "Datos de prueba insertados.<br>";
    }

} catch (PDOException $e) {
    die("Error al crear tabla zonas: " . $e->getMessage());
}
?>
