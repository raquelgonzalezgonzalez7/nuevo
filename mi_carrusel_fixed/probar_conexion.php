<?php
// Datos que configuramos
$host = "127.0.0.1";
$port = "5432";
$user = "raquel";
$pass = ""; // Pon tu contraseña de Postgres si tiene una
$dbname = "proyecto_carrusel";

$conexion = @pg_connect("host=$host port=$port dbname=$dbname user=$user password=$pass");

if ($conexion) {
    echo "<h2 style='color: green;'>✅ ¡Conexión Exitosa a PostgreSQL!</h2>";
    echo "La extensión está activa y el usuario <b>$user</b> pudo entrar.";
} else {
    echo "<h2 style='color: red;'>❌ Error de conexión</h2>";
    echo "Revisa lo siguiente:<br>";
    echo "1. ¿Creaste la base de datos 'proyecto_carrusel' en pgAdmin?<br>";
    echo "2. ¿El usuario 'raquel' tiene permisos?<br>";
    echo "3. ¿Reiniciaste Apache después de editar el php.ini?<br>";
    echo "Detalle técnico: " . pg_last_error();
}
?>