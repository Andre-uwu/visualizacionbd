<?php
session_start();

// Habilitar errores visibles en pantalla
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// USAMOS REQUIRE PARA QUE SI FALLA, TE AVISE INMEDIATAMENTE
require_once 'bd.php';

// Si el script llega aquí, es que db.php cargó bien.
// Ahora verificamos si $conn existe de verdad.
if (!isset($conn)) {
    die("❌ ERROR: El archivo db.php se cargó, pero la variable \$conn no existe. Revisa db.php");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user = $_POST['usuario'];
    $pass = $_POST['password'];

    // Esta es la famosa LINEA 10 (o cercana)
    // Como ya validamos $conn arriba, esto debería funcionar
    $stmt = $conn->prepare("SELECT id, nombre_completo, password FROM usuarios WHERE usuario = ?");
    
    if ($stmt === false) {
        die("❌ Error en la consulta SQL: " . $conn->error);
    }

    $stmt->bind_param("s", $user);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($row = $resultado->fetch_assoc()) {
        // IMPORTANTE: Aquí comparamos contraseñas.
        // Si usaste el script que te di antes, la contraseña en base de datos está encriptada.
        // Si la metiste manual como texto plano, usa: if ($pass == $row['password'])
        if (password_verify($pass, $row['password'])) {
            $_SESSION['id_usuario'] = $row['id'];
            $_SESSION['nombre'] = $row['nombre_completo'];
            header("Location: index.php");
            exit;
        } else {
            $error = "Contraseña incorrecta.";
        }
    } else {
        $error = "Usuario no encontrado.";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Login Sistema</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="d-flex justify-content-center align-items-center vh-100 bg-dark">
    <div class="card p-4" style="width: 350px;">
        <h3 class="text-center">Iniciar Sesión</h3>
        <?php if(isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>
        <form method="POST">
            <div class="mb-3">
                <input type="text" name="usuario" class="form-control" placeholder="Usuario (admin)" required>
            </div>
            <div class="mb-3">
                <input type="password" name="password" class="form-control" placeholder="Contraseña" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Entrar</button>
        </form>
    </div>
</body>
</html>