<?php
require_once 'config.php';

if(!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

$empresa_id = $_SESSION['empresa_id'];
$hospedaje_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$mensaje = '';

// Verificar que el hospedaje pertenece a esta empresa
$stmt = $conn->prepare("SELECT * FROM hospedaje WHERE id = ? AND empresa_id = ?");
$stmt->bind_param("ii", $hospedaje_id, $empresa_id);
$stmt->execute();
$hospedaje = $stmt->get_result()->fetch_assoc();

if (!$hospedaje) {
    header("Location: hospedajes_list.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email    = $_POST['email'];
    $password = $_POST['password'];

    // Buscar usuario que pertenezca a ESTE hospedaje
    $stmt2 = $conn->prepare(
        "SELECT * FROM usuario WHERE email = ? AND empresa_id = ? AND hospedaje_id = ?"
    );
    $stmt2->bind_param("sii", $email, $empresa_id, $hospedaje_id);
    $stmt2->execute();
    $result = $stmt2->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            // Login correcto -> modo recepcion
            $_SESSION['recepcion_auth']     = true;
            $_SESSION['recepcion_usuario_id']  = $user['id'];
            $_SESSION['recepcion_hospedaje_id'] = $hospedaje_id;
            $_SESSION['recepcion_nombre']    = $user['nombre'];
            $_SESSION['hospedaje_id']        = $hospedaje_id; // compatibilidad con módulos
            $_SESSION['usuario_id_operativo'] = $user['id'];
            header("Location: recepcion_dashboard.php");
            exit;
        } else {
            $mensaje = "Contraseña incorrecta.";
        }
    } else {
        $mensaje = "No se encontró un usuario asignado a este hospedaje con ese correo.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Acceso – <?php echo htmlspecialchars($hospedaje['nombre']); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body style="background-color: var(--background); display: flex; align-items: center; justify-content: center; min-height: 100vh;">

<div class="card" style="max-width: 420px; width: 100%;">
    <div class="text-center mb-8">
        <div style="font-size: 3rem; margin-bottom: 0.75rem;"></div>
        <h2 style="margin-bottom: 0.25rem;"><?php echo htmlspecialchars($hospedaje['nombre']); ?></h2>
        <p class="text-muted"><?php echo htmlspecialchars($hospedaje['tipo']); ?> · <?php echo htmlspecialchars($hospedaje['ciudad']); ?></p>
    </div>

    <?php if($mensaje): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($mensaje); ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="form-group">
            <label>Correo Electrónico</label>
            <input type="email" name="email" required autofocus>
        </div>
        <div class="form-group">
            <label>Contraseña</label>
            <input type="password" name="password" required>
        </div>
        <button type="submit" class="btn btn-primary" style="width: 100%;">Ingresar a Recepción</button>
    </form>

    <div class="text-center mt-4">
        <a href="hospedajes_list.php" style="color: var(--text-muted); text-decoration: none; font-size: 0.875rem;">← Ver todos los Hospedajes</a>
    </div>
</div>

</body>
</html>
