<?php
require_once 'config.php';

if(!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

$empresa_id = $_SESSION['empresa_id'];

// Obtener todos los hospedajes activos de la empresa
$hospedajes = $conn->query("SELECT * FROM hospedaje WHERE empresa_id = $empresa_id AND estado = 'Activo' ORDER BY nombre");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Seleccionar Hospedaje</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .hospedaje-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 2.5rem 2rem;
            text-decoration: none;
            color: var(--text-main);
            border-radius: var(--radius-lg);
            border: 2px solid var(--border);
            background: var(--surface);
            transition: all 0.3s ease;
            cursor: pointer;
        }
        .hospedaje-btn:hover {
            border-color: var(--primary);
            box-shadow: 0 10px 25px rgba(79,70,229,0.15);
            transform: translateY(-4px);
        }
        .hospedaje-icon { font-size: 3rem; margin-bottom: 1rem; }
        .hospedaje-tipo {
            font-size: 0.8rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-top: 0.5rem;
        }
    </style>
</head>
<body style="background-color: var(--background); min-height: 100vh; display: flex; flex-direction: column;">

    <div class="container" style="flex: 1; display: flex; flex-direction: column; justify-content: center; max-width: 1100px; padding-top: 2rem; padding-bottom: 2rem;">

        <div style="display: flex; align-items: center; margin-bottom: 2rem; gap: 1rem;">
            <a href="index.php" style="color: var(--text-muted); text-decoration: none; font-size: 0.9rem;">← Portal</a>
        </div>

        <div class="text-center mb-8">
            <div style="font-size: 3rem; margin-bottom: 1rem;"></div>
            <h1>Selecciona un Hospedaje</h1>
            <p class="text-muted">Elige el hospedaje al que deseas ingresar</p>
        </div>

        <?php if($hospedajes->num_rows == 0): ?>
            <div class="card text-center" style="max-width: 500px; margin: 0 auto; padding: 3rem;">
                <div style="font-size: 3rem; margin-bottom: 1rem;"></div>
                <h2>No hay hospedajes registrados</h2>
                <p class="text-muted" style="margin-bottom: 1.5rem;">El administrador aún no ha creado ningún hospedaje. Por favor ingresa primero al módulo de Administración.</p>
                <a href="index.php" class="btn btn-primary">Volver al Portal</a>
            </div>
        <?php else: ?>
            <div class="grid-3">
                <?php while($h = $hospedajes->fetch_assoc()): ?>
                    <a href="hospedaje_auth.php?id=<?php echo $h['id']; ?>" class="hospedaje-btn">
                        <div class="hospedaje-icon"></div>
                        <h2 style="margin: 0; font-size: 1.5rem;"><?php echo htmlspecialchars($h['nombre']); ?></h2>
                        <div class="hospedaje-tipo"><?php echo htmlspecialchars($h['tipo']); ?></div>
                        <p class="text-muted" style="margin-top: 0.75rem; font-size: 0.875rem; text-align:center;">
                             <?php echo htmlspecialchars($h['ciudad']); ?>
                        </p>
                        <div class="btn btn-secondary" style="margin-top: 1rem; pointer-events: none;">Ingresar</div>
                    </a>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>

    </div>

</body>
</html>
