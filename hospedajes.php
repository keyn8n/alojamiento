<?php
require_once 'config.php';

// Solo el admin puede gestionar hospedajes
if(!isset($_SESSION['usuario_id']) || !isset($_SESSION['admin_auth'])) {
    header("Location: index.php");
    exit;
}

$empresa_id = $_SESSION['empresa_id'];
$mensaje = '';
$error = '';

$stmt_plan = $conn->prepare("
    SELECT p.max_hospedajes 
    FROM suscripciones s 
    JOIN planes p ON s.plan_id = p.id 
    WHERE s.empresa_id = ? AND s.estado = 'Activo' 
    ORDER BY s.id DESC LIMIT 1
");
$stmt_plan->bind_param("i", $empresa_id);
$stmt_plan->execute();
$plan = $stmt_plan->get_result()->fetch_assoc();
$max_hospedajes = $plan ? $plan['max_hospedajes'] : 0;

// Contar hospedajes actuales
$stmt_count = $conn->prepare("SELECT COUNT(*) as total FROM hospedaje WHERE empresa_id = ?");
$stmt_count->bind_param("i", $empresa_id);
$stmt_count->execute();
$count_res = $stmt_count->get_result()->fetch_assoc();
$actuales = $count_res['total'];

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add') {
    if ($actuales >= $max_hospedajes) {
        $error = "Has alcanzado el límite de hospedajes de tu plan ($max_hospedajes).";
    } else {
        $nombre = $_POST['nombre'];
        $tipo = $_POST['tipo'];
        $ciudad = $_POST['ciudad'];
        $direccion = $_POST['direccion'];
        $telefono = $_POST['telefono'];

        $stmt = $conn->prepare("INSERT INTO hospedaje (empresa_id, nombre, tipo, ciudad, direccion, telefono) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssss", $empresa_id, $nombre, $tipo, $ciudad, $direccion, $telefono);
        
        if($stmt->execute()) {
            $mensaje = "Hospedaje creado exitosamente.";
            $actuales++; // Actualizar contador para la vista
        } else {
            $error = "Error al crear hospedaje: " . $conn->error;
        }
    }
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM hospedaje WHERE id=$id AND empresa_id=$empresa_id");
    $mensaje = "Hospedaje eliminado exitosamente.";
    $actuales--;
}

$hospedajes = $conn->query("SELECT * FROM hospedaje WHERE empresa_id = $empresa_id ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Hospedajes – Administración</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header>
    <a href="administracion.php" class="logo">Administración Global</a>
    <nav>
        <a href="administracion.php">Dashboard</a>
        <a href="hospedajes.php" class="active">Hospedajes</a>
        <a href="usuarios.php">Usuarios</a>
    </nav>
    <div class="user-badge">
        <span class="role">Admin</span>
        <a href="index.php" class="btn btn-secondary" style="padding:0.25rem 0.75rem;font-size:0.75rem;margin-left:0.5rem;">Salir al Portal</a>
    </div>
</header>
<main class="container">

<div class="card">
    <div style="display: flex; justify-content: space-between; align-items: center;" class="mb-4">
        <h1>Gestión de Hospedajes</h1>
        <div>
            <span class="tag info">Plan actual permite: <?php echo $max_hospedajes; ?> hospedajes</span>
            <span class="tag <?php echo $actuales >= $max_hospedajes ? 'warning' : 'success'; ?>">
                Usados: <?php echo $actuales; ?>
            </span>
        </div>
    </div>

    <?php if($mensaje): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($mensaje); ?></div>
    <?php endif; ?>
    <?php if($error): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="grid-3">
        <div class="card" style="box-shadow: none; border: 1px solid var(--border);">
            <h3>Nuevo Hospedaje</h3>
            <?php if($actuales >= $max_hospedajes): ?>
                <div class="alert alert-warning">Has alcanzado el límite de tu plan.</div>
            <?php else: ?>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="add">
                    <div class="form-group">
                        <label>Nombre del Hospedaje</label>
                        <input type="text" name="nombre" required>
                    </div>
                    <div class="form-group">
                        <label>Tipo (Hotel, Hostal, Casa, etc.)</label>
                        <input type="text" name="tipo" required>
                    </div>
                    <div class="form-group">
                        <label>Ciudad</label>
                        <input type="text" name="ciudad" required>
                    </div>
                    <div class="form-group">
                        <label>Dirección</label>
                        <input type="text" name="direccion" required>
                    </div>
                    <div class="form-group">
                        <label>Teléfono</label>
                        <input type="text" name="telefono">
                    </div>
                    <button type="submit" class="btn btn-primary">Registrar Hospedaje</button>
                </form>
            <?php endif; ?>
        </div>

        <div style="grid-column: span 2;">
            <div class="grid-3">
                <?php while($h = $hospedajes->fetch_assoc()): ?>
                <div class="card" style="padding: 1.5rem;">
                    <h3 style="margin-bottom: 0.5rem;"><?php echo htmlspecialchars($h['nombre']); ?></h3>
                    <p class="text-muted" style="font-size: 0.875rem; margin-bottom: 1rem;"><?php echo htmlspecialchars($h['tipo']); ?> - <?php echo htmlspecialchars($h['ciudad']); ?></p>
                    <p style="font-size: 0.875rem;"><strong>Dir:</strong> <?php echo htmlspecialchars($h['direccion']); ?></p>
                    <p style="font-size: 0.875rem;"><strong>Tel:</strong> <?php echo htmlspecialchars($h['telefono']); ?></p>
                    <div class="mt-4" style="display: flex; justify-content: space-between; align-items: center;">
                        <span class="tag success"><?php echo htmlspecialchars($h['estado']); ?></span>
                        <a href="?delete=<?php echo $h['id']; ?>" class="btn btn-danger" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;" onclick="return confirm('ATENCIÓN: Eliminar un hospedaje eliminará TODAS sus habitaciones, huéspedes y reservas asociadas. ¿Estás seguro?');">Eliminar</a>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>
</div>
</main>
</body>
</html>
