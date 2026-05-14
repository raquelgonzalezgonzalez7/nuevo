<?php
session_start();
include 'db.php';

if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

$mensaje = "";
$tipo    = "";

// ── Subir imagen ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['imagen'])) {
    $nombre = trim($_POST['nombre_personalizado']);
    $foto   = $_FILES['imagen'];

    if ($foto['error'] !== UPLOAD_ERR_OK) {
        $mensaje = "Error al recibir el archivo (código: " . $foto['error'] . ").";
        $tipo = "danger";
    } else {
        $directorio_destino = __DIR__ . "/img_carrusel/";

        if (!is_dir($directorio_destino)) {
            mkdir($directorio_destino, 0755, true);
        }

        if (!is_writable($directorio_destino)) {
            $mensaje = "Error: La carpeta img_carrusel/ no tiene permisos de escritura.";
            $tipo = "danger";
        } else {
            $ext_permitidas = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $ext = strtolower(pathinfo($foto['name'], PATHINFO_EXTENSION));

            if (!in_array($ext, $ext_permitidas)) {
                $mensaje = "Solo se permiten imágenes (jpg, jpeg, png, gif, webp).";
                $tipo = "danger";
            } else {
                $nombre_archivo = time() . "_" . preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($foto['name']));
                $ruta_fisica    = $directorio_destino . $nombre_archivo;
                $ruta_bd        = "img_carrusel/" . $nombre_archivo;

                if (!move_uploaded_file($foto['tmp_name'], $ruta_fisica)) {
                    $mensaje = "No se pudo mover el archivo. Verifica permisos de img_carrusel/.";
                    $tipo = "danger";
                } else {
                    $result = pg_query_params(
                        $conexion,
                        'INSERT INTO imagenes (nombre, ruta) VALUES ($1, $2)',
                        array($nombre, $ruta_bd)
                    );

                    if ($result) {
                        $mensaje = "¡Imagen subida con éxito!";
                        $tipo = "success";
                    } else {
                        @unlink($ruta_fisica);
                        $mensaje = "Error en base de datos: " . pg_last_error($conexion);
                        $tipo = "danger";
                    }
                }
            }
        }
    }
}

$resultado = pg_query($conexion, "SELECT * FROM imagenes ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <title>Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="container mt-5">

    <div class="d-flex justify-content-between mb-4">
        <h1>Panel Control</h1>
        <a href="logout.php" class="btn btn-danger">Salir</a>
    </div>

    <?php if ($mensaje): ?>
        <div class="alert alert-<?= $tipo ?> alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($mensaje) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card p-4 mb-4">
        <form action="admin.php" method="POST" enctype="multipart/form-data">
            <input type="text" name="nombre_personalizado" class="form-control mb-2" placeholder="Nombre" required>
            <input type="file" name="imagen" class="form-control mb-2" accept="image/*" required>
            <button class="btn btn-info w-100 text-white">Subir</button>
        </form>
    </div>

    <table class="table">
        <thead class="table-dark">
            <tr><th>ID</th><th>Nombre</th><th>Foto</th><th>Acción</th></tr>
        </thead>
        <tbody>
            <?php if (pg_num_rows($resultado) == 0): ?>
                <tr><td colspan="4" class="text-center text-muted">No hay imágenes registradas.</td></tr>
            <?php else: ?>
                <?php while ($row = pg_fetch_assoc($resultado)): ?>
                <tr>
                    <td><?= $row['id'] ?></td>
                    <td><?= htmlspecialchars($row['nombre']) ?></td>
                    <td><img src="<?= htmlspecialchars($row['ruta']) ?>" width="80" class="rounded"></td>
                    <td><a href="eliminar.php?id=<?= $row['id'] ?>" class="btn btn-danger btn-sm">Eliminar</a></td>
                </tr>
                <?php endwhile; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
