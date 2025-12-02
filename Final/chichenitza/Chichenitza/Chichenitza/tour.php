<?php
session_start();
require 'config.php';

// Solo usuarios logueados
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.html");
    exit;
}

$userId        = $_SESSION['usuario_id'];
$nombreUsuario = $_SESSION['usuario_nombre'] ?? '';
$rolUsuario    = $_SESSION['usuario_rol'] ?? 'turista';

// ID del punto recibido por URL
$idPunto = isset($_GET['id']) ? (int)$_GET['id'] : 1;

// Obtener info del punto desde la DB
try {
    $stmt = $pdo->prepare("SELECT * FROM puntos_interes WHERE id_punto = ?");
    $stmt->execute([$idPunto]);
    $puntoInfo = $stmt->fetch();

    if (!$puntoInfo) {
        header("Location: recorridos.php");
        exit;
    }
} catch (PDOException $e) {
    die("Error al cargar el punto: " . $e->getMessage());
}

// --- LÓGICA DE CHAT (API SIMPLE) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_chat'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'] ?? '';

    if ($action === 'send') {
        $mensaje = trim($_POST['mensaje'] ?? '');
        if ($mensaje !== '') {
            try {
                $stmt = $pdo->prepare("INSERT INTO chat_tours (id_punto, id_usuario, mensaje) VALUES (?, ?, ?)");
                $stmt->execute([$idPunto, $userId, $mensaje]);
                echo json_encode(['status' => 'ok']);
            } catch (PDOException $e) {
                echo json_encode(['status' => 'error', 'msg' => $e->getMessage()]);
            }
        } else {
            echo json_encode(['status' => 'empty']);
        }
    } elseif ($action === 'fetch') {
        try {
            // Traer últimos 50 mensajes con info de usuario y avatar
            $stmt = $pdo->prepare("
                SELECT c.mensaje, c.fecha, u.id_usuario, u.nombre, u.rol 
                FROM chat_tours c
                JOIN usuarios u ON c.id_usuario = u.id_usuario
                WHERE c.id_punto = ?
                ORDER BY c.fecha ASC
            ");
            $stmt->execute([$idPunto]);
            $mensajes = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Procesar avatar URL
            foreach ($mensajes as &$msg) {
                $pfpPath = 'img/pfp/' . $msg['id_usuario'] . '.jpg';
                $msg['avatar'] = file_exists($pfpPath) ? $pfpPath . '?t=' . time() : "https://ui-avatars.com/api/?name=" . urlencode($msg['nombre']) . "&background=random";
            }
            
            echo json_encode(['status' => 'ok', 'data' => $mensajes]);
        } catch (PDOException $e) {
            echo json_encode(['status' => 'error', 'msg' => $e->getMessage()]);
        }
    } elseif ($action === 'rate_tour') {
        $stars = intval($_POST['stars'] ?? 0);
        if ($stars < 1 || $stars > 5) {
            echo json_encode(['status' => 'error', 'msg' => 'Calificación inválida']);
            exit;
        }
        try {
            // Verificar si ya calificó
            $stmt = $pdo->prepare("SELECT id_calificacion FROM calificaciones_recorridos WHERE id_punto = ? AND id_usuario = ?");
            $stmt->execute([$idPunto, $userId]);
            if ($stmt->fetch()) {
                // Actualizar
                $stmt = $pdo->prepare("UPDATE calificaciones_recorridos SET estrellas = ?, fecha = NOW() WHERE id_punto = ? AND id_usuario = ?");
                $stmt->execute([$stars, $idPunto, $userId]);
            } else {
                // Insertar
                $stmt = $pdo->prepare("INSERT INTO calificaciones_recorridos (id_punto, id_usuario, estrellas) VALUES (?, ?, ?)");
                $stmt->execute([$idPunto, $userId, $stars]);
                
                // Dar puntos al usuario por calificar (Gamificación)
                $pdo->exec("UPDATE usuarios SET puntos = puntos + 10 WHERE id_usuario = $userId");
            }
            echo json_encode(['status' => 'ok']);
        } catch (PDOException $e) {
            echo json_encode(['status' => 'error', 'msg' => $e->getMessage()]);
        }
    }
    exit; // Terminar ejecución si es AJAX
}

// Obtener promedio de calificación
$avgRating = 0;
$totalRatings = 0;
try {
    $stmt = $pdo->prepare("SELECT AVG(estrellas) as prom, COUNT(*) as total FROM calificaciones_recorridos WHERE id_punto = ?");
    $stmt->execute([$idPunto]);
    $res = $stmt->fetch();
    $avgRating = round($res['prom'] ?? 0, 1);
    $totalRatings = $res['total'];
} catch (PDOException $e) {}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <title>Recorrido · <?php echo htmlspecialchars($puntoInfo['nombre']); ?></title>
    <link rel="stylesheet" href="css/styles.css" />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <style>
        /* Estilos del chat */
        .chat-container {
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 1rem;
            margin-top: 2rem;
            max-width: 800px;
        }
        .chat-box {
            height: 300px;
            overflow-y: auto;
            border: 1px solid #eee;
            padding: 1rem;
            margin-bottom: 1rem;
            background: #f9f9f9;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .chat-message {
            max-width: 80%;
            padding: 8px 12px;
            border-radius: 12px;
            font-size: 0.95rem;
            line-height: 1.4;
            position: relative;
        }
        .chat-message .meta {
            font-size: 0.75rem;
            margin-bottom: 4px;
            font-weight: bold;
            display: block;
        }
        
        /* Burbujas según rol */
        .chat-bubble-guide {
            align-self: flex-start;
            background-color: #ffd700; /* Dorado */
            color: #000;
            border-bottom-left-radius: 2px;
        }
        .chat-bubble-tourist {
            align-self: flex-start;
            background-color: #e0e0e0; /* Plateado/Gris */
            color: #000;
            border-bottom-left-radius: 2px;
        }
        /* Mis mensajes (opcional: alinearlos a la derecha si se quisiera, 
           pero el requerimiento pide colores por rol, no por "yo vs otros") */

        .chat-input-area {
            display: flex;
            gap: 10px;
        }
        .chat-input {
            flex: 1;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
        }
    </style>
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
                <a href="recorridos.php">Recorridos</a>

                <span class="user-greeting">
                    Hola, <?php echo htmlspecialchars($nombreUsuario); ?>
                    (<?php echo htmlspecialchars($rolUsuario); ?>)
                </span>
                <a href="logout.php" class="btn btn-primary" style="padding: 0.4rem 0.8rem; margin-left: 0.5rem;">
                    Cerrar sesión
                </a>
            </nav>
        </div>
    </header>

    <main class="app-main">
        <section class="container">
            <h1>Recorrido: <?php echo htmlspecialchars($puntoInfo['nombre']); ?></h1>
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 1rem;">
                <span style="color: #f59e0b; font-size: 1.2rem;">★ <?php echo $avgRating; ?></span>
                <span style="color: var(--text-muted); font-size: 0.9rem;">(<?php echo $totalRatings; ?> calificaciones)</span>
            </div>
            <p class="section-subtitle">
                <?php echo htmlspecialchars($puntoInfo['descripcion_resumen']); ?>
            </p>

            <!-- Contenedor del recorrido -->
            <section class="tour-layout">
                <div class="tour-media-column">
                    <!-- Imagen Principal -->
                    <div class="tour-media">
                        <img id="tour-image" src="img/<?php echo htmlspecialchars($puntoInfo['imagen_principal']); ?>" alt="Imagen del sitio" style="width:100%; border-radius:16px; box-shadow: 0 4px 20px rgba(0,0,0,0.3);" />
                    </div>

                    <!-- Audio Guía -->
                    <div class="audio-guide-card">
                        <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 10px;">
                            <div style="background: var(--primary); width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="white"><path d="M8 5v14l11-7z"/></svg>
                            </div>
                            <div>
                                <h4 style="margin: 0; color: var(--text-main);">Audio Guía</h4>
                                <span style="font-size: 0.8rem; color: var(--text-muted);">Narrado</span>
                            </div>
                        </div>
                        <!-- Audio Real -->
                        <audio controls style="width: 100%; margin-top: 10px;">
                            <source src="audio/tour_<?php echo $idPunto; ?>.mp3" type="audio/mpeg">
                            Tu navegador no soporta el elemento de audio.
                        </audio>
                    </div>

                    <!-- Galería de Imágenes (Simulada con la misma imagen por ahora o placeholders) -->
                    <h3 style="margin-top: 2rem; margin-bottom: 1rem; font-size: 1.2rem;">Galería</h3>
                    <div class="gallery-grid">
                        <img src="img/<?php echo htmlspecialchars($puntoInfo['imagen_principal']); ?>" class="gallery-thumb" alt="Vista Principal">
                        <!-- Imágenes dinámicas según ID -->
                        <img src="img/<?php echo $idPunto; ?>.png" class="gallery-thumb" alt="Detalle">
                        <img src="img/<?php echo $idPunto; ?>.1.png" class="gallery-thumb" alt="Vista Aérea">
                    </div>

                    <!-- Curiosidades -->
                    <div class="did-you-know-card">
                        <h4 style="color: var(--secondary); margin-bottom: 0.5rem;">¿Sabías que?</h4>
                        <p style="font-size: 0.95rem; color: var(--text-muted);">
                            <?php 
                            $curiosidades = [
                                1 => "Durante los equinoccios, la luz del sol crea una sombra que parece una serpiente descendiendo por la escalinata de El Castillo.",
                                2 => "El Juego de Pelota de Chichén Itzá tiene una acústica tan perfecta que un susurro en un extremo puede escucharse en el otro, a 160 metros de distancia.",
                                5 => "El Cenote Sagrado fue un lugar de peregrinación donde se arrojaban ofrendas de oro, jade y cerámica como tributo a los dioses del agua.",
                                3 => "El Observatorio, o El Caracol, tiene ventanas alineadas con posiciones astronómicas clave, como la puesta de sol en los equinoccios.",
                                4 => "El Templo de los Guerreros está rodeado por 'Las Mil Columnas', que originalmente sostenían un techo inmenso."
                            ];
                            echo $curiosidades[$idPunto] ?? "Este sitio es una maravilla de la ingeniería maya antigua.";
                            ?>
                        </p>
                    </div>
                </div>

                <div class="tour-content">
                    <div class="live-guide">
                        <h3>Chat del Recorrido</h3>
                        <p class="section-subtitle">
                            Interactúa con el guía y otros visitantes en este punto.
                        </p>
                        
                        <div class="chat-container">
                            <div id="chat-box" class="chat-box">
                                <!-- Mensajes cargados vía JS -->
                                <div style="text-align:center; color:#999; margin-top:20px;">Cargando chat...</div>
                            </div>
                            
                            <form id="chat-form" class="chat-input-area">
                                <input type="text" id="chat-msg" class="chat-input" placeholder="Escribe un mensaje..." required autocomplete="off">
                                <button type="submit" class="btn btn-primary">Enviar</button>
                            </form>
                        </div>
                    </div>

                    <!-- Calificar Experiencia -->
                    <div class="did-you-know-card" style="margin-top: 2rem; background: rgba(14, 165, 233, 0.1); border-color: rgba(14, 165, 233, 0.3);">
                        <h4 style="color: var(--primary); margin-bottom: 0.5rem;">Califica esta experiencia</h4>
                        <div class="rating-stars" style="font-size: 1.5rem; cursor: pointer; color: #ccc;">
                            <span data-val="1">★</span>
                            <span data-val="2">★</span>
                            <span data-val="3">★</span>
                            <span data-val="4">★</span>
                            <span data-val="5">★</span>
                        </div>
                        <p id="rating-msg" style="font-size: 0.8rem; margin-top: 5px; color: var(--text-muted);">Toca una estrella para calificar</p>
                    </div>
                </div>
            </section>
        </section>
    </main>

    <footer class="app-footer">
        Proyecto académico · Chichén Itzá Virtual
    </footer>
<script src="js/models.js"></script>
<div id="lightbox-modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.9); z-index:1000; align-items:center; justify-content:center; cursor:zoom-out;">
    <span style="position:absolute; top:20px; right:30px; color:white; font-size:40px; cursor:pointer;">&times;</span>
    <img id="lightbox-img" src="" style="max-width:90%; max-height:90%; border-radius:8px; box-shadow:0 0 20px rgba(255,255,255,0.1);">
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    // Lightbox Logic
    const modal = document.getElementById('lightbox-modal');
    const modalImg = document.getElementById('lightbox-img');
    const closeBtn = modal.querySelector('span');

    document.querySelectorAll('.gallery-thumb').forEach(img => {
        img.style.cursor = 'zoom-in';
        img.addEventListener('click', (e) => {
            modal.style.display = 'flex';
            modalImg.src = e.target.src;
        });
    });

    modal.addEventListener('click', (e) => {
        if (e.target !== modalImg) {
            modal.style.display = 'none';
        }
    });
});
</script>
<script>
    // --- DEMOSTRACIÓN DEL MODELO DE OBJETOS (REPORTE) ---
    console.group("Reporte: Modelo de Objetos JS");

    try {
        // 1. Crear Zona Geográfica
        const zonaPrincipal = new ZonaGeografica(1, "Zona Arqueológica Principal");
        console.log("Zona creada:", zonaPrincipal);

        // 2. Crear Usuario según sesión PHP
        const currentUserId = <?php echo json_encode($userId); ?>;
        const currentUserName = <?php echo json_encode($nombreUsuario); ?>;
        const currentUserRole = <?php echo json_encode($rolUsuario); ?>;
        
        let usuarioActual;

        if (currentUserRole === 'guia' || currentUserRole === 'admin') {
            // Es un Guía
            usuarioActual = new Guia(currentUserId, currentUserName, "usuario@chichenitza.com");
            // Asociación: Asignar zona al guía
            usuarioActual.asignarZona(zonaPrincipal);
        } else {
            // Es un Turista
            usuarioActual = new Turista(currentUserId, currentUserName, "turista@chichenitza.com");
        }

        console.log("Usuario actual (Instancia):", usuarioActual);
        console.log(usuarioActual.mostrarInfo());

        // 3. Crear Punto de Interés actual
        const puntoActualId = <?php echo json_encode($idPunto); ?>;
        const puntoActualNombre = <?php echo json_encode($puntoInfo['nombre']); ?>;
        
        const puntoObj = new PuntoInteres(puntoActualId, puntoActualNombre, zonaPrincipal);
        console.log("Punto de Interés (Objeto):", puntoObj);

        // 4. Si es turista, registrar visita
        if (usuarioActual instanceof Turista) {
            usuarioActual.visitarPunto(puntoObj);
            console.log("Estado actualizado del turista:", usuarioActual.mostrarInfo());
        }

    } catch (error) {
        console.error("Error en demostración del modelo:", error);
    }
    console.groupEnd();
</script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const chatBox = document.getElementById('chat-box');
    const chatForm = document.getElementById('chat-form');
    const chatMsg = document.getElementById('chat-msg');
    
    // Función para renderizar mensajes
    function renderMessages(messages) {
        chatBox.innerHTML = '';
        if (messages.length === 0) {
            chatBox.innerHTML = '<div style="text-align:center; color:#999; margin-top:20px;">No hay mensajes aún. ¡Sé el primero!</div>';
            return;
        }

        messages.forEach(msg => {
            const div = document.createElement('div');
            // Determinar clase según rol
            const roleClass = (msg.rol === 'guia' || msg.rol === 'admin') ? 'chat-bubble-guide' : 'chat-bubble-tourist';
            
            div.className = `chat-message ${roleClass}`;
            div.style.display = 'flex';
            div.style.alignItems = 'flex-start';
            div.style.gap = '10px';

            // Avatar HTML
            const avatarHtml = `<img src="${msg.avatar}" style="width: 32px; height: 32px; border-radius: 50%; object-fit: cover;">`;

            div.innerHTML = `
                ${roleClass === 'chat-bubble-guide' ? '' : avatarHtml}
                <div>
                    <span class="meta">${escapeHtml(msg.nombre)} (${msg.rol})</span>
                    ${escapeHtml(msg.mensaje)}
                </div>
                ${roleClass === 'chat-bubble-guide' ? avatarHtml : ''}
            `;
            chatBox.appendChild(div);
        });
        
        // Auto-scroll al final
        chatBox.scrollTop = chatBox.scrollHeight;
    }

    function escapeHtml(text) {
        if (!text) return '';
        return text
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    // Cargar mensajes con jQuery
    function fetchMessages() {
        $.ajax({
            url: 'tour.php?id=<?php echo $idPunto; ?>',
            type: 'POST',
            data: {
                ajax_chat: 1,
                action: 'fetch'
            },
            dataType: 'json',
            success: function(data) {
                if (data.status === 'ok') {
                    renderMessages(data.data);
                }
            },
            error: function(xhr, status, error) {
                console.error('Error chat:', error);
            }
        });
    }

    // Enviar mensaje con jQuery
    $('#chat-form').on('submit', function(e) {
        e.preventDefault();
        const msg = $('#chat-msg').val().trim();
        if (!msg) return;

        $.ajax({
            url: 'tour.php?id=<?php echo $idPunto; ?>',
            type: 'POST',
            data: {
                ajax_chat: 1,
                action: 'send',
                mensaje: msg
            },
            dataType: 'json',
            success: function(data) {
                if (data.status === 'ok') {
                    $('#chat-msg').val('');
                    fetchMessages(); // Recargar inmediatamente
                } else {
                    alert('Error al enviar: ' + (data.msg || 'Desconocido'));
                }
            },
            error: function(xhr, status, error) {
                console.error('Error envio:', error);
            }
        });
    });

    // Polling cada 3 segundos
    fetchMessages();
    setInterval(fetchMessages, 3000);

    // Lógica de Rating
    $('.rating-stars span').hover(function() {
        $(this).css('color', '#f59e0b');
        $(this).prevAll().css('color', '#f59e0b');
        $(this).nextAll().css('color', '#ccc');
    }, function() {
        // Reset visual state based on selection (not implemented fully for hover out, simple UX)
        // For simplicity, we just leave it or reset to saved state if we had one.
        // Better: just handle click.
    });

    $('.rating-stars span').click(function() {
        const stars = $(this).data('val');
        // Pintar permanente
        $('.rating-stars span').css('color', '#ccc');
        $(this).css('color', '#f59e0b');
        $(this).prevAll().css('color', '#f59e0b');

        // Enviar AJAX
        $.ajax({
            url: 'tour.php?id=<?php echo $idPunto; ?>',
            type: 'POST',
            data: {
                ajax_chat: 1,
                action: 'rate_tour',
                stars: stars
            },
            dataType: 'json',
            success: function(data) {
                if (data.status === 'ok') {
                    $('#rating-msg').text('¡Gracias por tu calificación!');
                } else {
                    $('#rating-msg').text('Error: ' + data.msg);
                }
            }
        });
    });
});
</script>
</body>
</html>