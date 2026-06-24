<?php
require_once 'config.php';

if(!isset($_SESSION['usuario_id']) || !isset($_SESSION['recepcion_auth'])) {
    header("Location: index.php");
    exit;
}

$empresa_id   = $_SESSION['empresa_id'];
$hospedaje_id = $_SESSION['recepcion_hospedaje_id'];
$mensaje = '';

$hospedaje = $conn->query("SELECT * FROM hospedaje WHERE id = $hospedaje_id")->fetch_assoc();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['action']) && $_POST['action'] == 'add') {
        $ci       = $_POST['ci'];
        $nombre   = $_POST['nombre'];
        $apellido = $_POST['apellido'];
        $telefono = $_POST['telefono'];
        $email    = $_POST['email'];

        $stmt = $conn->prepare("INSERT INTO huespedes (empresa_id, hospedaje_id, ci, nombre, apellido, telefono, email) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iisssss", $empresa_id, $hospedaje_id, $ci, $nombre, $apellido, $telefono, $email);
        $mensaje = $stmt->execute() ? "Huésped registrado exitosamente." : "Error: " . $conn->error;

    } elseif (isset($_POST['action']) && $_POST['action'] == 'edit') {
        $id       = (int)$_POST['id'];
        $ci       = $_POST['ci'];
        $nombre   = $_POST['nombre'];
        $apellido = $_POST['apellido'];
        $telefono = $_POST['telefono'];
        $email    = $_POST['email'];

        $stmt = $conn->prepare("UPDATE huespedes SET ci=?, nombre=?, apellido=?, telefono=?, email=? WHERE id=? AND hospedaje_id=?");
        $stmt->bind_param("sssssii", $ci, $nombre, $apellido, $telefono, $email, $id, $hospedaje_id);
        $mensaje = $stmt->execute() ? "Huésped actualizado exitosamente." : "Error: " . $conn->error;
    }
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM huespedes WHERE id=$id AND hospedaje_id=$hospedaje_id");
    header("Location: huespedes.php");
    exit;
}

$huespedes = $conn->query("SELECT * FROM huespedes WHERE hospedaje_id = $hospedaje_id ORDER BY nombre");

$edit_data = null;
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $r = $conn->query("SELECT * FROM huespedes WHERE id=$eid AND hospedaje_id=$hospedaje_id");
    if($r && $r->num_rows > 0) $edit_data = $r->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Huéspedes – <?php echo htmlspecialchars($hospedaje['nombre']); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header>
    <a href="recepcion_dashboard.php" class="logo"> <?php echo htmlspecialchars($hospedaje['nombre']); ?></a>
    <nav>
        <a href="recepcion_dashboard.php">Dashboard</a>
        <a href="habitaciones.php">Habitaciones</a>
        <a href="tipos_habitaciones.php">Tipos Hab.</a>
        <a href="huespedes.php" class="active">Huéspedes</a>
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
    <h1 class="mb-4">Huéspedes – <?php echo htmlspecialchars($hospedaje['nombre']); ?></h1>

    <?php if($mensaje): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($mensaje); ?></div>
    <?php endif; ?>

    <div class="grid-3">
        <div class="card" style="box-shadow:none;border:1px solid var(--border);">
            <?php if($edit_data): ?>
                <h3>Editar Huésped</h3>
                <form method="POST">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" value="<?php echo $edit_data['id']; ?>">
                    <div class="form-group"><label>CI / Documento</label><input type="text" name="ci" value="<?php echo htmlspecialchars($edit_data['ci']); ?>" required></div>
                    <div class="form-group"><label>Nombre</label><input type="text" name="nombre" value="<?php echo htmlspecialchars($edit_data['nombre']); ?>" required></div>
                    <div class="form-group"><label>Apellido</label><input type="text" name="apellido" value="<?php echo htmlspecialchars($edit_data['apellido']); ?>" required></div>
                    <div class="form-group"><label>Teléfono</label><input type="text" name="telefono" value="<?php echo htmlspecialchars($edit_data['telefono']); ?>"></div>
                    <div class="form-group"><label>Email</label><input type="email" name="email" value="<?php echo htmlspecialchars($edit_data['email']); ?>"></div>
                    <div style="display:flex;gap:1rem;">
                        <button type="submit" class="btn btn-primary">Actualizar</button>
                        <a href="huespedes.php" class="btn btn-secondary">Cancelar</a>
                    </div>
                </form>
            <?php else: ?>
                <h3>Nuevo Huésped</h3>
                <form method="POST">
                    <input type="hidden" name="action" value="add">
                    <div class="form-group"><label>CI / Documento</label><input type="text" name="ci" required></div>
                    <div class="form-group"><label>Nombre</label><input type="text" name="nombre" required></div>
                    <div class="form-group"><label>Apellido</label><input type="text" name="apellido" required></div>
                    <div class="form-group"><label>Teléfono</label><input type="text" name="telefono"></div>
                    <div class="form-group"><label>Email</label><input type="email" name="email"></div>
                    <button type="submit" class="btn btn-primary">Registrar</button>
                </form>
            <?php endif; ?>
        </div>

        <div style="grid-column:span 2;">
            <div class="table-container">
                <table>
                    <thead><tr><th>CI</th><th>Nombre Completo</th><th>Contacto</th><th>Acciones</th></tr></thead>
                    <tbody>
                        <?php while($row = $huespedes->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['ci']); ?></td>
                            <td><strong><?php echo htmlspecialchars($row['nombre'].' '.$row['apellido']); ?></strong></td>
                            <td><?php echo htmlspecialchars($row['telefono']); ?><br><small class="text-muted"><?php echo htmlspecialchars($row['email']); ?></small></td>
                            <td>
                                <a href="?edit=<?php echo $row['id']; ?>" class="btn btn-secondary" style="padding:0.25rem 0.5rem;font-size:0.75rem;">Editar</a>
                                <a href="?delete=<?php echo $row['id']; ?>" class="btn btn-danger" style="padding:0.25rem 0.5rem;font-size:0.75rem;" onclick="return confirm('¿Eliminar huésped?');">Borrar</a>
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
