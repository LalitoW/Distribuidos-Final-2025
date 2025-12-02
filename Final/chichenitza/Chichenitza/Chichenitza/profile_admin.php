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

// Helper para procesar imagen
function processProfileImage($file, $userId) {
    if ($file['error'] !== UPLOAD_ERR_OK) return false;
    
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
    if (!in_array($file['type'], $allowedTypes)) return false;

    $uploadDir = 'img/pfp/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    list($width, $height) = getimagesize($file['tmp_name']);
    $maxDim = 250;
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
        $white = imagecolorallocate($dstImage, 255, 255, 255);
        imagefilledrectangle($dstImage, 0, 0, $newWidth, $newHeight, $white);
        imagecopyresampled($dstImage, $srcImage, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        
        $destPath = $uploadDir . $userId . '.jpg';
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
        $idToDelete = $_POST['id_usuario'] ?? 0;
        
        if ($idToDelete == 0) {
            $message = 'No se puede eliminar al Administrador Principal.';
            $messageType = 'error';
        } else {
            try {
                $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id_usuario = ?");
                $stmt->execute([$idToDelete]);
                
                // Borrar foto si existe
                $pfpPath = 'img/pfp/' . $idToDelete . '.jpg';
                if (file_exists($pfpPath)) unlink($pfpPath);

                $message = 'Usuario eliminado correctamente.';
                $messageType = 'success';
            } catch (PDOException $e) {
                $message = 'Error al eliminar: ' . $e->getMessage();
                $messageType = 'error';
            }
        }
    }
    
    // --- CREAR ---
    elseif ($action === 'create') {
        $nombre = trim($_POST['nombre'] ?? '');
        $email  = trim($_POST['email'] ?? '');
        $pass   = $_POST['password'] ?? '';
        $rol    = $_POST['rol'] ?? 'turista';

        if ($nombre === '' || $email === '' || $pass === '') {
            $message = 'Todos los campos son obligatorios para crear un usuario.';
            $messageType = 'error';
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            try {
                $stmt = $pdo->prepare("INSERT INTO usuarios (nombre, email, password_hash, rol) VALUES (?, ?, ?, ?)");
                $stmt->execute([$nombre, $email, $hash, $rol]);
                $newId = $pdo->lastInsertId();

                // Procesar imagen si se subió
                if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
                    processProfileImage($_FILES['profile_pic'], $newId);
                }

                $message = 'Usuario creado correctamente.';
                $messageType = 'success';
            } catch (PDOException $e) {
                if (str_contains($e->getMessage(), 'Duplicate')) {
                    $message = 'El correo ya está registrado.';
                } else {
                    $message = 'Error al crear: ' . $e->getMessage();
                }
                $messageType = 'error';
            }
        }
    }

    // --- ACTUALIZAR ---
    elseif ($action === 'update') {
        $idToUpdate = $_POST['id_usuario'] ?? 0;
        $nombre     = trim($_POST['nombre'] ?? '');
        $email      = trim($_POST['email'] ?? '');
        $pass       = $_POST['password'] ?? ''; 
        $rol        = $_POST['rol'] ?? 'turista';
        $deletePfp  = isset($_POST['delete_pfp']);

        if ($idToUpdate == 0 && $rol !== 'admin') {
             $message = 'No se puede quitar el rol de admin al Administrador Principal.';
             $messageType = 'error';
        } else {
            try {
                if ($pass !== '') {
                    $hash = password_hash($pass, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE usuarios SET nombre = ?, email = ?, password_hash = ?, rol = ? WHERE id_usuario = ?");
                    $stmt->execute([$nombre, $email, $hash, $rol, $idToUpdate]);
                } else {
                    $stmt = $pdo->prepare("UPDATE usuarios SET nombre = ?, email = ?, rol = ? WHERE id_usuario = ?");
                    $stmt->execute([$nombre, $email, $rol, $idToUpdate]);
                }

                // Manejo de imagen
                if ($deletePfp) {
                    $pfpPath = 'img/pfp/' . $idToUpdate . '.jpg';
                    if (file_exists($pfpPath)) unlink($pfpPath);
                } elseif (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
                    processProfileImage($_FILES['profile_pic'], $idToUpdate);
                }

                $message = 'Usuario actualizado correctamente.';
                $messageType = 'success';
            } catch (PDOException $e) {
                $message = 'Error al actualizar: ' . $e->getMessage();
                $messageType = 'error';
            }
        }
    }
}

// 3. Obtener lista de usuarios
$usuarios = [];
try {
    $stmt = $pdo->query("SELECT * FROM usuarios ORDER BY id_usuario ASC");
    $usuarios = $stmt->fetchAll();
} catch (PDOException $e) {
    $message = 'Error al cargar usuarios: ' . $e->getMessage();
    $messageType = 'error';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <title>Chichén Itzá | Administración</title>
    <link rel="stylesheet" href="css/styles.css" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <style>
        body {
            color: #222; /* Texto general más oscuro */
        }
        .admin-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }
        .admin-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
            background: white;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .admin-table th, .admin-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
            color: #222; /* Texto de tabla más oscuro */
            vertical-align: middle;
        }
        .admin-table th {
            background-color: #f8f9fa;
            font-weight: bold;
            color: #111;
        }
        .action-btn {
            padding: 5px 10px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.9rem;
            margin-right: 5px;
        }
        .btn-edit { background-color: #ffc107; color: #000; }
        .btn-delete { background-color: #dc3545; color: #fff; }
        .btn-save { background-color: #28a745; color: #fff; }
        
        .modal {
            display: none; 
            position: fixed; 
            z-index: 1000; 
            left: 0; top: 0; 
            width: 100%; height: 100%; 
            background-color: rgba(0,0,0,0.5);
        }
        .modal-content {
            background-color: #fff;
            margin: 5% auto;
            padding: 20px;
            border-radius: 8px;
            width: 90%;
            max-width: 500px;
            position: relative;
            color: #222;
        }
        .close-modal {
            position: absolute;
            right: 15px;
            top: 10px;
            font-size: 24px;
            cursor: pointer;
            color: #444;
        }
        .pfp-thumb {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid #ccc;
        }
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
                <a href="profile_admin.php" class="active">Usuarios</a>
                <a href="zonas_admin.php">Zonas</a>
                <a href="index.php">Volver al Sitio</a>
                <a href="logout.php">Cerrar sesión</a>
            </nav>
        </div>
    </header>

    <main class="app-main">
        <div class="admin-container">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <h1>Gestión de Usuarios</h1>
                <button onclick="openCreateModal()" class="btn btn-primary">Nuevo Usuario</button>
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
                            <th>Foto</th>
                            <th>Nombre</th>
                            <th>Email</th>
                            <th>Rol</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usuarios as $u): 
                            $pfpPath = 'img/pfp/' . $u['id_usuario'] . '.jpg';
                            $pfpUrl = file_exists($pfpPath) ? $pfpPath . '?t=' . time() : "https://ui-avatars.com/api/?name=" . urlencode($u['nombre']) . "&background=random";
                        ?>
                        <tr>
                            <td><?php echo $u['id_usuario']; ?></td>
                            <td><img src="<?php echo $pfpUrl; ?>" class="pfp-thumb" alt="PFP"></td>
                            <td><?php echo htmlspecialchars($u['nombre']); ?></td>
                            <td><?php echo htmlspecialchars($u['email']); ?></td>
                            <td>
                                <span style="padding: 2px 6px; border-radius: 4px; font-size: 0.85rem;
                                    background-color: <?php echo $u['rol'] === 'admin' ? '#e2e3e5' : ($u['rol'] === 'guia' ? '#cce5ff' : '#d4edda'); ?>">
                                    <?php echo ucfirst($u['rol']); ?>
                                </span>
                            </td>
                            <td>
                                <button class="action-btn btn-edit" 
                                        onclick='openEditModal(<?php echo json_encode($u); ?>)'>
                                    Editar
                                </button>
                                <?php if ($u['id_usuario'] != 0): ?>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('¿Estás seguro de eliminar a este usuario?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id_usuario" value="<?php echo $u['id_usuario']; ?>">
                                        <button type="submit" class="action-btn btn-delete">Eliminar</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Modal Formulario -->
    <div id="userModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal()">&times;</span>
            <h2 id="modalTitle">Nuevo Usuario</h2>
            
            <form method="POST" action="profile_admin.php" class="auth-form" enctype="multipart/form-data" style="max-width: 100%; box-shadow: none; padding: 0;">
                <input type="hidden" name="action" id="formAction" value="create">
                <input type="hidden" name="id_usuario" id="userId">

                <label class="form-label">
                    Nombre
                    <input type="text" name="nombre" id="nombre" required>
                </label>

                <label class="form-label">
                    Email
                    <input type="email" name="email" id="email" required>
                </label>

                <label class="form-label">
                    Rol
                    <select name="rol" id="rol" style="width: 100%; padding: 8px; margin-top: 5px; border: 1px solid #ccc; border-radius: 4px;">
                        <option value="turista">Turista</option>
                        <option value="guia">Guía</option>
                        <option value="admin">Admin</option>
                    </select>
                </label>

                <label class="form-label">
                    Contraseña <span id="passHint" style="font-size: 0.8rem; color: #666;"></span>
                    <input type="password" name="password" id="password" placeholder="••••••••">
                </label>

                <label class="form-label">
                    Foto de Perfil
                    <input type="file" name="profile_pic" accept="image/png, image/jpeg, image/gif" style="margin-top: 5px;">
                </label>

                <div id="deletePfpContainer" style="margin-bottom: 15px; display: none;">
                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                        <input type="checkbox" name="delete_pfp" id="deletePfp">
                        <span style="color: #d9534f;">Eliminar foto de perfil actual</span>
                    </label>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1rem;">Guardar</button>
            </form>
        </div>
    </div>

    <script>
        const modal = document.getElementById('userModal');
        const formAction = document.getElementById('formAction');
        const userId = document.getElementById('userId');
        const nombre = document.getElementById('nombre');
        const email = document.getElementById('email');
        const rol = document.getElementById('rol');
        const password = document.getElementById('password');
        const modalTitle = document.getElementById('modalTitle');
        const passHint = document.getElementById('passHint');
        const deletePfpContainer = document.getElementById('deletePfpContainer');
        const deletePfp = document.getElementById('deletePfp');

        function openCreateModal() {
            modal.style.display = 'block';
            modalTitle.innerText = 'Nuevo Usuario';
            formAction.value = 'create';
            userId.value = '';
            nombre.value = '';
            email.value = '';
            rol.value = 'turista';
            password.value = '';
            password.required = true;
            passHint.innerText = '(Obligatorio)';
            deletePfpContainer.style.display = 'none';
            deletePfp.checked = false;
        }

        function openEditModal(user) {
            modal.style.display = 'block';
            modalTitle.innerText = 'Editar Usuario (ID: ' + user.id_usuario + ')';
            formAction.value = 'update';
            userId.value = user.id_usuario;
            nombre.value = user.nombre;
            email.value = user.email;
            rol.value = user.rol;
            password.value = '';
            password.required = false;
            passHint.innerText = '(Dejar vacío para no cambiar)';
            
            // Mostrar opción de borrar foto solo si estamos editando
            // Idealmente sabríamos si tiene foto, pero por simplicidad lo mostramos siempre en edit
            deletePfpContainer.style.display = 'block';
            deletePfp.checked = false;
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
