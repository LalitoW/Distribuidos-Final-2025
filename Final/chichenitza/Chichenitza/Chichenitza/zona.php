<?php
session_start();
require 'config.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.html");
    exit;
}

$idZona = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$userId = $_SESSION['usuario_id'];
$userRol = $_SESSION['usuario_rol'] ?? 'turista';

// Check Access: Admin or Assigned
$hasAccess = false;
if ($userRol === 'admin') {
    $hasAccess = true;
} else {
    $stmt = $pdo->prepare("SELECT 1 FROM zona_accesos WHERE id_zona = ? AND id_usuario = ?");
    $stmt->execute([$idZona, $userId]);
    if ($stmt->fetch()) {
        $hasAccess = true;
    }
}

if (!$hasAccess) {
    die("Acceso denegado. No tienes permiso para ver esta zona.");
}

// Fetch Zone Info
$stmt = $pdo->prepare("SELECT * FROM zonas WHERE id_zona = ?");
$stmt->execute([$idZona]);
$zona = $stmt->fetch();

if (!$zona) {
    die("Zona no encontrada.");
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($zona['nombre']); ?> | Chichén Itzá</title>
    <link rel="stylesheet" href="css/styles.css">
    <meta name="viewport" content="width=device-width, initial-scale=1">
</head>
<body>
<div class="site-shell">
    <header class="app-header">
        <div class="app-header-inner">
            <div class="brand-text"><strong>Zona Privada</strong></div>
            <nav class="app-nav">
                <a href="recorridos.php">Volver</a>
            </nav>
        </div>
    </header>

    <main class="app-main">
        <section class="container">
            <h1><?php echo htmlspecialchars($zona['nombre']); ?></h1>
            
            <div class="tour-layout">
                <div class="tour-media-column">
                    <?php if ($zona['imagen']): ?>
                        <img src="img/<?php echo htmlspecialchars($zona['imagen']); ?>" style="width:100%; border-radius:16px; margin-bottom:1rem;">
                    <?php endif; ?>

                    <?php if ($zona['audio']): ?>
                        <div class="audio-guide-card">
                            <h4>Audio Guía Exclusiva</h4>
                            <audio controls style="width: 100%;">
                                <source src="audio/<?php echo htmlspecialchars($zona['audio']); ?>" type="audio/mpeg">
                            </audio>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="tour-content">
                    <h3>Descripción</h3>
                    <p><?php echo nl2br(htmlspecialchars($zona['descripcion'])); ?></p>
                </div>
            </div>
        </section>
    </main>
</div>
</body>
</html>
