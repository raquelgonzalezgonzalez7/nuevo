<?php
// ============================================================
//  DB_POSTGRES.PHP — Conexión opcional a PostgreSQL
// ============================================================
$pg_host   = "127.0.0.1";
$pg_port   = "5432";
$pg_dbname = "rgonzalez";
$pg_user   = "rgonzalez";
$pg_pass   = "1234";

$postgres = @pg_connect(
    "host=$pg_host port=$pg_port dbname=$pg_dbname user=$pg_user password=$pg_pass"
);

if (!$postgres) {
    // No interrumpe la app; queda en null y se puede verificar antes de usarlo
    $postgres = null;
    error_log("⚠️  PostgreSQL no disponible — continuando sin conexión PG.");
} else {
    pg_query($postgres, "SET search_path TO public");

    // Alias de compatibilidad con código anterior que use $conexion o $conexion_pg
    $conexion    = $postgres;
    $conexion_pg = $postgres;
}

