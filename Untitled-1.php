<?php
// db.php
$host = "localhost";
$usuario = "root";
$password = "maher_root";    
$base_datos = "condominios_db";

$conn = new mysqli($host, $usuario, $password, $base_datos);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}
?>