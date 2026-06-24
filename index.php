<?php
require_once 'config.php';

// Si no hay sesión, redirigir a login
if(!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}
// Clear any deeper session states if they exist so we are just at the "Portal" level
unset($_SESSION['admin_auth']);
unset($_SESSION['recepcion_auth']);

$empresa_id = $_SESSION['empresa_id'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal de Acceso</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .portal-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 3rem 2rem;
            text-decoration: none;
            color: var(--text-main);
            border-radius: var(--radius-lg);
            border: 2px solid var(--border);
            transition: all 0.3s ease;
            background: var(--surface);
        }
        .portal-btn:hover {
            border-color: var(--primary);
            box-shadow: var(--shadow-lg);
            transform: translateY(-5px);
        }
        .portal-btn h2 { margin: 1rem 0 0.5rem 0; }
        .portal-btn p { color: var(--text-muted); text-align: center; }
        .portal-icon { font-size: 4rem; }
    </style>
</head>
<body style="display: flex; align-items: center; justify-content: center; min-height: 100vh; background-color: var(--background);">

<div class="container" style="max-width: 900px;">
    <div style="text-align: center; margin-bottom: 3rem;">
        <h1 style="font-size: 3rem;">Bienvenido al Sistema</h1>
        <p class="text-muted" style="font-size: 1.25rem;">Selecciona el módulo al que deseas ingresar</p>
    </div>

    <div class="grid-3" style="grid-template-columns: 1fr 1fr; gap: 3rem;">
        <a href="admin_auth.php" class="portal-btn">
            <div class="portal-icon"></div>
            <h2>Administración</h2>
            <p>Gestionar hospedajes, usuarios y configuración general de la empresa.</p>
        </a>

        <a href="hospedajes_list.php" class="portal-btn">
            <div class="portal-icon"></div>
            <h2>Hospedajes</h2>
            <p>Acceder a la recepción y operación diaria de un hospedaje específico.</p>
        </a>
    </div>

    <div class="text-center mt-4" style="margin-top: 3rem;">
        <a href="logout.php" class="btn btn-secondary">Cerrar Sesión de Empresa</a>
    </div>
</div>

</body>
</html>
