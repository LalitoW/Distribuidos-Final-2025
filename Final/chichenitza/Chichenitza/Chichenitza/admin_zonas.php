<?php
session_start();
require 'config.php';

// Solo admin
if (!isset($_SESSION['usuario_id']) || ($_SESSION['usuario_rol'] ?? '') !== 'admin') {
    header("Location: index.php");
    exit;
}

$msg = '';

// Handle Create Zone
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_zone'])) {
    $nombre = trim($_POST['nombre']);
    $desc = trim($_POST['descripcion']);
    $img = trim($_POST['imagen']);
    $audio = trim($_POST['audio']);
    
    if ($nombre) {
        try {
            $stmt = $pdo->prepare("INSERT INTO zonas (nombre, descripcion, imagen, audio, creado_por) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$nombre, $desc, $img, $audio, $_SESSION['usuario_id']]);
            $msg = "Zona creada exitosamente.";
        } catch (PDOException $e) {
            $msg = "Error al crear zona: " . $e->getMessage();
        }
    }
}

// Handle Assign User
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_user'])) {
    $idZona = (int)$_POST['id_zona'];
    $idUsuario = (int)$_POST['id_usuario'];
    
    try {
        $stmt = $pdo->prepare("INSERT INTO zona_accesos (id_zona, id_usuario) VALUES (?, ?)");
        $stmt->execute([$idZona, $idUsuario]);
        $msg = "Usuario asignado exitosamente.";
    } catch (PDOException $e) {
        $msg = "Error al asignar (¿ya existe?): " . $e->getMessage();
    }
}

// Fetch Data
$zonas = $pdo->query("SELECT * FROM zonas ORDER BY id_zona DESC")->fetchAll();
$usuarios = $pdo->query("SELECT id_usuario, nombre, email, rol FROM usuarios ORDER BY nombre")->fetchAll();

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Admin Zonas | Chichén Itzá</title>
    <link rel="stylesheet" href="css/styles.css">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        .admin-container { max-width: 800px; margin: 2rem auto; padding: 1rem; }
        .form-card { background: #1e293b; padding: 1.5rem; border-radius: 8px; margin-bottom: 2rem; }
        .form-group { margin-bottom: 1rem; }
        label { display: block; margin-bottom: 0.5rem; color: var(--text-muted); }
        input, textarea, select { width: 100%; padding: 0.8rem; background: #0f172a; border: 1px solid #334155; color: white; border-radius: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
        th, td { padding: 0.8rem; text-align: left; border-bottom: 1px solid #334155; }
    </style>
</head>
<body>
<div class="site-shell">
    <header class="app-header">
        <div class="app-header-inner">
            <div class="brand-text"><strong>Admin Zonas</strong></div>
            <nav class="app-nav">
                <a href="index.php">Inicio</a>
                <a href="logout.php" class="btn btn-primary">Salir</a>
            </nav>
        </div>
    </header>

    <main class="app-main">
        <div class="admin-container">
            <h1>Gestión de Zonas Privadas</h1>
            
            <?php if ($msg): ?>
                <div style="background: rgba(16, 185, 129, 0.2); color: #34d399; padding: 1rem; border-radius: 4px; margin-bottom: 1rem;">
                    <?php echo htmlspecialchars($msg); ?>
                </div>
            <?php endif; ?>

            <!-- Crear Zona -->
            <div class="form-card">
                <h2>Crear Nueva Zona</h2>
                <form method="POST">
                    <input type="hidden" name="create_zone" value="1">
                    <div class="form-group">
                        <label>Nombre de la Zona</label>
                        <input type="text" name="nombre" required placeholder="Ej. Recorrido VIP">
                    </div>
                    <div class="form-group">
                        <label>Descripción</label>
                        <textarea name="descripcion" rows="3" placeholder="Detalles del recorrido..."></textarea>
                    </div>
                    <div class="form-group">
                        <label>Imagen (Nombre archivo en /img)</label>
                        <input type="text" name="imagen" placeholder="Ej. vip_tour.jpg">
                    </div>
                    <div class="form-group">
                        <label>Audio (Nombre archivo en /audio)</label>
                        <input type="text" name="audio" placeholder="Ej. vip_audio.mp3">
                    </div>
                    <button type="submit" class="btn btn-primary">Crear Zona</button>
                </form>
            </div>

            <!-- Asignar Usuario -->
            <div class="form-card">
                <h2>Asignar Acceso</h2>
                <form method="POST">
                    <input type="hidden" name="assign_user" value="1">
                    <div class="form-group">
                        <label>Seleccionar Zona</label>
                        <select name="id_zona" required>
                            <?php foreach ($zonas as $z): ?>
                                <option value="<?php echo $z['id_zona']; ?>">
                                    <?php echo htmlspecialchars($z['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Seleccionar Usuario</label>
                        <select name="id_usuario" required>
                            <?php foreach ($usuarios as $u): ?>
                                <option value="<?php echo $u['id_usuario']; ?>">
                                    <?php echo htmlspecialchars($u['nombre']); ?> (<?php echo $u['rol']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">Asignar</button>
                </form>
            </div>

            <!-- Lista de Zonas -->
            <h2>Zonas Existentes</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Imagen</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($zonas as $z): ?>
                        <tr>
                            <td><?php echo $z['id_zona']; ?></td>
                            <td><?php echo htmlspecialchars($z['nombre']); ?></td>
                            <td><?php echo htmlspecialchars($z['imagen']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>
</body>
</html>
