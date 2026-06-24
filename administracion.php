<?php
require_once 'config.php';
if(!isset($_SESSION['usuario_id']) || !isset($_SESSION['admin_auth'])) {
    header("Location: index.php");
    exit;
}
$empresa_id = $_SESSION['empresa_id'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel de Administración</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <a href="administracion.php" class="logo">Administración Global</a>
    <nav>
        <a href="administracion.php" class="active">Dashboard</a>
        <a href="hospedajes.php">Hospedajes</a>
        <a href="usuarios.php">Usuarios</a>
    </nav>
    <div class="user-badge">
        <span class="role">Admin</span>
        <a href="index.php" class="btn btn-secondary" style="padding: 0.25rem 0.75rem; font-size: 0.75rem; margin-left: 0.5rem;">Salir al Portal</a>
    </div>
</header>

<main class="container">
    <div class="card mb-8">
        <h1>Panel de Control</h1>
        <p class="text-muted">Desde aquí puedes gestionar la configuración global de tu empresa. Recuerda asignar a cada usuario un hospedaje específico.</p>
    </div>
    
    <div class="grid-3" style="grid-template-columns: 1fr 1fr;">
        <a href="hospedajes.php" class="card" style="text-decoration: none; color: inherit;">
            <h2 style="margin-bottom: 0.5rem;"> Hospedajes</h2>
            <p class="text-muted">Crear, editar o eliminar sucursales.</p>
        </a>
        <a href="usuarios.php" class="card" style="text-decoration: none; color: inherit;">
            <h2 style="margin-bottom: 0.5rem;"> Usuarios</h2>
            <p class="text-muted">Crear contraseñas para recepcionistas y asignarlos a un hospedaje.</p>
        </a>
    </div>
</main>

</body>
</html>
