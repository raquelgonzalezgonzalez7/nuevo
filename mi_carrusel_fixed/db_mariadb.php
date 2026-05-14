<?php
// ============================================================
//  CONEXIÓN A MARIADB / MYSQL
// ============================================================
$mysql_host   = "127.0.0.1";
$mysql_port   = 3306;
$mysql_dbname = "rgonzalez_mysql";
$mysql_user   = "rgonzalez";
$mysql_pass   = "1234";

$mariadb = new mysqli(
    $mysql_host,
    $mysql_user,
    $mysql_pass,
    $mysql_dbname,
    $mysql_port
);

if ($mariadb->connect_error) {
    // No mata la app; queda en null y se verifica antes de usarlo
    error_log("⚠️  MariaDB no disponible: " . $mariadb->connect_error);
    $mariadb = null;
} else {
    $mariadb->set_charset("utf8mb4");
}
?>

