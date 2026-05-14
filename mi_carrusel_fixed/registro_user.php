<?php
include 'db.php';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user = $_POST['username'];
    $pass = $_POST['password'];

    // ── Insertar en PostgreSQL ─────────────────────────────────
    if ($postgres) {
        pg_query_params($postgres,
            "INSERT INTO usuarios (username, password) VALUES ($1, $2) ON CONFLICT DO NOTHING",
            [$user, $pass]
        );
    }

    // ── Insertar en MariaDB ────────────────────────────────────
    if ($mariadb) {
        $stmt = $mariadb->prepare(
            "INSERT IGNORE INTO usuarios (username, password) VALUES (?, ?)"
        );
        $stmt->bind_param("ss", $user, $pass);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: admin.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <title>Registro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-5">
    <form method="POST" class="container" style="max-width:400px;">
        <h3>Nuevo Usuario</h3>
        <input type="text" name="username" class="form-control mb-2" placeholder="Usuario" required>
        <input type="password" name="password" class="form-control mb-2" placeholder="Contraseña" required>
        <button class="btn btn-success w-100">Registrar</button>
    </form>
</body>
</html>
