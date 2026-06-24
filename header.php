<?php
if(session_status() == PHP_SESSION_NONE) {
    session_start();
}
// Detect if we are in admin mode or recepcion mode
$is_admin = isset($_SESSION['admin_auth']) && $_SESSION['admin_auth'] === true;
$is_recepcion = isset($_SESSION['recepcion_auth']) && $_SESSION['recepcion_auth'] === true;

// If neither, and not on index/login, just a fallback
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alojamiento SaaS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php if(isset($_SESSION['usuario_id']) && ($is_admin || $is_recepcion)): ?>
<header>
    <a href="<?php echo $is_admin ? 'administracion.php' : 'recepcion_dashboard.php'; ?>" class="logo">
        <?php echo $is_admin ? 'Administración' : 'Recepción'; ?>
    </a>
    <nav>
        <?php if($is_admin): ?>
            <a href="administracion.php">Dashboard</a>
            <a href="hospedajes.php">Hospedajes</a>
            <a href="usuarios.php">Usuarios</a>
            <a href="tipos_habitaciones.php">Tipos Hab.</a>
        <?php elseif($is_recepcion): ?>
            <a href="recepcion_dashboard.php">Dashboard</a>
            <a href="habitaciones.php">Habitaciones</a>
            <a href="huespedes.php">Huéspedes</a>
            <a href="reservas.php">Reservas</a>
        <?php endif; ?>
    </nav>
    <div class="user-badge">
        <span class="role"><?php echo $is_admin ? 'Admin' : 'Recepcionista'; ?></span>
        <a href="index.php" class="btn btn-secondary" style="padding: 0.25rem 0.75rem; font-size: 0.75rem; margin-left: 0.5rem;">Salir al Portal</a>
    </div>
</header>
<?php endif; ?>

<main class="container">
