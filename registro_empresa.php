<?php
require_once 'config.php';

$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $plan_id = $_POST['plan_id'];
    $empresa_nombre = $_POST['empresa_nombre'];
    $nit = $_POST['nit'];
    $telefono = $_POST['telefono'];
    
    $usuario_nombre = $_POST['usuario_nombre'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $conn->begin_transaction();

    try {
        // 1. Insertar Empresa
        $stmt_emp = $conn->prepare("INSERT INTO empresa (nombre, nit, email_contacto, telefono) VALUES (?, ?, ?, ?)");
        $stmt_emp->bind_param("ssss", $empresa_nombre, $nit, $email, $telefono);
        $stmt_emp->execute();
        $empresa_id = $conn->insert_id;

        // 2. Insertar Usuario Dueño
        $rol = 'Dueño';
        $stmt_usr = $conn->prepare("INSERT INTO usuario (empresa_id, nombre, email, password, rol) VALUES (?, ?, ?, ?, ?)");
        $stmt_usr->bind_param("issss", $empresa_id, $usuario_nombre, $email, $password, $rol);
        $stmt_usr->execute();
        $usuario_id = $conn->insert_id;

        $conn->commit();
        
        // Guardar datos en sesión temporal para el pago
        $_SESSION['pago_pendiente'] = [
            'empresa_id' => $empresa_id,
            'plan_id' => $plan_id,
            'usuario_id' => $usuario_id
        ];

        header("Location: pago_suscripcion.php");
        exit;
    } catch (Exception $e) {
        $conn->rollback();
        $mensaje = "Error al registrar: " . $e->getMessage();
    }
}

// Obtener planes
$planes = $conn->query("SELECT * FROM planes ORDER BY precio_mensual ASC");
?>
<?php include 'header.php'; ?>

<div class="card" style="max-width: 800px; margin: 0 auto;">
    <h1 class="text-center">Únete a Alojamiento SaaS</h1>
    <p class="text-center text-muted mb-8">Gestión profesional para tus hospedajes</p>

    <?php if($mensaje): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($mensaje); ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <h3 class="mb-4">1. Elige tu Plan</h3>
        <div class="grid-3 mb-8">
            <?php while($plan = $planes->fetch_assoc()): ?>
                <label class="pricing-card card <?php echo $plan['nombre'] == 'Intermedio' ? 'popular' : ''; ?>" style="cursor: pointer;">
                    <input type="radio" name="plan_id" value="<?php echo $plan['id']; ?>" required style="display:none;">
                    <h3><?php echo htmlspecialchars($plan['nombre']); ?></h3>
                    <div class="pricing-price">$<?php echo htmlspecialchars($plan['precio_mensual']); ?></div>
                    <ul class="pricing-features">
                        <li>Hasta <?php echo $plan['max_hospedajes']; ?> hospedaje(s)</li>
                        <li>Hasta <?php echo $plan['max_habitaciones']; ?> habitaciones</li>
                        <li>Soporte incluido</li>
                    </ul>
                    <div class="btn btn-secondary" style="width: 100%;">Seleccionar</div>
                </label>
            <?php endwhile; ?>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
            <div>
                <h3 class="mb-4">2. Datos de la Empresa</h3>
                <div class="form-group">
                    <label>Nombre de la Empresa</label>
                    <input type="text" name="empresa_nombre" required>
                </div>
                <div class="form-group">
                    <label>NIT</label>
                    <input type="text" name="nit" required>
                </div>
                <div class="form-group">
                    <label>Teléfono de Contacto</label>
                    <input type="text" name="telefono" required>
                </div>
            </div>

            <div>
                <h3 class="mb-4">3. Datos del Dueño</h3>
                <div class="form-group">
                    <label>Tu Nombre Completo</label>
                    <input type="text" name="usuario_nombre" required>
                </div>
                <div class="form-group">
                    <label>Correo Electrónico</label>
                    <input type="email" name="email" required>
                </div>
                <div class="form-group">
                    <label>Contraseña</label>
                    <input type="password" name="password" required>
                </div>
            </div>
        </div>

        <div class="text-center mt-4">
            <button type="submit" class="btn btn-primary" style="font-size: 1.2rem; padding: 1rem 3rem;">Registrarse y Pagar</button>
            <p class="mt-4"><a href="login.php">¿Ya tienes cuenta? Inicia sesión aquí</a></p>
        </div>
    </form>
</div>

<script>
// Script para marcar visualmente el plan seleccionado
document.querySelectorAll('input[name="plan_id"]').forEach(radio => {
    radio.addEventListener('change', function() {
        document.querySelectorAll('.pricing-card').forEach(card => {
            card.style.borderColor = 'transparent';
            card.querySelector('.btn').classList.remove('btn-primary');
            card.querySelector('.btn').classList.add('btn-secondary');
            card.querySelector('.btn').innerText = 'Seleccionar';
        });
        if(this.checked) {
            this.parentElement.style.borderColor = 'var(--primary)';
            let btn = this.parentElement.querySelector('.btn');
            btn.classList.remove('btn-secondary');
            btn.classList.add('btn-primary');
            btn.innerText = 'Seleccionado ✓';
        }
    });
});
</script>

<?php include 'footer.php'; ?>
