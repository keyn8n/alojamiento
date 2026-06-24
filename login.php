<?php
require_once 'config.php';

if(isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit;
}

$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM usuario WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            // Check if the company has an active subscription
            $empresa_id = $user['empresa_id'];
            $stmt_sub = $conn->prepare("SELECT * FROM suscripciones WHERE empresa_id = ? AND estado = 'Activo' ORDER BY id DESC LIMIT 1");
            $stmt_sub->bind_param("i", $empresa_id);
            $stmt_sub->execute();
            $sub_result = $stmt_sub->get_result();

            if ($sub_result->num_rows > 0) {
                // Solo seteamos el nivel "empresa" – el portal decide si va a admin o recepcion
                $_SESSION['usuario_id'] = $user['id'];
                $_SESSION['empresa_id'] = $user['empresa_id'];
                $_SESSION['nombre']     = $user['nombre'];
                header("Location: index.php");
                exit;
            } else {
                $mensaje = "Tu empresa no tiene una suscripción activa.";
            }
        } else {
            $mensaje = "Contraseña incorrecta.";
        }
    } else {
        $mensaje = "No se encontró un usuario con ese correo.";
    }
}
?>
<?php include 'header.php'; ?>

<div class="card" style="max-width: 400px; margin: 4rem auto;">
    <h1 class="text-center">Iniciar Sesión</h1>
    
    <?php if($mensaje): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($mensaje); ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="form-group">
            <label>Correo Electrónico</label>
            <input type="email" name="email" required>
        </div>
        <div class="form-group">
            <label>Contraseña</label>
            <input type="password" name="password" required>
        </div>
        <button type="submit" class="btn btn-primary" style="width: 100%;">Entrar</button>
    </form>
    
    <div class="text-center mt-4">
        <p><a href="registro_empresa.php">¿Tu empresa no tiene cuenta? Regístrate aquí</a></p>
    </div>
</div>

<?php include 'footer.php'; ?>
