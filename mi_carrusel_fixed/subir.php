<?php
error_reporting(E_ALL);
ini_set("display_errors", 1);
include 'db.php';

$mensaje = "";
$tipo    = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['foto'])) {
    $nombre = trim($_POST['nombre']);
    $foto   = $_FILES['foto'];

    if ($foto['error'] !== UPLOAD_ERR_OK) {
        $mensaje = "Error al recibir el archivo (código: " . $foto['error'] . ").";
        $tipo = "danger";
    } else {
        $directorio_destino = __DIR__ . "/img_carrusel/";

        if (!is_dir($directorio_destino)) {
            mkdir($directorio_destino, 0777, true);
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

                    $errores = [];

                    // ── Guardar en PostgreSQL ──────────────────────────
                    if ($postgres) {
                        $res_pg = pg_query_params(
                            $postgres,
                            'INSERT INTO imagenes (nombre, ruta) VALUES ($1, $2)',
                            array($nombre, $ruta_bd)
                        );
                        if (!$res_pg) {
                            $errores[] = "PostgreSQL: " . pg_last_error($postgres);
                        }
                    }

                    // ── Guardar en MariaDB ─────────────────────────────
                    if ($mariadb) {
                        $stmt = $mariadb->prepare(
                            "INSERT INTO imagenes (nombre, ruta) VALUES (?, ?)"
                        );
                        if ($stmt) {
                            $stmt->bind_param("ss", $nombre, $ruta_bd);
                            if (!$stmt->execute()) {
                                $errores[] = "MariaDB: " . $stmt->error;
                            }
                            $stmt->close();
                        } else {
                            $errores[] = "MariaDB prepare: " . $mariadb->error;
                        }
                    }

                    if (empty($errores)) {
                        $mensaje = "¡Imagen subida y guardada en PostgreSQL y MariaDB con éxito!";
                        $tipo = "success";
                    } else {
                        // Si falló BD borramos el archivo para no dejar huérfanos
                        @unlink($ruta_fisica);
                        $mensaje = "Error al guardar: " . implode(" | ", $errores);
                        $tipo = "danger";
                    }
                }
            }
        }
    }
}

// Consultar lista — PostgreSQL tiene prioridad, MariaDB como respaldo
$imagenes = [];
if ($postgres) {
    $res_pg = pg_query($postgres, "SELECT * FROM imagenes ORDER BY id DESC");
    if ($res_pg) {
        while ($row = pg_fetch_assoc($res_pg)) $imagenes[] = $row;
    }
}
if (empty($imagenes) && $mariadb) {
    $res_my = $mariadb->query("SELECT * FROM imagenes ORDER BY id DESC");
    if ($res_my) {
        while ($row = $res_my->fetch_assoc()) $imagenes[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel Control</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #fce4ec; }
        .btn-custom { background-color: #f06292; color: white; border: none; }
        .btn-custom:hover { background-color: #ec407a; color: white; }
        .card { border-radius: 15px; border: none; }
    </style>
</head>
<body class="p-5">
    <div class="container card shadow p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 style="color: #d81b60;">Panel de Control</h2>
            <a href="login.php" class="btn btn-danger btn-sm">Salir</a>
        </div>

        <?php if ($mensaje): ?>
            <div class="alert alert-<?= $tipo ?> alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($mensaje) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="mb-5">
            <div class="mb-3">
                <input type="text" name="nombre" class="form-control" placeholder="Nombre de la imagen" required>
            </div>
            <div class="mb-3">
                <input type="file" name="foto" class="form-control" accept="image/*" required>
            </div>
            <button type="submit" class="btn btn-custom w-100">Subir Imagen</button>
        </form>

        <table class="table table-hover mt-3">
            <thead class="table-dark">
                <tr><th>ID</th><th>Nombre</th><th>Foto</th><th>Acción</th></tr>
            </thead>
            <tbody>
                <?php if (empty($imagenes)): ?>
                    <tr><td colspan="4" class="text-center text-muted">No hay imágenes registradas.</td></tr>
                <?php else: ?>
                    <?php foreach ($imagenes as $fila): ?>
                    <tr>
                        <td><?= $fila['id'] ?></td>
                        <td><?= htmlspecialchars($fila['nombre']) ?></td>
                        <td><img src="<?= htmlspecialchars($fila['ruta']) ?>" width="60" class="rounded"></td>
                        <td><a href="eliminar.php?id=<?= $fila['id'] ?>" class="btn btn-sm btn-outline-danger">Borrar</a></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
