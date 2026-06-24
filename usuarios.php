<?php
require_once 'config.php';

// Solo el admin puede gestionar usuarios
if(!isset($_SESSION['usuario_id']) || !isset($_SESSION['admin_auth'])) {
    header("Location: index.php");
    exit;
}

$empresa_id = $_SESSION['empresa_id'];
$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if(isset($_POST['action']) && $_POST['action'] == 'add') {
        $nombre       = $_POST['nombre'];
        $email        = $_POST['email'];
        $password     = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $hospedaje_id = (int)$_POST['hospedaje_id'];
        $rol          = 'Recepcionista';

        $stmt = $conn->prepare("INSERT INTO usuario (empresa_id, hospedaje_id, nombre, email, password, rol) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iissss", $empresa_id, $hospedaje_id, $nombre, $email, $password, $rol);
        
        if($stmt->execute()) {
            $mensaje = "Usuario creado exitosamente y asignado al hospedaje.";
        } else {
            $mensaje = "Error al crear usuario (el correo ya puede estar registrado): " . $conn->error;
        }
    } elseif(isset($_POST['action']) && $_POST['action'] == 'delete') {
        $id = (int)$_POST['id'];
        $conn->query("DELETE FROM usuario WHERE id=$id AND empresa_id=$empresa_id");
        $mensaje = "Usuario eliminado.";
    }
}

$usuarios = $conn->query("
    SELECT u.*, h.nombre as hospedaje_nombre 
    FROM usuario u 
    LEFT JOIN hospedaje h ON u.hospedaje_id = h.id 
    WHERE u.empresa_id = $empresa_id 
    ORDER BY u.fecha_registro DESC
");

$hospedajes = $conn->query("SELECT * FROM hospedaje WHERE empresa_id = $empresa_id ORDER BY nombre");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Usuarios – Administración</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header>
    <a href="administracion.php" class="logo">Administración Global</a>
    <nav>
        <a href="administracion.php">Dashboard</a>
        <a href="hospedajes.php">Hospedajes</a>
        <a href="usuarios.php" class="active">Usuarios</a>
    </nav>
    <div class="user-badge">
        <span class="role">Admin</span>
        <a href="index.php" class="btn btn-secondary" style="padding:0.25rem 0.75rem;font-size:0.75rem;margin-left:0.5rem;">Salir al Portal</a>
    </div>
</header>
<main class="container">

<div class="card">
    <h1 class="mb-4">Gestión de Usuarios</h1>

    <?php if($mensaje): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($mensaje); ?></div>
    <?php endif; ?>

    <?php if($hospedajes->num_rows == 0): ?>
        <div class="alert alert-warning">
            Primero debes crear al menos un Hospedaje antes de poder crear usuarios.
            <a href="hospedajes.php" class="btn btn-primary" style="margin-left:1rem;">Crear Hospedaje</a>
        </div>
    <?php else: ?>
    <div class="grid-3">
        <div class="card" style="box-shadow:none;border:1px solid var(--border);">
            <h3>Nuevo Recepcionista</h3>
            <form method="POST" action="">
                <input type="hidden" name="action" value="add">
                <div class="form-group">
                    <label>Nombre Completo</label>
                    <input type="text" name="nombre" required>
                </div>
                <div class="form-group">
                    <label>Hospedaje Asignado</label>
                    <select name="hospedaje_id" required>
                        <?php while($h = $hospedajes->fetch_assoc()): ?>
                            <option value="<?php echo $h['id']; ?>"><?php echo htmlspecialchars($h['nombre']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Correo Electrónico (será la clave de acceso)</label>
                    <input type="email" name="email" required>
                </div>
                <div class="form-group">
                    <label>Contraseña</label>
                    <input type="password" name="password" required>
                    <small class="text-muted" style="display:block;margin-top:0.4rem;">El recepcionista usará este correo y contraseña para ingresar al hospedaje.</small>
                </div>
                <button type="submit" class="btn btn-primary">Crear Usuario</button>
            </form>
        </div>

        <div style="grid-column: span 2;">
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Email (Acceso)</th>
                            <th>Hospedaje Asignado</th>
                            <th>Fecha Registro</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($u = $usuarios->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($u['nombre']); ?></strong></td>
                            <td><?php echo htmlspecialchars($u['email']); ?></td>
                            <td>
                                <?php if($u['hospedaje_nombre']): ?>
                                    <span class="tag success"><?php echo htmlspecialchars($u['hospedaje_nombre']); ?></span>
                                <?php else: ?>
                                    <span class="tag info">Sin asignar</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($u['fecha_registro']); ?></td>
                            <td>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('¿Eliminar este usuario?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $u['id']; ?>">
                                    <button type="submit" class="btn btn-danger" style="padding:0.25rem 0.5rem;font-size:0.75rem;">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

</main>
</body>
</html>
