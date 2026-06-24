<?php
require_once 'config.php';

if(!isset($_SESSION['pago_pendiente'])) {
    header("Location: registro_empresa.php");
    exit;
}

$pago = $_SESSION['pago_pendiente'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Simular el pago
    $fecha_inicio = date('Y-m-d');
    $fecha_fin = date('Y-m-d', strtotime('+1 month'));
    $estado = 'Activo';

    $stmt = $conn->prepare("INSERT INTO suscripciones (empresa_id, plan_id, fecha_inicio, fecha_fin, estado) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iisss", $pago['empresa_id'], $pago['plan_id'], $fecha_inicio, $fecha_fin, $estado);
    $stmt->execute();

    // Auto login at empresa level only
    $user_id = $pago['usuario_id'];
    $stmt_user = $conn->prepare("SELECT * FROM usuario WHERE id = ?");
    $stmt_user->bind_param("i", $user_id);
    $stmt_user->execute();
    $user = $stmt_user->get_result()->fetch_assoc();

    $_SESSION['usuario_id'] = $user['id'];
    $_SESSION['empresa_id'] = $user['empresa_id'];
    $_SESSION['nombre']     = $user['nombre'];
    // DO NOT set admin_auth or recepcion_auth here – user must choose from portal

    unset($_SESSION['pago_pendiente']);

    header("Location: index.php?bienvenido=1");
    exit;
}
?>
<?php include 'header.php'; ?>

<div class="card text-center" style="max-width: 500px; margin: 4rem auto;">
    <h1 style="color: var(--primary);">Completar Pago</h1>
    <p class="text-muted mb-8">Por favor, confirma tu pago para activar la cuenta. Este es un entorno de demostración.</p>
    
    <div class="alert alert-info mb-8">
        Monto a pagar según el plan seleccionado.
    </div>

    <form method="POST" action="">
        <button type="submit" class="btn btn-primary" style="width: 100%; padding: 1rem; font-size: 1.25rem;">
            Simular Pago Exitoso
        </button>
    </form>
</div>

<?php include 'footer.php'; ?>
