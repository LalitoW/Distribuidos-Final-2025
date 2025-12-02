<?php
session_start();
require 'config.php';

// Verificar si es admin
if (!isset($_SESSION['usuario_id']) || ($_SESSION['usuario_rol'] ?? 'turista') !== 'admin') {
    die("Acceso denegado. Solo administradores.");
}

// Obtener estadísticas por zona
$stmt = $pdo->query("SELECT zona_geografica, COUNT(*) as total FROM usuarios GROUP BY zona_geografica ORDER BY total DESC");
$stats = $stmt->fetchAll();

// Obtener lista de usuarios con su zona
$stmtUsers = $pdo->query("SELECT id_usuario, nombre, email, zona_geografica, fecha_registro FROM usuarios ORDER BY zona_geografica, nombre");
$users = $stmtUsers->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Admin - Usuarios por Zona | Chichén Itzá</title>
    <link rel="stylesheet" href="css/styles.css">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            text-align: center;
        }
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #d35400;
        }
        .stat-label {
            color: #666;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        th {
            background-color: #f8f9fa;
            font-weight: 600;
        }
        tr:hover {
            background-color: #f1f1f1;
        }
    </style>
</head>
<body>
<div class="site-shell">
    <header class="app-header">
        <div class="app-header-inner">
            <div class="brand-text"><strong>Admin Zonas</strong></div>
            <nav class="app-nav">
                <a href="index.php">Inicio</a>
                <a href="admin_zonas.php">Zonas Arqueológicas</a>
                <a href="admin_usuarios_zonas.php" class="active">Usuarios por Zona</a>
                <a href="logout.php">Salir</a>
            </nav>
        </div>
    </header>

    <main class="app-main">
        <section class="container">
            <h1>Control de Usuarios por Zona Geográfica</h1>
            
            <h2>Estadísticas</h2>
            <div class="stats-grid">
                <?php foreach ($stats as $stat): ?>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stat['total']; ?></div>
                        <div class="stat-label"><?php echo htmlspecialchars($stat['zona_geografica']); ?></div>
                    </div>
                <?php endforeach; ?>
            </div>

            <h2>Listado de Usuarios</h2>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Email</th>
                            <th>Zona</th>
                            <th>Fecha Registro</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?php echo $user['id_usuario']; ?></td>
                                <td><?php echo htmlspecialchars($user['nombre']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td>
                                    <span style="
                                        padding: 4px 8px; 
                                        border-radius: 12px; 
                                        font-size: 0.85rem;
                                        background-color: #e0f2f1; 
                                        color: #00695c;">
                                        <?php echo htmlspecialchars($user['zona_geografica']); ?>
                                    </span>
                                </td>
                                <td><?php echo $user['fecha_registro']; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
</body>
</html>
