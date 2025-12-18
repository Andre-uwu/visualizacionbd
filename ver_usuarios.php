<?php
// ver_usuarios.php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// OJO: Pon aquí el nombre correcto de tu archivo de conexión
require_once 'bd.php'; // o 'bd.php' si no le cambiaste el nombre

echo "<h2>🕵️ Lista de Usuarios en la Base de Datos</h2>";

$sql = "SELECT id, nombre_completo, usuario, password FROM usuarios";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    echo "<table border='1' cellpadding='10'>";
    echo "<tr><th>ID</th><th>Usuario (Login)</th><th>Nombre</th><th>Password (Hash)</th></tr>";
    while($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td><strong>" . $row['usuario'] . "</strong></td>"; // Este es el que debes usar para entrar
        echo "<td>" . $row['nombre_completo'] . "</td>";
        echo "<td>" . substr($row['password'], 0, 10) . "...</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<h3>⚠️ La tabla está VACÍA. No hay usuarios creados.</h3>";
    echo "<p>Necesitas ejecutar el INSERT en DBeaver.</p>";
}
?>