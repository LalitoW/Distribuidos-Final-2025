<?php
session_start();
$logged = isset($_SESSION['usuario_id']);
$nombreUsuario = $_SESSION['usuario_nombre'] ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <title>Chichén Itzá | Inicio</title>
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
                <a href="index.php" class="active">Inicio</a>

                <?php if (!$logged): ?>
                    <!-- Enlaces para visitantes -->
                    <a href="login.html">Iniciar sesión</a>
                    <a href="register.html">Registrarse</a>
                <?php else: ?>

                    <!-- Enlaces SOLO para usuarios logueados Boton de Perfil-->
                    <?php if (($_SESSION['usuario_rol'] ?? '') === 'admin'): ?>
                        <a href="profile_admin.php" class="btn btn-primary" style="margin-right: 10px;">
                            Administrar perfiles
                        </a>
                    <?php else: ?>
                        <a href="profile.php" class="btn btn-primary" style="margin-right: 10px;">
                            Perfil
                        </a>
                    <?php endif; ?>
                    <a href="recorridos.html" class="btn btn-primary" style="margin-right: 10px;">
                        Recorridos
                    </a>


                    <!-- Usuario logueado: saludo + cerrar sesión -->
                    <span class="user-greeting">
                        Hola, <?php echo htmlspecialchars($nombreUsuario); ?>
                    </span>
                    <a href="logout.php"
                       class="btn btn-primary"
                       style="padding: 0.4rem 0.8rem; margin-left: 0.5rem;">
                        Cerrar sesión
                    </a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="app-main">
        <section class="hero-section">
            <img src="img/hero_bg.png" alt="Chichén Itzá Sunset" class="hero-bg">
            <div class="hero-content">
                <h1 class="hero-title">Descubre la Magia Maya</h1>
                <p class="hero-subtitle">
                    Explora Chichén Itzá desde cualquier lugar del mundo. Recorridos virtuales inmersivos, guías expertos y una experiencia inolvidable.
                </p>
                <div class="hero-actions">
                    <a href="register.html" class="btn btn-primary">Comenzar Aventura</a>
                    <a href="login.html" class="btn btn-ghost">Iniciar Sesión</a>
                </div>
            </div>
        </section>

        <section class="container">
            <h2 style="text-align:center; margin-bottom:2rem; font-size:2rem;">Nuestros Recorridos</h2>
            <div class="poi-grid">
                <?php
                function renderIndexCard($id, $img, $title, $desc, $logged) {
                    $href = $logged ? "tour.php?id=$id" : "login.html";
                    echo "
                    <a href=\"$href\" class=\"poi-card\">
                        <img src=\"img/$img\" alt=\"$title\" class=\"poi-img\">
                        <div class=\"poi-info\">
                            <h3>$title</h3>
                            <p>$desc</p>
                        </div>
                    </a>
                    ";
                }

                renderIndexCard(1, 'elcastillo.jpg', 'El Castillo', 'La icónica pirámide de Kukulkán, maravilla del mundo moderno.', $logged);
                renderIndexCard(5, 'cenotesagrado.jpg', 'Cenote Sagrado', 'Lugar de rituales y ofrendas sagradas a los dioses mayas.', $logged);
                renderIndexCard(2, 'eljuegodepelota.jpg', 'Juego de Pelota', 'El campo de juego más grande y mejor conservado de Mesoamérica.', $logged);
                ?>
            </div>
        </section>
    </main>

        <!-- ⭐ PANEL CLICKEABLE AQUÍ ⭐ -->
    <?php $panelLink = $logged ? "recorridos.php" : "register.html"; ?>

    <section class="panel-section">
        <a href="<?php echo $panelLink; ?>" class="panel-card">
            <div class="panel-card-inner">

                <img src="img/imagenChichen_Itza.jpg" class="panel-img" alt="Recorridos">

                <div class="panel-info">
                    <h3 class="panel-title">Recorridos Virtuales</h3>
                    <p class="panel-desc">
                        Entra al recorrido interactivo de Chichén Itzá y descubre sus zonas principales.
                    </p>
                </div>

            </div>
        </a>
    </section>
    </main>

    <footer class="app-footer">
        Proyecto académico · Chichén Itzá Virtual
    </footer>
</div>
</body>
</html>