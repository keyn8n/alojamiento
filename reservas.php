<?php
require_once 'config.php';

if(!isset($_SESSION['usuario_id']) || !isset($_SESSION['recepcion_auth'])) {
    header("Location: index.php");
    exit;
}

$empresa_id   = $_SESSION['empresa_id'];
$hospedaje_id = $_SESSION['recepcion_hospedaje_id'];
$usuario_id   = $_SESSION['recepcion_usuario_id'];
$mensaje = '';

$hospedaje = $conn->query("SELECT * FROM hospedaje WHERE id = $hospedaje_id")->fetch_assoc();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['action']) && $_POST['action'] == 'add') {
        $huesped_id    = (int)$_POST['huesped_id'];
        $habitacion_id = (int)$_POST['habitacion_id'];
        $fecha_ingreso = $_POST['fecha_ingreso'];
        $fecha_salida  = $_POST['fecha_salida'];

        if (strtotime($fecha_salida) <= strtotime($fecha_ingreso)) {
            $mensaje = "Error: La fecha de salida debe ser posterior a la de ingreso.";
        } else {
            $dias = round((strtotime($fecha_salida) - strtotime($fecha_ingreso)) / 86400);
            $precio = $conn->query("SELECT precio_noche FROM habitaciones WHERE id=$habitacion_id")->fetch_assoc()['precio_noche'];
            $monto  = $dias * $precio;

            $conn->begin_transaction();
            try {
                $estado = 'Confirmada';
                $stmt = $conn->prepare("INSERT INTO reservas (empresa_id, huesped_id, habitacion_id, usuario_id, fecha_ingreso, fecha_salida, monto_total, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("iiiissds", $empresa_id, $huesped_id, $habitacion_id, $usuario_id, $fecha_ingreso, $fecha_salida, $monto, $estado);
                $stmt->execute();
                $reserva_id = $conn->insert_id;

                $metodo = 'Efectivo'; $est_pago = 'Pagado';
                $sp = $conn->prepare("INSERT INTO pagos (empresa_id, reserva_id, usuario_id, monto, metodo, estado) VALUES (?, ?, ?, ?, ?, ?)");
                $sp->bind_param("iiidss", $empresa_id, $reserva_id, $usuario_id, $monto, $metodo, $est_pago);
                $sp->execute();

                if($fecha_ingreso == date('Y-m-d')) {
                    $conn->query("UPDATE habitaciones SET estado='Ocupada' WHERE id=$habitacion_id");
                }

                $conn->commit();
                $mensaje = "Reserva creada y pago simulado exitosamente. Monto: $" . number_format($monto, 2);
            } catch (Exception $e) {
                $conn->rollback();
                $mensaje = "Error: " . $e->getMessage();
            }
        }
    } elseif (isset($_POST['action']) && $_POST['action'] == 'edit') {
        $id            = (int)$_POST['id'];
        $fecha_ingreso = $_POST['fecha_ingreso'];
        $fecha_salida  = $_POST['fecha_salida'];

        if (strtotime($fecha_salida) <= strtotime($fecha_ingreso)) {
            $mensaje = "Error: La fecha de salida debe ser posterior a la de ingreso.";
        } else {
            $hab_id = $conn->query("SELECT r.habitacion_id FROM reservas r JOIN habitaciones h ON r.habitacion_id=h.id WHERE r.id=$id AND h.hospedaje_id=$hospedaje_id")->fetch_assoc()['habitacion_id'];
            $dias   = round((strtotime($fecha_salida) - strtotime($fecha_ingreso)) / 86400);
            $precio = $conn->query("SELECT precio_noche FROM habitaciones WHERE id=$hab_id")->fetch_assoc()['precio_noche'];
            $monto  = $dias * $precio;

            $stmt = $conn->prepare("UPDATE reservas SET fecha_ingreso=?, fecha_salida=?, monto_total=? WHERE id=?");
            $stmt->bind_param("ssdi", $fecha_ingreso, $fecha_salida, $monto, $id);
            if($stmt->execute()) {
                $conn->query("UPDATE pagos SET monto=$monto WHERE reserva_id=$id");
                $mensaje = "Reserva actualizada. Nuevo monto: $" . number_format($monto, 2);
            }
        }
    }
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM reservas WHERE id=$id AND empresa_id=$empresa_id");
    header("Location: reservas.php");
    exit;
}

$huespedes    = $conn->query("SELECT * FROM huespedes WHERE hospedaje_id=$hospedaje_id ORDER BY nombre");
$habitaciones = $conn->query("SELECT * FROM habitaciones WHERE hospedaje_id=$hospedaje_id AND estado='Disponible' ORDER BY numero");
$todas_hab    = $conn->query("SELECT * FROM habitaciones WHERE hospedaje_id=$hospedaje_id ORDER BY numero");

$reservas = $conn->query("
    SELECT r.*, CONCAT(hu.nombre,' ',hu.apellido) as huesped_nombre, h.numero as hab_numero
    FROM reservas r
    JOIN huespedes hu ON r.huesped_id = hu.id
    JOIN habitaciones h ON r.habitacion_id = h.id
    WHERE h.hospedaje_id = $hospedaje_id
    ORDER BY r.fecha_reserva DESC
");

$edit_data = null;
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $r = $conn->query("SELECT r.* FROM reservas r JOIN habitaciones h ON r.habitacion_id=h.id WHERE r.id=$eid AND h.hospedaje_id=$hospedaje_id");
    if($r && $r->num_rows > 0) $edit_data = $r->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reservas – <?php echo htmlspecialchars($hospedaje['nombre']); ?></title>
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
        <a href="huespedes.php">Huéspedes</a>
        <a href="reservas.php" class="active">Reservas</a>
    </nav>
    <div class="user-badge">
        <span class="role">Recepcionista</span>
        <?php echo htmlspecialchars($_SESSION['recepcion_nombre']); ?>
        <a href="recepcion_logout.php" class="btn btn-secondary" style="padding:0.25rem 0.75rem;font-size:0.75rem;margin-left:0.5rem;">Salir</a>
    </div>
</header>
<main class="container">

<div class="card">
    <h1 class="mb-4">Reservas – <?php echo htmlspecialchars($hospedaje['nombre']); ?></h1>

    <?php if($mensaje): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($mensaje); ?></div>
    <?php endif; ?>

    <div class="grid-3">
        <div class="card" style="box-shadow:none;border:1px solid var(--border);">
            <?php if($edit_data): ?>
                <h3>Editar Fechas</h3>
                <form method="POST">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" value="<?php echo $edit_data['id']; ?>">
                    <div class="form-group"><label>Fecha Ingreso</label><input type="date" name="fecha_ingreso" value="<?php echo $edit_data['fecha_ingreso']; ?>" required></div>
                    <div class="form-group"><label>Fecha Salida</label><input type="date" name="fecha_salida" value="<?php echo $edit_data['fecha_salida']; ?>" required></div>
                    <div style="display:flex;gap:1rem;">
                        <button type="submit" class="btn btn-primary">Actualizar</button>
                        <a href="reservas.php" class="btn btn-secondary">Cancelar</a>
                    </div>
                </form>
            <?php else: ?>
                <h3>Nueva Reserva</h3>
                <?php if($huespedes->num_rows == 0 || $habitaciones->num_rows == 0): ?>
                    <div class="alert alert-warning">
                        <?php if($huespedes->num_rows==0): ?>Registra al menos un Huésped.<?php endif; ?>
                        <?php if($habitaciones->num_rows==0): ?><br>No hay habitaciones Disponibles.<?php endif; ?>
                    </div>
                <?php else: ?>
                <form method="POST">
                    <input type="hidden" name="action" value="add">
                    <div class="form-group">
                        <label>Huésped</label>
                        <select name="huesped_id" required>
                            <?php while($h = $huespedes->fetch_assoc()): ?>
                                <option value="<?php echo $h['id']; ?>"><?php echo htmlspecialchars($h['nombre'].' '.$h['apellido']); ?> (CI: <?php echo $h['ci']; ?>)</option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Habitación</label>
                        <select name="habitacion_id" required>
                            <?php while($h = $habitaciones->fetch_assoc()): ?>
                                <option value="<?php echo $h['id']; ?>">Hab. <?php echo htmlspecialchars($h['numero']); ?> – $<?php echo $h['precio_noche']; ?>/noche</option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group"><label>Fecha de Ingreso</label><input type="date" name="fecha_ingreso" value="<?php echo date('Y-m-d'); ?>" required></div>
                    <div class="form-group"><label>Fecha de Salida</label><input type="date" name="fecha_salida" required></div>
                    <div class="alert alert-info" style="font-size:0.85rem; padding: 0.75rem; margin-bottom: 1rem; background:#e0e7ff; border:1px solid #c7d2fe; border-radius: var(--radius-md); color:#3730a3;">
                         El pago se simulará automáticamente como "<strong>Pagado</strong>".
                    </div>
                    <button type="submit" class="btn btn-primary" style="width:100%;">Registrar y Pagar</button>
                </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <div style="grid-column:span 2;">
            <div class="table-container">
                <table>
                    <thead><tr><th>Huésped</th><th>Hab.</th><th>Ingreso</th><th>Salida</th><th>Monto</th><th>Estado</th><th>Acciones</th></tr></thead>
                    <tbody>
                        <?php while($row = $reservas->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($row['huesped_nombre']); ?></strong></td>
                            <td>Hab. <?php echo htmlspecialchars($row['hab_numero']); ?></td>
                            <td><?php echo htmlspecialchars($row['fecha_ingreso']); ?></td>
                            <td><?php echo htmlspecialchars($row['fecha_salida']); ?></td>
                            <td><strong>$<?php echo number_format($row['monto_total'],2); ?></strong></td>
                            <td>
                                <span class="tag success"><?php echo htmlspecialchars($row['estado']); ?></span>
                                <span class="tag info" style="margin-top:3px;display:inline-block;">Pago Demo ✓</span>
                            </td>
                            <td>
                                <a href="?edit=<?php echo $row['id']; ?>" class="btn btn-secondary" style="padding:0.25rem 0.5rem;font-size:0.75rem;">Editar</a>
                                <a href="?delete=<?php echo $row['id']; ?>" class="btn btn-danger" style="padding:0.25rem 0.5rem;font-size:0.75rem;" onclick="return confirm('¿Cancelar reserva?');">Borrar</a>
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
