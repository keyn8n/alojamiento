<?php
require_once 'config.php';
if(!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

$empresa_id = $_SESSION['empresa_id'];
$mensaje = '';

// Check if admin password is set
$stmt = $conn->query("SELECT admin_password FROM empresa WHERE id = $empresa_id");
$empresa = $stmt->fetch_assoc();
$has_password = !empty($empresa['admin_password']);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $password_input = $_POST['admin_password'];

    if (!$has_password) {
        // Create new admin password
        $hash = password_hash($password_input, PASSWORD_DEFAULT);
        $conn->query("UPDATE empresa SET admin_password = '$hash' WHERE id = $empresa_id");
        $_SESSION['admin_auth'] = true;
        header("Location: administracion.php");
        exit;
    } else {
        // Verify existing admin password
        if (password_verify($password_input, $empresa['admin_password'])) {
            $_SESSION['admin_auth'] = true;
            header("Location: administracion.php");
            exit;
        } else {
            $mensaje = "Clave de administrador incorrecta.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Autenticación de Administración</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body style="background-color: var(--background); display: flex; align-items: center; justify-content: center; min-height: 100vh;">

<div class="card" style="max-width: 400px; width: 100%;">
    <div class="text-center mb-8">
        <div style="font-size: 3rem;"></div>
        <h2>Módulo de Administración</h2>
    </div>

    <?php if($mensaje): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($mensaje); ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="form-group">
            <label><?php echo $has_password ? 'Ingresa tu Clave de Administrador' : 'Crea una Clave de Administrador'; ?></label>
            <input type="password" name="admin_password" required autofocus>
            <?php if(!$has_password): ?>
                <small class="text-muted" style="display:block; margin-top:0.5rem;">Esta clave se solicitará cada vez que ingreses a la Administración.</small>
            <?php endif; ?>
        </div>
        <button type="submit" class="btn btn-primary" style="width: 100%;">
            <?php echo $has_password ? 'Ingresar' : 'Crear y Entrar'; ?>
        </button>
    </form>
    
    <div class="text-center mt-4">
        <a href="index.php" style="color: var(--text-muted); text-decoration: none;">← Volver al Portal</a>
    </div>
</div>

</body>
</html>
