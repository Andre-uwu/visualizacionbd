<?php
session_start();
// Habilitar reporte de errores para ver qué falla
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Verificamos si el usuario está logueado
if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit;
}

// Cargar conexión (Solo bd.php como indicaste)
if (file_exists('bd.php')) {
    require_once 'bd.php';
} else {
    die("<div class='alert alert-danger'>❌ Error Crítico: No encuentro el archivo <b>bd.php</b> en la carpeta.</div>");
}

// Verificar que la conexión ($conn) exista
if (!isset($conn)) {
    die("<div class='alert alert-danger'>❌ Error: El archivo bd.php se cargó, pero no encuentro la variable <b>\$conn</b>.</div>");
}

$mensaje = "";

// LÓGICA AL PRESIONAR EL BOTÓN ROJO
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['confirmar'])) {
    
    // PASO 1: INSERTAR EN EL HISTORIAL (TRANSACCIONES)
    // OJO: Las comillas invertidas ` ` en `cuota mensual` son OBLIGATORIAS por el espacio.
    $sql_historial = "INSERT INTO transacciones (unidad, fecha, tipo_movimiento, monto, concepto)
                      SELECT 
                        unidad, 
                        NOW(), 
                        'CARGO_MES', 
                        `cuota_mensual`, 
                        'Mantenimiento Mensual'
                      FROM propiedades
                      WHERE `cuota_mensual` > 0"; 
    
    // Usamos try-catch para atrapar el error exacto
    try {
        if ($conn->query($sql_historial) === TRUE) {
            
            // PASO 2: ACTUALIZAR EL SALDO DE CADA CASA
            $sql_update = "UPDATE propiedades 
                           SET saldo_actual = saldo_actual + `cuota_mensual`
                           WHERE `cuota_mensual` > 0";
            
            if ($conn->query($sql_update) === TRUE) {
                $filas_afectadas = $conn->affected_rows;
                $mensaje = "<div class='alert alert-success shadow'>
                                ✅ <strong>¡Éxito Total!</strong><br>
                                Se generaron cargos a <b>$filas_afectadas</b> propiedades.<br>
                                Los saldos han sido actualizados.
                            </div>";
            } else {
                // Error en el UPDATE
                $mensaje = "<div class='alert alert-warning'>
                                ⚠️ Historial creado, pero falló la actualización de saldos.<br>
                                <strong>Error MySQL:</strong> " . $conn->error . "
                            </div>";
            }
            
        } else {
            // Error en el INSERT
            $mensaje = "<div class='alert alert-danger'>
                            ❌ <strong>Error al crear el historial:</strong><br>
                            " . $conn->error . "
                        </div>";
        }
    } catch (Exception $e) {
        $mensaje = "<div class='alert alert-danger'>❌ Excepción: " . $e->getMessage() . "</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Generar Cargos del Mes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

    <nav class="navbar navbar-dark bg-dark mb-4 p-3">
        <div class="container">
            <span class="navbar-brand">🏢 Zona Administrativa</span>
            <a href="index.php" class="btn btn-outline-light btn-sm">Volver al Inicio</a>
        </div>
    </nav>

    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow border-danger">
                    <div class="card-header bg-danger text-white text-center">
                        <h4 class="mb-0">⚠️ GENERACIÓN DE COBRANZA</h4>
                    </div>
                    <div class="card-body text-center p-5">
                        <h2 class="mb-3">Cierre de Mes</h2>
                        <p class="lead">
                            Este proceso leerá la <strong>`cuota_mensual`</strong> de cada propiedad 
                            y la sumará a su deuda actual.
                        </p>
                        
                        <div class="alert alert-secondary text-start small">
                            <strong>Diagnóstico Rápido:</strong><br>
                            - Archivo de conexión: <b>bd.php</b><br>
                            - Atributo a leer: <b>`cuota_mensual`</b> (con espacio)<br>
                            - Destino: Tabla <b>transacciones</b> y <b>propiedades</b>
                        </div>

                        <?php echo $mensaje; ?>

                        <form method="POST" class="mt-4">
                            <input type="hidden" name="confirmar" value="true">
                            <button type="submit" class="btn btn-danger btn-lg w-100 p-3 fw-bold shadow" 
                                    onclick="return confirm('¿Estás seguro? Se aplicarán los cargos ahora.');">
                                🚀 EJECUTAR CARGOS
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

</body>
</html>