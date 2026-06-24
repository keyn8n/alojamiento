<?php
require_once 'config.php';

// Requiere sesión de RECEPCIÓN
if(!isset($_SESSION['usuario_id']) || !isset($_SESSION['recepcion_auth'])) {
    header("Location: index.php");
    exit;
}

$empresa_id   = $_SESSION['empresa_id'];
$hospedaje_id = $_SESSION['recepcion_hospedaje_id'];
$hospedaje    = $conn->query("SELECT * FROM hospedaje WHERE id = $hospedaje_id")->fetch_assoc();
$mensaje = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['action']) && $_POST['action'] == 'add') {
        $nombre      = $_POST['nombre'];
        $capacidad   = (int)$_POST['capacidad'];
        $descripcion = $_POST['descripcion'];
        $stmt = $conn->prepare("INSERT INTO tipos_habitaciones (empresa_id, hospedaje_id, nombre, capacidad, descripcion) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iisis", $empresa_id, $hospedaje_id, $nombre, $capacidad, $descripcion);
        if ($stmt->execute()) { $mensaje = "Tipo de habitación creado exitosamente."; }
    } elseif (isset($_POST['action']) && $_POST['action'] == 'edit') {
        $id          = (int)$_POST['id'];
        $nombre      = $_POST['nombre'];
        $capacidad   = (int)$_POST['capacidad'];
        $descripcion = $_POST['descripcion'];
        $stmt = $conn->prepare("UPDATE tipos_habitaciones SET nombre=?, capacidad=?, descripcion=? WHERE id=? AND hospedaje_id=?");
        $stmt->bind_param("sisii", $nombre, $capacidad, $descripcion, $id, $hospedaje_id);
        if ($stmt->execute()) { $mensaje = "Tipo actualizado exitosamente."; }
    }
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM tipos_habitaciones WHERE id=$id AND hospedaje_id=$hospedaje_id");
    header("Location: tipos_habitaciones.php");
    exit;
}

$tipos = $conn->query("SELECT * FROM tipos_habitaciones WHERE hospedaje_id = $hospedaje_id ORDER BY nombre ASC");

$edit_data = null;
if (isset($_GET['edit'])) {
    $edit_id  = (int)$_GET['edit'];
    $res_edit = $conn->query("SELECT * FROM tipos_habitaciones WHERE id=$edit_id AND hospedaje_id=$hospedaje_id");
    if($res_edit && $res_edit->num_rows > 0) $edit_data = $res_edit->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Tipos de Habitación – <?php echo htmlspecialchars($hospedaje['nombre']); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header>
    <a href="recepcion_dashboard.php" class="logo"> <?php echo htmlspecialchars($hospedaje['nombre']); ?></a>
    <nav>
        <a href="recepcion_dashboard.php">Dashboard</a>
        <a href="habitaciones.php">Habitaciones</a>
        <a href="tipos_habitaciones.php" class="active">Tipos Hab.</a>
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
    <h1 class="mb-4">Tipos de Habitaciones</h1>

    <?php if($mensaje): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($mensaje); ?></div>
    <?php endif; ?>

    <div class="grid-3">
        <div class="card" style="box-shadow:none;border:1px solid var(--border);">
            <?php if($edit_data): ?>
                <h3>Editar Tipo</h3>
                <form method="POST" action="tipos_habitaciones.php">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" value="<?php echo $edit_data['id']; ?>">
                    <div class="form-group"><label>Nombre</label><input type="text" name="nombre" value="<?php echo htmlspecialchars($edit_data['nombre']); ?>" required></div>
                    <div class="form-group"><label>Capacidad (personas)</label><input type="number" name="capacidad" min="1" value="<?php echo htmlspecialchars($edit_data['capacidad']); ?>" required></div>
                    <div class="form-group"><label>Descripción</label><textarea name="descripcion" rows="3"><?php echo htmlspecialchars($edit_data['descripcion']); ?></textarea></div>
                    <div style="display:flex;gap:1rem;">
                        <button type="submit" class="btn btn-primary">Actualizar</button>
                        <a href="tipos_habitaciones.php" class="btn btn-secondary">Cancelar</a>
                    </div>
                </form>
            <?php else: ?>
                <h3>Nuevo Tipo</h3>
                <form method="POST" action="tipos_habitaciones.php">
                    <input type="hidden" name="action" value="add">
                    <div class="form-group"><label>Nombre (ej. Sencilla, Doble)</label><input type="text" name="nombre" required></div>
                    <div class="form-group"><label>Capacidad (personas)</label><input type="number" name="capacidad" min="1" required></div>
                    <div class="form-group"><label>Descripción</label><textarea name="descripcion" rows="3"></textarea></div>
                    <button type="submit" class="btn btn-primary">Crear Tipo</button>
                </form>
            <?php endif; ?>
        </div>

        <div style="grid-column:span 2;">
            <div class="table-container">
                <table>
                    <thead><tr><th>Nombre</th><th>Capacidad</th><th>Descripción</th><th>Acciones</th></tr></thead>
                    <tbody>
                        <?php while($t = $tipos->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($t['nombre']); ?></strong></td>
                            <td><?php echo htmlspecialchars($t['capacidad']); ?> personas</td>
                            <td><?php echo htmlspecialchars($t['descripcion']); ?></td>
                            <td>
                                <a href="?edit=<?php echo $t['id']; ?>" class="btn btn-secondary" style="padding:0.25rem 0.5rem;font-size:0.75rem;">Editar</a>
                                <a href="?delete=<?php echo $t['id']; ?>" class="btn btn-danger" style="padding:0.25rem 0.5rem;font-size:0.75rem;" onclick="return confirm('¿Eliminar tipo?');">Borrar</a>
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
