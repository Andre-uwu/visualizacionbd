<?php
// db.php
// Habilitar reporte de errores para ver qué pasa
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    // Tus credenciales (Sacadas de tu foto del bot)
    $host = "127.0.0.1";      // Usamos IP en lugar de localhost para WSL
    $usuario = "root";
    $password = "maher_root";
    $base_datos = "condominios_db";
    $puerto = 3306;           // Puerto estándar de MySQL

    // ESTA ES LA LÍNEA MÁGICA QUE TE FALTA O ESTÁ FALLANDO:
    $conn = new mysqli($host, $usuario, $password, $base_datos, $puerto);

    // Si llega aquí, se conectó bien.
    // echo "Conexión exitosa"; // (Descomenta esto solo si quieres probar)

} catch (mysqli_sql_exception $e) {
    // Si falla, el script MUERE aquí y te dice por qué
    die("❌ ERROR FATAL DE CONEXIÓN: " . $e->getMessage());
}
?>