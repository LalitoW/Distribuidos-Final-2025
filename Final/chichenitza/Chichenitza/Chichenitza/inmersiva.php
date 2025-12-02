<?php
session_start();
$nombreUsuario = $_SESSION['usuario_nombre'] ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <title>Chichén Itzá | Experiencia Inmersiva</title>
    <link rel="stylesheet" href="css/styles.css" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <style>
        .immersive-container {
            width: 100%;
            height: 80vh;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
            margin-top: 2rem;
            border: 1px solid var(--glass-border);
        }
        iframe {
            width: 100%;
            height: 100%;
            border: 0;
        }
    </style>
</head>
<body>
<div class="site-shell">
    <header class="app-header">
        <div class="app-header-inner">
            <div class="brand-text">
                <strong>Chichén Itzá</strong>
                <span>Experiencia 360°</span>
            </div>
            <nav class="app-nav">
                <a href="recorridos.php">← Volver a Recorridos</a>
            </nav>
        </div>
    </header>

    <main class="app-main">
        <section class="container">
            <div style="text-align: center; margin-bottom: 1rem;">
                <h1>Explora Chichén Itzá en 360°</h1>
                <p class="section-subtitle">Camina virtualmente por la zona arqueológica.</p>
            </div>

            <div class="immersive-container">
                <iframe src="https://www.google.com/maps/embed?pb=!4v1764644225773!6m8!1m7!1s-wuyM783r-HpaKL56wGOyg!2m2!1d20.68379693965515!2d-88.56886782826753!3f155.6071929830068!4f10.7339381916115!5f0.7820865974627469" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
            </div>
        </section>
    </main>

    <footer class="app-footer">
        Proyecto académico · Chichén Itzá Virtual
    </footer>
</div>
</body>
</html>
