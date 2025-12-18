<?php
session_start();
// Si no hay sesión, mandamos al login
if (!isset($_SESSION['id_usuario'])) { header("Location: login.php"); exit; }

// Configuración de errores para depuración (Puedes quitar esto en producción si prefieres)
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Carga de Base de Datos
if (file_exists('bd.php')) { require_once 'bd.php'; } else { require_once 'bd.php'; }

$mensaje = "";

// --- LÓGICA DEL SERVIDOR (PHP) ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 1. REGISTRAR PAGO
    if (isset($_POST['accion']) && $_POST['accion'] == 'pagar') {
        $unidad_form = trim($_POST['unidad']); 
        $monto_form = floatval($_POST['monto']);
        $concepto_form = $_POST['concepto'];

        // Verificamos saldo actual
        $stmt_check = $conn->prepare("SELECT unidad, saldo_actual FROM propiedades WHERE unidad = ?");
        $stmt_check->bind_param("s", $unidad_form);
        $stmt_check->execute();
        $res_check = $stmt_check->get_result();

        if ($res_check->num_rows > 0) {
            $fila_prop = $res_check->fetch_assoc();
            $nuevo_saldo = $fila_prop['saldo_actual'] - $monto_form; // Restamos deuda

            // Insertamos en historial
            $stmt_insert = $conn->prepare("INSERT INTO transacciones (unidad, fecha, tipo_movimiento, monto, concepto) VALUES (?, NOW(), 'PAGO', ?, ?)");
            $stmt_insert->bind_param("sds", $unidad_form, $monto_form, $concepto_form);
            
            if ($stmt_insert->execute()) {
                // Actualizamos saldo en propiedad
                $stmt_update = $conn->prepare("UPDATE propiedades SET saldo_actual = ? WHERE unidad = ?");
                $stmt_update->bind_param("ds", $nuevo_saldo, $unidad_form);
                $stmt_update->execute();
                $mensaje = "<div class='alert alert-success alert-dismissible fade show'>✅ Pago de <b>$$monto_form</b> registrado para <b>$unidad_form</b>.<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
            } else {
                $mensaje = "<div class='alert alert-danger'>❌ Error al guardar: " . $stmt_insert->error . "</div>";
            }
        } else {
            $mensaje = "<div class='alert alert-warning'>⚠️ La unidad no existe.</div>";
        }
    }

    // 2. UNIR A CONVENIO
    if (isset($_POST['accion']) && $_POST['accion'] == 'convenio') {
        $unidad_conv = trim($_POST['unidad_convenio']);

        $stmt_c = $conn->prepare("SELECT saldo_actual, adeudo_congelado FROM propiedades WHERE unidad = ?");
        $stmt_c->bind_param("s", $unidad_conv);
        $stmt_c->execute();
        $res_c = $stmt_c->get_result();

        if ($res_c->num_rows > 0) {
            $fila = $res_c->fetch_assoc();
            $saldo_corriente = $fila['saldo_actual'];
            
            if ($saldo_corriente > 0) {
                // Movemos deuda corriente a congelada
                $sql_conv = "UPDATE propiedades 
                             SET adeudo_congelado = adeudo_congelado + saldo_actual,
                                 saldo_actual = 0,
                                 en_convenio = 1
                             WHERE unidad = ?";
                $stmt_up_conv = $conn->prepare($sql_conv);
                $stmt_up_conv->bind_param("s", $unidad_conv);
                
                if ($stmt_up_conv->execute()) {
                    // Log en transacciones
                    $sql_log = "INSERT INTO transacciones (unidad, fecha, tipo_movimiento, monto, concepto) VALUES (?, NOW(), 'CONVENIO_INICIO', 0, 'Entrada a Convenio - Deuda Congelada')";
                    $stmt_log = $conn->prepare($sql_log);
                    $stmt_log->bind_param("s", $unidad_conv);
                    $stmt_log->execute();

                    $mensaje = "<div class='alert alert-primary alert-dismissible fade show'>❄️ <b>$unidad_conv</b> entró a convenio. Se congelaron <b>$ " . number_format($saldo_corriente, 2) . "</b><button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
                }
            } else {
                // Si no debe nada, solo activamos la bandera
                $conn->query("UPDATE propiedades SET en_convenio = 1 WHERE unidad = '$unidad_conv'");
                $mensaje = "<div class='alert alert-info'>La unidad <b>$unidad_conv</b> se marcó con convenio (Sin deuda previa).</div>";
            }
        } else {
            $mensaje = "<div class='alert alert-warning'>⚠️ Unidad no encontrada.</div>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel de Administración</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /* Estilos personalizados */
        .bg-gradient-dark { background: linear-gradient(45deg, #212529, #343a40); }
        .bg-gradient-primary { background: linear-gradient(45deg, #0d6efd, #0a58ca); }
        .bg-gradient-info { background: linear-gradient(45deg, #0dcaf0, #0aa2c0); }
        
        /* Scroll personalizado para la tabla */
        .tabla-contenedor {
            height: 600px; /* Altura máxima antes de hacer scroll */
            overflow-y: auto;
            border: 1px solid #dee2e6;
            border-radius: 5px;
        }
        /* Encabezado fijo al bajar */
        .tabla-contenedor thead th {
            position: sticky;
            top: 0;
            background-color: #f8f9fa; 
            z-index: 1;
            box-shadow: 0 2px 2px -1px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body class="bg-light">

    <nav class="navbar navbar-dark bg-gradient-dark mb-4 p-3 shadow-sm">
        <div class="container-fluid">
            <span class="navbar-brand mb-0 h1">🏢 Sistema de Gestión</span>
            <div class="d-flex align-items-center text-white">
                <span class="me-3 d-none d-md-block">Admin: <?php echo $_SESSION['nombre'] ?? 'Usuario'; ?></span>
                <a href="cargos.php" class="btn btn-outline-danger btn-sm me-2">⚠️ Generar Cargos</a>
                <a href="logout.php" class="btn btn-sm btn-warning">Salir</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            
            <div class="col-md-4 mb-4">
                
                <?php echo $mensaje; ?>

                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-gradient-primary text-white">
                        <h5 class="mb-0">💰 Registrar Pago</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="accion" value="pagar">
                            <div class="mb-3">
                                <label class="fw-bold">Unidad (Casa/Depto)</label>
                                <input type="text" name="unidad" class="form-control" placeholder="Ej: MSA01010001" required>
                            </div>
                            <div class="mb-3">
                                <label class="fw-bold">Monto ($)</label>
                                <input type="number" step="0.01" name="monto" class="form-control" placeholder="0.00" required>
                            </div>
                            <div class="mb-3">
                                <label>Concepto</label>
                                <input type="text" name="concepto" class="form-control" placeholder="Mantenimiento...">
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-success fw-bold">✅ Cobrar</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card shadow-sm border-info">
                    <div class="card-header bg-gradient-info text-white">
                        <h5 class="mb-0">📝 Unir a Convenio</h5>
                    </div>
                    <div class="card-body bg-light">
                        <p class="small text-muted mb-2">Mueve la deuda actual a "Congelado".</p>
                        <form method="POST">
                            <input type="hidden" name="accion" value="convenio">
                            <div class="input-group">
                                <input type="text" name="unidad_convenio" class="form-control" placeholder="Unidad (MSA...)" required>
                                <button class="btn btn-primary" type="submit" onclick="return confirm('¿Confirmar entrada a CONVENIO?');">
                                    ❄️ Unir
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

            </div>

            <div class="col-md-8">
                
                <div class="card shadow-sm">
                    <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center">
                        <h6 class="mb-0">📊 Padrón de Propiedades</h6>
                        <?php 
                            // Contador simple de registros
                            $count = $conn->query("SELECT COUNT(*) as c FROM propiedades")->fetch_assoc()['c'];
                        ?>
                        <span class="badge bg-light text-dark">Total: <?php echo $count; ?></span>
                    </div>
                    
                    <div class="card-body bg-light">
                        
                        <div class="input-group mb-3">
                            <span class="input-group-text bg-white">🔍</span>
                            <input type="text" id="buscador" class="form-control" placeholder="Escribe para buscar unidad..." onkeyup="filtrarTabla()">
                        </div>

                        <div class="tabla-contenedor bg-white">
                            <table class="table table-hover mb-0 align-middle" id="tablaPropiedades">
                                <thead class="table-light">
                                    <tr>
                                        <th>Unidad</th>
                                        <th>Estado de Cuenta</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    // CONSULTA SIN LÍMITE
                                    $sql = "SELECT unidad, propietario, saldo_actual, adeudo_congelado, en_convenio 
                                            FROM propiedades 
                                            ORDER BY unidad ASC";
                                    $res = $conn->query($sql);

                                    if ($res && $res->num_rows > 0) {
                                        while($row = $res->fetch_assoc()) {
                                            $unidad = $row['unidad'];
                                            $actual = $row['saldo_actual'];
                                            $congelado = $row['adeudo_congelado'];
                                            $convenio = $row['en_convenio'];

                                            echo "<tr>";
                                            // Columna Unidad
                                            echo "<td>
                                                    <div class='fw-bold text-primary'>$unidad</div>";
                                                    if ($convenio == 1) {
                                                        echo "<span class='badge bg-info text-dark scale-90'>En Convenio</span>";
                                                    }
                                            echo "</td>";

                                            // Columna Saldos
                                            echo "<td>
                                                    <div class='d-flex justify-content-between border-bottom pb-1 mb-1'>
                                                        <span class='text-muted small'>Corriente:</span>
                                                        <strong class='" . ($actual > 0 ? "text-danger" : "text-success") . "'>
                                                            $ " . number_format($actual, 2) . "
                                                        </strong>
                                                    </div>";
                                                    
                                                    if ($congelado > 0) {
                                                        echo "<div class='d-flex justify-content-between bg-warning bg-opacity-10 p-1 rounded'>
                                                                <small class='text-dark'>❄️ Congelado:</small>
                                                                <small class='fw-bold text-dark'>$ " . number_format($congelado, 2) . "</small>
                                                              </div>";
                                                    }
                                            echo "</td>";
                                            echo "</tr>";
                                        }
                                    } else {
                                        echo "<tr><td colspan='2' class='text-center text-muted p-4'>No hay datos.</td></tr>";
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div> </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    function filtrarTabla() {
        var input = document.getElementById("buscador");
        var filtro = input.value.toUpperCase();
        var tabla = document.getElementById("tablaPropiedades");
        var tr = tabla.getElementsByTagName("tr");

        // Recorremos las filas (empezando en 1 para saltar encabezado)
        for (var i = 1; i < tr.length; i++) {
            var td = tr[i].getElementsByTagName("td")[0]; // Columna Unidad
            if (td) {
                var texto = td.textContent || td.innerText;
                if (texto.toUpperCase().indexOf(filtro) > -1) {
                    tr[i].style.display = "";
                } else {
                    tr[i].style.display = "none";
                }
            }       
        }
    }
    </script>

</body>
</html>