<?php
require_once 'config.php';

// Esta página requiere sesión de RECEPCIÓN
if(!isset($_SESSION['usuario_id']) || !isset($_SESSION['recepcion_auth'])) {
    header("Location: index.php");
    exit;
}

$empresa_id   = $_SESSION['empresa_id'];
$hospedaje_id = $_SESSION['recepcion_hospedaje_id'];
$usuario_id   = $_SESSION['recepcion_usuario_id'];
$mensaje = '';

// Datos del hospedaje para el header
$hospedaje = $conn->query("SELECT * FROM hospedaje WHERE id = $hospedaje_id")->fetch_assoc();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['action']) && $_POST['action'] == 'add') {
        $tipo_id  = $_POST['tipo_id'];
        $numero   = $_POST['numero'];
        $precio   = $_POST['precio'];
        $estado   = $_POST['estado'];

        $stmt = $conn->prepare("INSERT INTO habitaciones (empresa_id, hospedaje_id, tipo_id, numero, precio_noche, estado) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iiisds", $empresa_id, $hospedaje_id, $tipo_id, $numero, $precio, $estado);
        $mensaje = $stmt->execute() ? "Habitación creada exitosamente." : "Error: " . $conn->error;

    } elseif (isset($_POST['action']) && $_POST['action'] == 'edit') {
        $id     = (int)$_POST['id'];
        $precio = $_POST['precio'];
        $estado = $_POST['estado'];
        $stmt = $conn->prepare("UPDATE habitaciones SET precio_noche=?, estado=? WHERE id=? AND hospedaje_id=?");
        $stmt->bind_param("dsii", $precio, $estado, $id, $hospedaje_id);
        $mensaje = $stmt->execute() ? "Habitación actualizada." : "Error: " . $conn->error;
    }
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM habitaciones WHERE id=$id AND hospedaje_id=$hospedaje_id");
    header("Location: habitaciones.php");
    exit;
}

$tipos = $conn->query("SELECT * FROM tipos_habitaciones WHERE hospedaje_id = $hospedaje_id ORDER BY nombre ASC");
$habitaciones = $conn->query("
    SELECT h.*, t.nombre as tipo_nombre 
    FROM habitaciones h
    JOIN tipos_habitaciones t ON h.tipo_id = t.id
    WHERE h.hospedaje_id = $hospedaje_id
    ORDER BY h.numero
");

$hab_edit = null;
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $r = $conn->query("SELECT * FROM habitaciones WHERE id=$eid AND hospedaje_id=$hospedaje_id");
    if($r && $r->num_rows > 0) $hab_edit = $r->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Habitaciones – <?php echo htmlspecialchars($hospedaje['nombre']); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header>
    <a href="recepcion_dashboard.php" class="logo"> <?php echo htmlspecialchars($hospedaje['nombre']); ?></a>
    <nav>
        <a href="recepcion_dashboard.php">Dashboard</a>
        <a href="habitaciones.php" class="active">Habitaciones</a>
        <a href="tipos_habitaciones.php">Tipos Hab.</a>
        <a href="huespedes.php">Huéspedes</a>
        <a href="reservas.php">Reservas</a>
    </nav>
    <div class="user-badge">
        <span class="role">Recepcionista</span>
        <?php echo htmlspecialchars($_SESSION['recepcion_nombre']); ?>
        <a href="recepcion_logout.php" class="btn btn-secondary" style="padding:0.25rem 0.75rem;font-size:0.75rem;margin-left:0.5rem;">Salir</a>
    </div>
</header>
<main class="container">

<div class="card">
    <h1 class="mb-4">Habitaciones – <?php echo htmlspecialchars($hospedaje['nombre']); ?></h1>

    <?php if($mensaje): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($mensaje); ?></div>
    <?php endif; ?>

    <div class="grid-3">
        <div class="card" style="box-shadow:none;border:1px solid var(--border);">
            <?php if($hab_edit): ?>
                <h3>Editar Habitación <?php echo htmlspecialchars($hab_edit['numero']); ?></h3>
                <form method="POST">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" value="<?php echo $hab_edit['id']; ?>">
                    <div class="form-group">
                        <label>Precio por Noche ($)</label>
                        <input type="number" step="0.01" name="precio" value="<?php echo $hab_edit['precio_noche']; ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Estado</label>
                        <select name="estado" required>
                            <?php foreach(['Disponible','Ocupada','Mantenimiento'] as $s): ?>
                                <option value="<?php echo $s; ?>" <?php echo $hab_edit['estado']==$s?'selected':''; ?>><?php echo $s; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div style="display:flex;gap:1rem;">
                        <button type="submit" class="btn btn-primary">Actualizar</button>
                        <a href="habitaciones.php" class="btn btn-secondary">Cancelar</a>
                    </div>
                </form>
            <?php else: ?>
                <h3>Nueva Habitación</h3>
                <?php if($tipos->num_rows == 0): ?>
                    <div class="alert alert-warning">El administrador aún no ha definido tipos de habitación.</div>
                <?php else: ?>
                <form method="POST">
                    <input type="hidden" name="action" value="add">
                    <div class="form-group">
                        <label>Tipo</label>
                        <select name="tipo_id" required>
                            <?php while($t = $tipos->fetch_assoc()): ?>
                                <option value="<?php echo $t['id']; ?>"><?php echo htmlspecialchars($t['nombre']); ?> (Cap. <?php echo $t['capacidad']; ?>)</option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Número</label>
                        <input type="text" name="numero" required>
                    </div>
                    <div class="form-group">
                        <label>Precio por Noche ($)</label>
                        <input type="number" step="0.01" name="precio" required>
                    </div>
                    <div class="form-group">
                        <label>Estado</label>
                        <select name="estado" required>
                            <option>Disponible</option>
                            <option>Ocupada</option>
                            <option>Mantenimiento</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">Guardar</button>
                </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <div style="grid-column:span 2;">
            <div class="table-container">
                <table>
                    <thead>
                        <tr><th>Nº</th><th>Tipo</th><th>Precio</th><th>Estado</th><th>Acciones</th></tr>
                    </thead>
                    <tbody>
                        <?php while($row = $habitaciones->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($row['numero']); ?></strong></td>
                            <td><?php echo htmlspecialchars($row['tipo_nombre']); ?></td>
                            <td>$<?php echo htmlspecialchars($row['precio_noche']); ?></td>
                            <td>
                                <?php
                                $cls = 'info';
                                if($row['estado']=='Disponible') $cls='success';
                                elseif($row['estado']=='Ocupada') $cls='danger';
                                elseif($row['estado']=='Mantenimiento') $cls='warning';
                                ?>
                                <span class="tag <?php echo $cls; ?>"><?php echo $row['estado']; ?></span>
                            </td>
                            <td>
                                <a href="?edit=<?php echo $row['id']; ?>" class="btn btn-secondary" style="padding:0.25rem 0.5rem;font-size:0.75rem;">Editar</a>
                                <a href="?delete=<?php echo $row['id']; ?>" class="btn btn-danger" style="padding:0.25rem 0.5rem;font-size:0.75rem;" onclick="return confirm('¿Eliminar habitación?');">Borrar</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</main>
</body>
</html>
