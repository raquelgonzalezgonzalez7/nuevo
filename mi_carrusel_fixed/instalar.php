<?php
include 'db.php';

$errores = [];

// ── Crear tablas en PostgreSQL ─────────────────────────────────
if ($postgres) {
    $sql_pg = "
    CREATE TABLE IF NOT EXISTS imagenes (
        id     SERIAL PRIMARY KEY,
        nombre VARCHAR(100),
        ruta   VARCHAR(255),
        subido_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );
    CREATE TABLE IF NOT EXISTS usuarios (
        id        SERIAL PRIMARY KEY,
        username  VARCHAR(50) UNIQUE,
        password  VARCHAR(255),
        creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );
    CREATE TABLE IF NOT EXISTS log_acciones (
        id      SERIAL PRIMARY KEY,
        usuario VARCHAR(50)  NOT NULL,
        accion  VARCHAR(255) NOT NULL,
        fecha   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );
    INSERT INTO usuarios (username, password)
    VALUES ('admin', '1234') ON CONFLICT DO NOTHING;
    ";
    if (!pg_query($postgres, $sql_pg)) {
        $errores[] = "PostgreSQL: " . pg_last_error($postgres);
    }
} else {
    $errores[] = "PostgreSQL no disponible.";
}

// ── Crear tablas en MariaDB ────────────────────────────────────
if ($mariadb) {
    $sqls = [
        "CREATE TABLE IF NOT EXISTS imagenes (
            id        INT AUTO_INCREMENT PRIMARY KEY,
            nombre    VARCHAR(100) NOT NULL,
            ruta      VARCHAR(255) NOT NULL,
            subido_en DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS usuarios (
            id        INT AUTO_INCREMENT PRIMARY KEY,
            username  VARCHAR(50) UNIQUE NOT NULL,
            password  VARCHAR(255) NOT NULL,
            creado_en DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS log_acciones (
            id      INT AUTO_INCREMENT PRIMARY KEY,
            usuario VARCHAR(50)  NOT NULL,
            accion  VARCHAR(255) NOT NULL,
            fecha   DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "INSERT IGNORE INTO usuarios (username, password) VALUES ('admin', '1234')",
    ];

    foreach ($sqls as $sql) {
        if (!$mariadb->query($sql)) {
            $errores[] = "MariaDB: " . $mariadb->error;
        }
    }
} else {
    $errores[] = "MariaDB no disponible.";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Instalación</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-5">
    <div class="container" style="max-width:600px;">
        <h3>Instalación del sistema</h3>
        <?php if (empty($errores)): ?>
            <div class="alert alert-success">
                ✅ Tablas creadas correctamente en <strong>PostgreSQL</strong> y <strong>MariaDB</strong>.<br>
                <a href="login.php" class="btn btn-success mt-3">Ir al Login</a>
            </div>
        <?php else: ?>
            <div class="alert alert-warning">
                ⚠️ Instalación completada con advertencias:
                <ul>
                    <?php foreach ($errores as $e): ?>
                        <li><?= htmlspecialchars($e) ?></li>
                    <?php endforeach; ?>
                </ul>
                <a href="login.php" class="btn btn-primary mt-3">Ir al Login de todos modos</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
