<?php
session_start();
require 'config.php';

// Proteger la página: solo usuarios logueados
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.html");
    exit;
}

$nombreUsuario = $_SESSION['usuario_nombre'] ?? '';
$rolUsuario = $_SESSION['usuario_rol'] ?? 'turista'; // Default to turista if not set, but check for 'invitado' later

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <title>Chichén Itzá | Recorridos</title>
    <link rel="stylesheet" href="css/styles.css" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
</head>
<body>
<div class="site-shell">
    <header class="app-header">
        <div class="app-header-inner">
            <div class="brand-text">
                <strong>Chichén Itzá</strong>
                <span>Recorridos virtuales</span>
            </div>

            <nav class="app-nav" aria-label="Navegación principal">
                <a href="index.php">Inicio</a>
                <a href="recorridos.php" class="active">Recorridos</a>

                <span class="user-greeting">
                    Hola, <?php echo htmlspecialchars($nombreUsuario); ?>
                </span>
                <a href="logout.php" class="btn btn-primary" style="padding: 0.4rem 0.8rem; margin-left: 0.5rem;">
                    Cerrar sesión
                </a>
            </nav>
        </div>
    </header>

    <main class="app-main">
        <section class="container">
            <h1>Selecciona un punto de interés</h1>
            <p class="section-subtitle">
                Elige un punto de interés para iniciar tu recorrido virtual.
            </p>

            <!-- Zonas Privadas -->
            <?php
            try {
                $stmt = $pdo->prepare("
                    SELECT z.* 
                    FROM zonas z 
                    JOIN zona_accesos za ON z.id_zona = za.id_zona 
                    WHERE za.id_usuario = ?
                ");
                $stmt->execute([$_SESSION['usuario_id']]);
                $misZonas = $stmt->fetchAll();

                if ($misZonas) {
                    echo '<h2 style="margin-top:2rem; color:var(--primary);">Mis Zonas Exclusivas</h2>';
                    echo '<div class="poi-grid">';
                    foreach ($misZonas as $z) {
                        echo '
                        <a href="zona.php?id=' . $z['id_zona'] . '" class="poi-card" style="border: 1px solid var(--primary);">
                            <img src="img/' . htmlspecialchars($z['imagen'] ?: 'hero_bg.png') . '" class="poi-img">
                            <div class="poi-info">
                                <h3>' . htmlspecialchars($z['nombre']) . '</h3>
                                <p>' . htmlspecialchars($z['descripcion']) . '</p>
                                <span style="font-size:0.8rem; color:var(--primary);">Acceso Privado</span>
                            </div>
                        </a>
                        ';
                    }
                    echo '</div>';
                    echo '<hr style="border-color:#334155; margin: 2rem 0;">';
                }
            } catch (PDOException $e) {
                // Silenciar error si tabla no existe aún
            }
            ?>

            <div class="poi-grid">
                <!-- IDs basados en la DB: 1=Kukulkan, 2=Juego Pelota, 3=Caracol, 4=Guerreros, 5=Cenote -->
                <?php
                // Helper para generar link o bloqueo
                function renderCard($id, $img, $title, $desc, $rol) {
                    $isInvitado = ($rol === 'invitado');
                    $href = $isInvitado ? '#' : "tour.php?id=$id";
                    $onclick = $isInvitado ? 'onclick="alert(\'Los invitados no tienen acceso a los recorridos. Por favor regístrate como turista.\'); return false;"' : '';
                    $style = $isInvitado ? 'style="filter: grayscale(1); opacity: 0.8; cursor: not-allowed;"' : '';
                    
                    echo "
                    <a href=\"$href\" class=\"poi-card\" $onclick $style>
                        <img src=\"img/$img\" alt=\"$title\" class=\"poi-img\">
                        <div class=\"poi-info\">
                            <h3>$title</h3>
                            <p>$desc</p>
                        </div>
                    </a>
                    ";
                }

                renderCard(1, 'elcastillo.jpg', 'El Castillo', 'Pirámide principal dedicada a Kukulkán. Recorrido introductorio.', $rolUsuario);
                renderCard(2, 'eljuegodepelota.jpg', 'Gran Juego de Pelota', 'Recorrido centrado en el juego ritual y su simbolismo.', $rolUsuario);
                renderCard(5, 'cenotesagrado.jpg', 'Cenote Sagrado', 'Enfoque en los rituales, el agua y el ambiente.', $rolUsuario);
                renderCard(4, 'templodeguerreros.jpg', 'Templo de los Guerreros', 'Relieves, columnas y el papel militar-religioso en la ciudad.', $rolUsuario);
                renderCard(3, 'elobservatorio.jpg', 'El Observatorio', 'Astronomía maya y observación del cielo.', $rolUsuario);
                ?>

                <!-- Experiencia Inmersiva 360 -->
                <?php
                    $isInvitado = ($rolUsuario === 'invitado');
                    $href360 = $isInvitado ? '#' : "inmersiva.php";
                    $onclick360 = $isInvitado ? 'onclick="alert(\'Los invitados no tienen acceso a la experiencia inmersiva.\'); return false;"' : '';
                    $style360 = $isInvitado ? 'filter: grayscale(1); opacity: 0.8; cursor: not-allowed;' : '';
                ?>
                <a href="<?php echo $href360; ?>" class="poi-card" <?php echo $onclick360; ?> style="border-color: var(--secondary); <?php echo $style360; ?>">
                    <div style="position: relative;">
                        <img src="img/imagenChichen_Itza.jpg" alt="Experiencia 360" class="poi-img" style="filter: brightness(0.7);">
                        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: rgba(0,0,0,0.6); padding: 10px; border-radius: 50%;">
                            <svg width="40" height="40" viewBox="0 0 24 24" fill="white"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 14H9V8h2v8zm4 0h-2V8h2v8z"/></svg>
                        </div>
                    </div>
                    <div class="poi-info">
                        <h3 style="color: var(--secondary);">Experiencia Inmersiva 360°</h3>
                        <p>Camina virtualmente por Chichén Itzá con Google Street View.</p>
                    </div>
                </a>
            </div>
        </section>
    </main>

    <footer class="app-footer">
        Proyecto académico · Chichén Itzá Virtual
    </footer>
</div>
</body>
</html>