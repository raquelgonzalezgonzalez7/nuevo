<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user = $_POST['username'];
    $pass = $_POST['password'];
    $datos = null;

    // ── Verificar en PostgreSQL ────────────────────────────────
    if ($postgres) {
        $query     = 'SELECT * FROM usuarios WHERE username = $1 AND password = $2';
        $resultado = pg_query_params($postgres, $query, [$user, $pass]);
        if ($resultado && pg_num_rows($resultado) > 0) {
            $datos = pg_fetch_assoc($resultado);
        }
    }

    // ── Si no está en PG, verificar en MariaDB ─────────────────
    if (!$datos && $mariadb) {
        $stmt = $mariadb->prepare("SELECT * FROM usuarios WHERE username = ? AND password = ?");
        $stmt->bind_param("ss", $user, $pass);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $res->num_rows > 0) {
            $datos = $res->fetch_assoc();
        }
        $stmt->close();
    }

    if ($datos) {
        $_SESSION['usuario'] = $datos['username'];
        header("Location: admin.php");
        exit();
    } else {
        $error = "Usuario o contraseña incorrectos.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Login - Proyecto Carrusel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #fce4ec; display: flex; align-items: center; justify-content: center; height: 100vh; }
        .card { width: 350px; border: none; border-radius: 15px; }
        .btn-pink { background-color: #f06292; color: white; }
        .btn-pink:hover { background-color: #ec407a; color: white; }
    </style>
</head>
<body>
    <div class="card shadow">
        <div class="card-body p-4">
            <h3 class="text-center mb-4" style="color: #d81b60;">Iniciar Sesión</h3>
            <?php if (isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Usuario</label>
                    <input type="text" name="username" class="form-control" placeholder="admin" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Contraseña</label>
                    <input type="password" name="password" class="form-control" placeholder="1234" required>
                </div>
                <button type="submit" class="btn btn-pink w-100">Entrar</button>
            </form>
        </div>
    </div>
</body>
</html>
