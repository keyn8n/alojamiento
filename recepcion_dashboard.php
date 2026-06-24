<?php
require_once 'config.php';

if(!isset($_SESSION['usuario_id']) || !isset($_SESSION['recepcion_auth'])) {
    header("Location: index.php");
    exit;
}

$empresa_id       = $_SESSION['empresa_id'];
$hospedaje_id     = $_SESSION['recepcion_hospedaje_id'];

// Estadísticas del hospedaje
$total_hab = $conn->query("SELECT COUNT(*) as c FROM habitaciones WHERE hospedaje_id = $hospedaje_id")->fetch_assoc()['c'];
$total_disp = $conn->query("SELECT COUNT(*) as c FROM habitaciones WHERE hospedaje_id = $hospedaje_id AND estado = 'Disponible'")->fetch_assoc()['c'];
$total_hues = $conn->query("SELECT COUNT(*) as c FROM huespedes WHERE hospedaje_id = $hospedaje_id")->fetch_assoc()['c'];
$total_res = $conn->query("SELECT COUNT(*) as c FROM reservas r JOIN habitaciones h ON r.habitacion_id = h.id WHERE h.hospedaje_id = $hospedaje_id AND r.estado != 'Cancelada'")->fetch_assoc()['c'];

// Datos del hospedaje
$hospedaje = $conn->query("SELECT * FROM hospedaje WHERE id = $hospedaje_id")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Recepción – <?php echo htmlspecialchars($hospedaje['nombre']); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <a href="recepcion_dashboard.php" class="logo"> <?php echo htmlspecialchars($hospedaje['nombre']); ?></a>
    <nav>
        <a href="recepcion_dashboard.php" class="active">Dashboard</a>
        <a href="habitaciones.php">Habitaciones</a>
        <a href="tipos_habitaciones.php">Tipos Hab.</a>
        <a href="huespedes.php">Huéspedes</a>
        <a href="reservas.php">Reservas</a>
    </nav>
    <div class="user-badge">
        <span class="role">Recepcionista</span>
        <?php echo htmlspecialchars($_SESSION['recepcion_nombre']); ?>
        <a href="recepcion_logout.php" class="btn btn-secondary" style="padding: 0.25rem 0.75rem; font-size: 0.75rem; margin-left: 0.5rem;">Salir</a>
    </div>
</header>

<main class="container">

    <div class="card mb-8">
        <div style="display:flex; justify-content: space-between; align-items:center;">
            <div>
                <h1 style="margin-bottom:0.25rem;">Bienvenido, <?php echo htmlspecialchars($_SESSION['recepcion_nombre']); ?></h1>
                <p class="text-muted">
                    <?php echo htmlspecialchars($hospedaje['tipo']); ?> · 
                    <?php echo htmlspecialchars($hospedaje['ciudad']); ?> · 
                    <?php echo htmlspecialchars($hospedaje['direccion']); ?>
                </p>
            </div>
            <a href="reservas.php" class="btn btn-primary">+ Nueva Reserva</a>
        </div>
    </div>

    <div class="stats-grid" style="margin-bottom: 2rem;">
        <div class="stat-card">
            <span class="stat-title">Total Habitaciones</span>
            <span class="stat-value"><?php echo $total_hab; ?></span>
        </div>
        <div class="stat-card">
            <span class="stat-title">Disponibles</span>
            <span class="stat-value" style="color: #10b981;"><?php echo $total_disp; ?></span>
        </div>
        <div class="stat-card">
            <span class="stat-title">Huéspedes</span>
            <span class="stat-value"><?php echo $total_hues; ?></span>
        </div>
        <div class="stat-card">
            <span class="stat-title">Reservas Activas</span>
            <span class="stat-value"><?php echo $total_res; ?></span>
        </div>
    </div>

    <div class="grid-3" style="grid-template-columns: repeat(3, 1fr);">
        <a href="habitaciones.php" class="card" style="text-decoration: none; color: inherit; text-align: center;">
            <div style="font-size: 2.5rem; margin-bottom: 0.75rem;"></div>
            <h2>Habitaciones</h2>
            <p class="text-muted">Gestionar habitaciones del hospedaje</p>
        </a>
        <a href="huespedes.php" class="card" style="text-decoration: none; color: inherit; text-align: center;">
            <div style="font-size: 2.5rem; margin-bottom: 0.75rem;"></div>
            <h2>Huéspedes</h2>
            <p class="text-muted">Registrar y administrar huéspedes</p>
        </a>
        <a href="reservas.php" class="card" style="text-decoration: none; color: inherit; text-align: center;">
            <div style="font-size: 2.5rem; margin-bottom: 0.75rem;"></div>
            <h2>Reservas</h2>
            <p class="text-muted">Crear reservas y registrar pagos</p>
        </a>
    </div>

</main>

</body>
</html>
