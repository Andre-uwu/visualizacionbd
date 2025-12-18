<?php
// reset_pass.php
require_once 'bd.php'; // Asegúrate que llame a tu archivo de conexión (bd.php o db.php)

// 1. Creamos la contraseña "123456" encriptada correctamente por TU servidor
$nueva_clave_encriptada = password_hash("123456", PASSWORD_DEFAULT);

// 2. Actualizamos al usuario 'admin'
$sql = "UPDATE usuarios SET password = '$nueva_clave_encriptada' WHERE usuario = 'admin'";

if ($conn->query($sql) === TRUE) {
    echo "<h1>✅ ¡Listo!</h1>";
    echo "<h3>La contraseña del usuario 'admin' ahora es: 123456</h3>";
    echo "<a href='login.php'>Ir al Login</a>";
} else {
    echo "Error actualizando: " . $conn->error;
}
?>