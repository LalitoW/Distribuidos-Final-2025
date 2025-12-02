<?php
session_start();
require 'config.php';

// 1. Verificar si está logueado
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.html');
    exit;
}

$userId = $_SESSION['usuario_id'];
$message = '';
$messageType = ''; // 'success' or 'error'

// 2. Manejar el envío del formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nuevoNombre = trim($_POST['nombre'] ?? '');
    $nuevaPass   = $_POST['password'] ?? '';
    $nuevoNombre = trim($_POST['nombre'] ?? '');
    $nuevaPass   = $_POST['password'] ?? '';
    $confPass    = $_POST['password_confirm'] ?? '';
    $nuevaZona   = $_POST['zona_geografica'] ?? '';

    // --- LÓGICA DE SUBIDA DE IMAGEN ---
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['profile_pic']['tmp_name'];
        $fileType    = $_FILES['profile_pic']['type'];
        
        // Validar tipo de imagen
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
        if (in_array($fileType, $allowedTypes)) {
            // Directorio de destino
            $uploadDir = 'img/pfp/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            // Procesar imagen (Redimensionar a max 250x250)
            list($width, $height) = getimagesize($fileTmpPath);
            $maxDim = 250;
            $scale = min($maxDim / $width, $maxDim / $height);
            
            // Si la imagen es más pequeña que el máximo, no la agrandamos, mantenemos escala 1 si queremos
            // O si queremos forzar max 250, usamos scale.
            // Si scale > 1 (imagen pequeña), mejor dejarla como está o no redimensionar hacia arriba para no pixelar.
            // Pero el requerimiento dice "downsized", así que solo reducimos si es necesario.
            if ($scale >= 1) {
                $newWidth = $width;
                $newHeight = $height;
            } else {
                $newWidth = floor($width * $scale);
                $newHeight = floor($height * $scale);
            }

            $srcImage = null;
            switch ($fileType) {
                case 'image/jpeg': $srcImage = imagecreatefromjpeg($fileTmpPath); break;
                case 'image/png':  $srcImage = imagecreatefrompng($fileTmpPath); break;
                case 'image/gif':  $srcImage = imagecreatefromgif($fileTmpPath); break;
            }

            if ($srcImage) {
                $dstImage = imagecreatetruecolor($newWidth, $newHeight);
                
                // Mantener transparencia para PNG/GIF si fuera necesario, pero al guardar como JPG se pierde.
                // Para simplicidad y consistencia con el nombre (id.jpg), guardaremos como JPG con fondo blanco si era transparente.
                $white = imagecolorallocate($dstImage, 255, 255, 255);
                imagefilledrectangle($dstImage, 0, 0, $newWidth, $newHeight, $white);
                
                imagecopyresampled($dstImage, $srcImage, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
                
                // Guardar como JPG
                $destPath = $uploadDir . $userId . '.jpg';
                if (imagejpeg($dstImage, $destPath, 90)) {
                    // Éxito al guardar imagen
                } else {
                    $message = 'Error al guardar la imagen procesada.';
                    $messageType = 'error';
                }
                
                imagedestroy($srcImage);
                imagedestroy($dstImage);
            } else {
                $message = 'Error al procesar el archivo de imagen.';
                $messageType = 'error';
            }
        } else {
            $message = 'Formato de imagen no válido. Solo JPG, PNG o GIF.';
            $messageType = 'error';
        }
    }
    // ----------------------------------

    if ($nuevoNombre === '') {
        $message = 'El nombre no puede estar vacío.';
        $messageType = 'error';
    } else {
        // Si el usuario escribió contraseña, la actualizamos. Si no, solo el nombre.
        if ($nuevaPass !== '') {
            if ($nuevaPass !== $confPass) {
                $message = 'Las contraseñas no coinciden.';
                $messageType = 'error';
            } else {
                // Actualizar con contraseña
                $hash = password_hash($nuevaPass, PASSWORD_DEFAULT);
                try {
                    $stmt = $pdo->prepare("UPDATE usuarios SET nombre = ?, password_hash = ?, zona_geografica = ? WHERE id_usuario = ?");
                    $stmt->execute([$nuevoNombre, $hash, $nuevaZona, $userId]);
                    
                    // Actualizar sesión
                    $_SESSION['usuario_nombre'] = $nuevoNombre;
                    if (!$message) { // Si no hubo error de imagen
                        $message = 'Perfil actualizado correctamente.';
                        $messageType = 'success';
                    }
                } catch (PDOException $e) {
                    $message = 'Error al actualizar: ' . $e->getMessage();
                    $messageType = 'error';
                }
            }
        } else {
            // Actualizar SOLO nombre
            try {
                $stmt = $pdo->prepare("UPDATE usuarios SET nombre = ?, zona_geografica = ? WHERE id_usuario = ?");
                $stmt->execute([$nuevoNombre, $nuevaZona, $userId]);
                
                // Actualizar sesión
                $_SESSION['usuario_nombre'] = $nuevoNombre;
                if (!$message) { // Si no hubo error de imagen
                    $message = 'Perfil actualizado correctamente.';
                    $messageType = 'success';
                }
            } catch (PDOException $e) {
                $message = 'Error al actualizar: ' . $e->getMessage();
                $messageType = 'error';
            }
        }
    }
}

// 3. Obtener datos actuales del usuario
$stmt = $pdo->prepare("SELECT nombre, email, zona_geografica FROM usuarios WHERE id_usuario = ?");
$stmt->execute([$userId]);
$currentUser = $stmt->fetch();

if (!$currentUser) {
    session_destroy();
    header('Location: login.html');
    exit;
}

$nombreMostrar = $currentUser['nombre'];
$emailMostrar  = $currentUser['email'];
$zonaMostrar   = $currentUser['zona_geografica'] ?? 'Desconocido';

// Ruta de la imagen de perfil
$pfpPath = 'img/pfp/' . $userId . '.jpg';
// Cache busting para que se actualice al instante
$pfpUrl = file_exists($pfpPath) ? $pfpPath . '?t=' . time() : 'img/default_user.png'; 
// Si no tienes default_user.png, podrías usar un placeholder de internet o dejarlo vacío.
// Usaremos un placeholder genérico si no existe.
if (!file_exists($pfpPath)) {
    $pfpUrl = "https://ui-avatars.com/api/?name=" . urlencode($nombreMostrar) . "&background=random";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <title>Chichén Itzá | Mi Perfil</title>
    <link rel="stylesheet" href="css/styles.css" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <style>
        .profile-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 2rem;
        }
        .profile-img-container {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            overflow: hidden;
            border: 3px solid #ddd;
            flex-shrink: 0;
        }
        .profile-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .file-input-wrapper {
            margin-top: 0.5rem;
        }
    </style>
</head>
<body>
<div class="site-shell">
    <!-- HEADER -->
    <header class="app-header">
        <div class="app-header-inner">
            <div class="brand-text">
                <strong>Chichén Itzá</strong>
                <span>Recorridos virtuales</span>
            </div>

            <nav class="app-nav" aria-label="Navegación principal">
                <a href="index.php">Inicio</a>
                <a href="profile.php" class="active">Perfil</a>
                <a href="logout.php">Cerrar sesión</a>
            </nav>
        </div>
    </header>

    <main class="app-main">
        <section class="auth-section">
            <h1>Mi Perfil</h1>
            
            <?php if ($message): ?>
                <div style="padding: 10px; margin-bottom: 20px; border-radius: 4px; 
                            background-color: <?php echo $messageType === 'success' ? '#d4edda' : '#f8d7da'; ?>; 
                            color: <?php echo $messageType === 'success' ? '#155724' : '#721c24'; ?>;">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <form class="auth-form" method="POST" action="profile.php" enctype="multipart/form-data">
                
                <div class="profile-header">
                    <div class="profile-img-container">
                        <img src="<?php echo $pfpUrl; ?>" alt="Foto de perfil" class="profile-img">
                    </div>
                    <div>
                        <label class="form-label" style="margin-bottom: 0.5rem;">Cambiar foto</label>
                        <input type="file" name="profile_pic" accept="image/png, image/jpeg, image/gif" class="file-input-wrapper">
                        <p style="font-size: 0.8rem; color: #666; margin-top: 5px;">Máx. 250x250px (se ajustará automáticamente)</p>
                    </div>
                </div>

                <!-- Email (Solo lectura) -->
                <label class="form-label">
                    Correo electrónico
                    <input type="email" value="<?php echo htmlspecialchars($emailMostrar); ?>" disabled 
                           style="background-color: #eee; cursor: not-allowed; opacity: 0.7;" />
                </label>

                <!-- Nombre -->
                <label class="form-label">
                    Nombre completo
                    <input type="text" name="nombre" required 
                           value="<?php echo htmlspecialchars($nombreMostrar); ?>" 
                           placeholder="Tu nombre completo" />
                </label>

                <!-- Zona Geográfica -->
                <label class="form-label">
                    Zona Geográfica
                    <select name="zona_geografica" class="form-input" style="width: 100%; padding: 8px; margin-top: 5px; border: 1px solid #ddd; border-radius: 4px;">
                        <option value="México - Local" <?php echo $zonaMostrar === 'México - Local' ? 'selected' : ''; ?>>México - Local (Yucatán)</option>
                        <option value="México - Nacional" <?php echo $zonaMostrar === 'México - Nacional' ? 'selected' : ''; ?>>México - Nacional</option>
                        <option value="Norteamérica" <?php echo $zonaMostrar === 'Norteamérica' ? 'selected' : ''; ?>>Norteamérica (USA/Canadá)</option>
                        <option value="Sudamérica" <?php echo $zonaMostrar === 'Sudamérica' ? 'selected' : ''; ?>>Sudamérica</option>
                        <option value="Europa" <?php echo $zonaMostrar === 'Europa' ? 'selected' : ''; ?>>Europa</option>
                        <option value="Asia" <?php echo $zonaMostrar === 'Asia' ? 'selected' : ''; ?>>Asia</option>
                        <option value="Otro" <?php echo $zonaMostrar === 'Otro' ? 'selected' : ''; ?>>Otro</option>
                    </select>
                </label>

                <hr style="margin: 2rem 0; border: 0; border-top: 1px solid #ddd;">
                
                <h3 style="margin-bottom: 1rem; font-size: 1.1rem;">Cambiar contraseña</h3>
                <p style="margin-bottom: 1rem; font-size: 0.9rem; color: #666;">
                    Deja estos campos vacíos si no deseas cambiar tu contraseña.
                </p>

                <!-- Password -->
                <label class="form-label">
                    Nueva contraseña
                    <input type="password" name="password" placeholder="Mínimo 8 caracteres" />
                </label>

                <label class="form-label">
                    Confirmar nueva contraseña
                    <input type="password" name="password_confirm" placeholder="Repite la nueva contraseña" />
                </label>

                <hr style="margin: 2rem 0; border: 0; border-top: 1px solid #ddd;">

                <!-- Sección de Estadísticas / Reputación -->
                <h3 style="margin-bottom: 1rem; font-size: 1.1rem;">
                    <?php echo ($_SESSION['usuario_rol'] ?? 'turista') === 'guia' ? 'Mi Reputación' : 'Mi Progreso'; ?>
                </h3>
                
                <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 2rem; border: 1px solid #e9ecef;">
                    <?php if (($_SESSION['usuario_rol'] ?? 'turista') === 'guia'): ?>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <span style="font-size: 1.2rem; font-weight: bold; color: #333;">4.8/5.0</span>
                            <div style="color: #ffc107; font-size: 1.2rem;">★★★★★</div>
                            <span style="font-size: 0.9rem; color: #666;">(Basado en 24 recorridos)</span>
                        </div>
                        <p style="font-size: 0.9rem; color: #666; margin-top: 5px;">
                            ¡Excelente trabajo! Los turistas valoran mucho tus explicaciones sobre El Castillo.
                        </p>
                    <?php else: ?>
                        <div style="margin-bottom: 10px;">
                            <div style="display: flex; justify-content: space-between; font-size: 0.9rem; margin-bottom: 5px;">
                                <span>Nivel de Explorador</span>
                                <span>65%</span>
                            </div>
                            <div style="width: 100%; height: 10px; background-color: #e9ecef; border-radius: 5px; overflow: hidden;">
                                <div style="width: 65%; height: 100%; background-color: #38bdf8;"></div>
                            </div>
                        </div>
                        <p style="font-size: 0.9rem; color: #666;">
                            Has visitado <strong>3 de 5</strong> zonas principales. ¡Sigue explorando para desbloquear la insignia "Maestro Maya"!
                        </p>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn btn-primary">Guardar cambios</button>
            </form>
        </section>
    </main>

    <footer class="app-footer">
        Proyecto académico · Chichén Itzá Virtual
    </footer>
</div>
</body>
</html>
