<?php
include 'db.php';

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);

    // ── Obtener ruta del archivo (desde PostgreSQL o MariaDB) ──
    $ruta = null;

    if ($postgres) {
        $res  = pg_query_params($postgres, "SELECT ruta FROM imagenes WHERE id=$1", [$id]);
        $fila = $res ? pg_fetch_assoc($res) : null;
        if ($fila) $ruta = $fila['ruta'];
    }

    if (!$ruta && $mariadb) {
        $stmt = $mariadb->prepare("SELECT ruta FROM imagenes WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->bind_result($ruta_db);
        if ($stmt->fetch()) $ruta = $ruta_db;
        $stmt->close();
    }

    // ── Borrar archivo físico ──────────────────────────────────
    if ($ruta) {
        $ruta_fisica = __DIR__ . "/" . $ruta;
        if (file_exists($ruta_fisica)) {
            unlink($ruta_fisica);
        }
    }

    // ── Borrar de PostgreSQL ───────────────────────────────────
    if ($postgres) {
        pg_query_params($postgres, "DELETE FROM imagenes WHERE id=$1", [$id]);
    }

    // ── Borrar de MariaDB ──────────────────────────────────────
    if ($mariadb) {
        $stmt = $mariadb->prepare("DELETE FROM imagenes WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
    }
}

header("Location: subir.php");
exit();
?>
