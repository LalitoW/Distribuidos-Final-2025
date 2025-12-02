<?php
session_start();
require 'config.php';

// 1. Verificar si es admin
if (!isset($_SESSION['usuario_id']) || ($_SESSION['usuario_rol'] ?? '') !== 'admin') {
    header('Location: index.php');
    exit;
}

$message = '';
$messageType = '';

// Helper para procesar imagen de zona
function processZoneImage($file, $zoneId) {
    if ($file['error'] !== UPLOAD_ERR_OK) return false;
    
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
    if (!in_array($file['type'], $allowedTypes)) return false;

    $uploadDir = 'img/zonas/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    list($width, $height) = getimagesize($file['tmp_name']);
    // Las zonas pueden ser más grandes, ej 800px
    $maxDim = 800; 
    $scale = min($maxDim / $width, $maxDim / $height);

    if ($scale >= 1) {
        $newWidth = $width;
        $newHeight = $height;
    } else {
        $newWidth = floor($width * $scale);
        $newHeight = floor($height * $scale);
    }

    $srcImage = null;
    switch ($file['type']) {
        case 'image/jpeg': $srcImage = imagecreatefromjpeg($file['tmp_name']); break;
        case 'image/png':  $srcImage = imagecreatefrompng($file['tmp_name']); break;
        case 'image/gif':  $srcImage = imagecreatefromgif($file['tmp_name']); break;
    }

    if ($srcImage) {
        $dstImage = imagecreatetruecolor($newWidth, $newHeight);
        // Mantener transparencia para PNG/GIF si fuera necesario, pero JPG es más simple para fotos
        $white = imagecolorallocate($dstImage, 255, 255, 255);
        imagefilledrectangle($dstImage, 0, 0, $newWidth, $newHeight, $white);
        imagecopyresampled($dstImage, $srcImage, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        
        $destPath = $uploadDir . $zoneId . '.jpg';
        imagejpeg($dstImage, $destPath, 90);
        
        imagedestroy($srcImage);
        imagedestroy($dstImage);
        return true;
    }
    return false;
}

// 2. Manejar acciones (Create, Update, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // --- ELIMINAR ---
    if ($action === 'delete') {
        $idToDelete = $_POST['id_zona'] ?? 0;
        
        try {
            $stmt = $pdo->prepare("DELETE FROM zonas WHERE id_zona = ?");
            $stmt->execute([$idToDelete]);
            
            // Borrar foto si existe
            $imgPath = 'img/zonas/' . $idToDelete . '.jpg';
            if (file_exists($imgPath)) unlink($imgPath);

            $message = 'Zona eliminada correctamente.';
            $messageType = 'success';
        } catch (PDOException $e) {
            $message = 'Error al eliminar: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
    
    // --- CREAR ---
    elseif ($action === 'create') {
        $nombre = trim($_POST['nombre'] ?? '');
        $desc   = trim($_POST['descripcion'] ?? '');
        $cap    = intval($_POST['capacidad'] ?? 50);

        if ($nombre === '') {
            $message = 'El nombre de la zona es obligatorio.';
            $messageType = 'error';
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO zonas (nombre, descripcion, capacidad) VALUES (?, ?, ?)");
                $stmt->execute([$nombre, $desc, $cap]);
                $newId = $pdo->lastInsertId();

                // Procesar imagen si se subió
                if (isset($_FILES['zona_img']) && $_FILES['zona_img']['error'] === UPLOAD_ERR_OK) {
                    processZoneImage($_FILES['zona_img'], $newId);
                }

                $message = 'Zona creada correctamente.';
                $messageType = 'success';
            } catch (PDOException $e) {
                $message = 'Error al crear: ' . $e->getMessage();
                $messageType = 'error';
            }
        }
    }

    // --- ACTUALIZAR ---
    elseif ($action === 'update') {
        $idToUpdate = $_POST['id_zona'] ?? 0;
        $nombre     = trim($_POST['nombre'] ?? '');
        $desc       = trim($_POST['descripcion'] ?? '');
        $cap        = intval($_POST['capacidad'] ?? 50);
        $deleteImg  = isset($_POST['delete_img']);

        try {
            $stmt = $pdo->prepare("UPDATE zonas SET nombre = ?, descripcion = ?, capacidad = ? WHERE id_zona = ?");
            $stmt->execute([$nombre, $desc, $cap, $idToUpdate]);

            // Manejo de imagen
            if ($deleteImg) {
                $imgPath = 'img/zonas/' . $idToUpdate . '.jpg';
                if (file_exists($imgPath)) unlink($imgPath);
            } elseif (isset($_FILES['zona_img']) && $_FILES['zona_img']['error'] === UPLOAD_ERR_OK) {
                processZoneImage($_FILES['zona_img'], $idToUpdate);
            }

            $message = 'Zona actualizada correctamente.';
            $messageType = 'success';
        } catch (PDOException $e) {
            $message = 'Error al actualizar: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// 3. Obtener lista de zonas
$zonas = [];
try {
    $stmt = $pdo->query("SELECT * FROM zonas ORDER BY id_zona ASC");
    $zonas = $stmt->fetchAll();
} catch (PDOException $e) {
    $message = 'Error al cargar zonas: ' . $e->getMessage();
    $messageType = 'error';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <title>Chichén Itzá | Gestión de Zonas</title>
    <link rel="stylesheet" href="css/styles.css" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <style>
        body { color: #222; }
        .admin-container { max-width: 1200px; margin: 0 auto; padding: 2rem; }
        .admin-table { width: 100%; border-collapse: collapse; margin-top: 1rem; background: white; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .admin-table th, .admin-table td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; color: #222; vertical-align: middle; }
        .admin-table th { background-color: #f8f9fa; font-weight: bold; color: #111; }
        .action-btn { padding: 5px 10px; border: none; border-radius: 4px; cursor: pointer; font-size: 0.9rem; margin-right: 5px; }
        .btn-edit { background-color: #ffc107; color: #000; }
        .btn-delete { background-color: #dc3545; color: #fff; }
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); }
        .modal-content { background-color: #fff; margin: 5% auto; padding: 20px; border-radius: 8px; width: 90%; max-width: 500px; position: relative; color: #222; }
        .close-modal { position: absolute; right: 15px; top: 10px; font-size: 24px; cursor: pointer; color: #444; }
        .zone-thumb { width: 60px; height: 40px; object-fit: cover; border-radius: 4px; border: 1px solid #ccc; }
    </style>
</head>
<body>
<div class="site-shell">
    <header class="app-header">
        <div class="app-header-inner">
            <div class="brand-text">
                <strong>Chichén Itzá</strong>
                <span>Panel de Administración</span>
            </div>
            <nav class="app-nav">
                <a href="profile_admin.php">Usuarios</a>
                <a href="zonas_admin.php" class="active">Zonas</a>
                <a href="index.php">Volver al Sitio</a>
                <a href="logout.php">Cerrar sesión</a>
            </nav>
        </div>
    </header>

    <main class="app-main">
        <div class="admin-container">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <h1>Gestión de Zonas Geográficas</h1>
                <button onclick="openCreateModal()" class="btn btn-primary">Nueva Zona</button>
            </div>

            <?php if ($message): ?>
                <div style="padding: 10px; margin: 20px 0; border-radius: 4px; 
                            background-color: <?php echo $messageType === 'success' ? '#d4edda' : '#f8d7da'; ?>; 
                            color: <?php echo $messageType === 'success' ? '#155724' : '#721c24'; ?>;">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <div style="overflow-x: auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Imagen</th>
                            <th>Nombre</th>
                            <th>Descripción</th>
                            <th>Capacidad</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($zonas as $z): 
                            $imgPath = 'img/zonas/' . $z['id_zona'] . '.jpg';
                            $imgUrl = file_exists($imgPath) ? $imgPath . '?t=' . time() : "https://via.placeholder.com/150?text=Zona";
                        ?>
                        <tr>
                            <td><?php echo $z['id_zona']; ?></td>
                            <td><img src="<?php echo $imgUrl; ?>" class="zone-thumb" alt="Zona"></td>
                            <td><?php echo htmlspecialchars($z['nombre']); ?></td>
                            <td><?php echo htmlspecialchars(substr($z['descripcion'], 0, 50)) . '...'; ?></td>
                            <td><?php echo $z['capacidad']; ?></td>
                            <td>
                                <button class="action-btn btn-edit" 
                                        onclick='openEditModal(<?php echo json_encode($z); ?>)'>
                                    Editar
                                </button>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('¿Estás seguro de eliminar esta zona?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id_zona" value="<?php echo $z['id_zona']; ?>">
                                    <button type="submit" class="action-btn btn-delete">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Modal Formulario -->
    <div id="zoneModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal()">&times;</span>
            <h2 id="modalTitle">Nueva Zona</h2>
            
            <form method="POST" action="zonas_admin.php" class="auth-form" enctype="multipart/form-data" style="max-width: 100%; box-shadow: none; padding: 0;">
                <input type="hidden" name="action" id="formAction" value="create">
                <input type="hidden" name="id_zona" id="zoneId">

                <label class="form-label">
                    Nombre
                    <input type="text" name="nombre" id="nombre" required>
                </label>

                <label class="form-label">
                    Descripción
                    <textarea name="descripcion" id="descripcion" rows="3" style="width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px;"></textarea>
                </label>

                <label class="form-label">
                    Capacidad Máxima
                    <input type="number" name="capacidad" id="capacidad" value="50">
                </label>

                <label class="form-label">
                    Imagen de la Zona
                    <input type="file" name="zona_img" accept="image/png, image/jpeg, image/gif" style="margin-top: 5px;">
                </label>

                <div id="deleteImgContainer" style="margin-bottom: 15px; display: none;">
                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                        <input type="checkbox" name="delete_img" id="deleteImg">
                        <span style="color: #d9534f;">Eliminar imagen actual</span>
                    </label>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1rem;">Guardar</button>
            </form>
        </div>
    </div>

    <script>
        const modal = document.getElementById('zoneModal');
        const formAction = document.getElementById('formAction');
        const zoneId = document.getElementById('zoneId');
        const nombre = document.getElementById('nombre');
        const descripcion = document.getElementById('descripcion');
        const capacidad = document.getElementById('capacidad');
        const modalTitle = document.getElementById('modalTitle');
        const deleteImgContainer = document.getElementById('deleteImgContainer');
        const deleteImg = document.getElementById('deleteImg');

        function openCreateModal() {
            modal.style.display = 'block';
            modalTitle.innerText = 'Nueva Zona';
            formAction.value = 'create';
            zoneId.value = '';
            nombre.value = '';
            descripcion.value = '';
            capacidad.value = '50';
            deleteImgContainer.style.display = 'none';
            deleteImg.checked = false;
        }

        function openEditModal(zone) {
            modal.style.display = 'block';
            modalTitle.innerText = 'Editar Zona (ID: ' + zone.id_zona + ')';
            formAction.value = 'update';
            zoneId.value = zone.id_zona;
            nombre.value = zone.nombre;
            descripcion.value = zone.descripcion;
            capacidad.value = zone.capacidad;
            
            deleteImgContainer.style.display = 'block';
            deleteImg.checked = false;
        }

        function closeModal() {
            modal.style.display = 'none';
        }

        window.onclick = function(event) {
            if (event.target == modal) {
                closeModal();
            }
        }
    </script>
</div>
</body>
</html>
