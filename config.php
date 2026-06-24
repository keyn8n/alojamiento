<?php
session_start();

$host = "localhost";
$user = "root";
$password = "";
$dbname = "alojamiento";

// Create connection
$conn = new mysqli($host, $user, $password);

// Check connection
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

// Descomentar temporalmente si se necesita borrar la bd antigua
// $conn->query("DROP DATABASE IF EXISTS $dbname");

// Create database if not exists
$sql = "CREATE DATABASE IF NOT EXISTS $dbname";
if ($conn->query($sql) === TRUE) {
    $conn->select_db($dbname);
    
    // Create tables
    $conn->query("CREATE TABLE IF NOT EXISTS planes(
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(50),
        precio_mensual DECIMAL(10,2),
        max_hospedajes INT,
        max_habitaciones INT
    )");

    // Insert default plans
    $conn->query("INSERT IGNORE INTO planes (id, nombre, precio_mensual, max_hospedajes, max_habitaciones) VALUES
        (1, 'Básico', 10.00, 1, 10),
        (2, 'Intermedio', 30.00, 3, 50),
        (3, 'Avanzado', 80.00, 8, 200)
    ");

    $conn->query("CREATE TABLE IF NOT EXISTS empresa(
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(100),
        nit VARCHAR(20),
        email_contacto VARCHAR(100),
        telefono VARCHAR(20),
        admin_password VARCHAR(255) NULL,
        fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        estado VARCHAR(20) DEFAULT 'Activo'
    )");

    $conn->query("CREATE TABLE IF NOT EXISTS suscripciones(
        id INT AUTO_INCREMENT PRIMARY KEY,
        empresa_id INT,
        plan_id INT,
        fecha_inicio DATE,
        fecha_fin DATE,
        estado VARCHAR(20),
        FOREIGN KEY(empresa_id) REFERENCES empresa(id) ON DELETE CASCADE,
        FOREIGN KEY(plan_id) REFERENCES planes(id) ON DELETE CASCADE
    )");

    $conn->query("CREATE TABLE IF NOT EXISTS hospedaje(
        id INT AUTO_INCREMENT PRIMARY KEY,
        empresa_id INT,
        nombre VARCHAR(100),
        tipo VARCHAR(50),
        ciudad VARCHAR(50),
        direccion VARCHAR(255),
        telefono VARCHAR(20),
        estado VARCHAR(20) DEFAULT 'Activo',
        fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY(empresa_id) REFERENCES empresa(id) ON DELETE CASCADE
    )");

    $conn->query("CREATE TABLE IF NOT EXISTS usuario(
        id INT AUTO_INCREMENT PRIMARY KEY,
        empresa_id INT,
        hospedaje_id INT NULL,
        nombre VARCHAR(100),
        email VARCHAR(100) UNIQUE,
        password VARCHAR(255),
        rol VARCHAR(30),
        fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY(empresa_id) REFERENCES empresa(id) ON DELETE CASCADE,
        FOREIGN KEY(hospedaje_id) REFERENCES hospedaje(id) ON DELETE CASCADE
    )");

    $conn->query("CREATE TABLE IF NOT EXISTS tipos_habitaciones(
        id INT AUTO_INCREMENT PRIMARY KEY,
        empresa_id INT,
        hospedaje_id INT,
        nombre VARCHAR(50),
        capacidad INT,
        descripcion TEXT,
        FOREIGN KEY(empresa_id) REFERENCES empresa(id) ON DELETE CASCADE,
        FOREIGN KEY(hospedaje_id) REFERENCES hospedaje(id) ON DELETE CASCADE
    )");

    $conn->query("CREATE TABLE IF NOT EXISTS habitaciones(
        id INT AUTO_INCREMENT PRIMARY KEY,
        empresa_id INT,
        hospedaje_id INT,
        tipo_id INT,
        numero VARCHAR(10),
        precio_noche DECIMAL(10,2),
        estado VARCHAR(20) DEFAULT 'Disponible',
        FOREIGN KEY(empresa_id) REFERENCES empresa(id) ON DELETE CASCADE,
        FOREIGN KEY(hospedaje_id) REFERENCES hospedaje(id) ON DELETE CASCADE,
        FOREIGN KEY(tipo_id) REFERENCES tipos_habitaciones(id) ON DELETE CASCADE
    )");

    $conn->query("CREATE TABLE IF NOT EXISTS huespedes(
        id INT AUTO_INCREMENT PRIMARY KEY,
        empresa_id INT,
        hospedaje_id INT NULL,
        ci VARCHAR(20),
        nombre VARCHAR(50),
        apellido VARCHAR(50),
        telefono VARCHAR(20),
        email VARCHAR(100),
        FOREIGN KEY(empresa_id) REFERENCES empresa(id) ON DELETE CASCADE,
        FOREIGN KEY(hospedaje_id) REFERENCES hospedaje(id) ON DELETE CASCADE
    )");

    $conn->query("CREATE TABLE IF NOT EXISTS reservas(
        id INT AUTO_INCREMENT PRIMARY KEY,
        empresa_id INT,
        huesped_id INT,
        habitacion_id INT,
        usuario_id INT,
        fecha_ingreso DATE,
        fecha_salida DATE,
        monto_total DECIMAL(10,2),
        estado VARCHAR(20) DEFAULT 'Pendiente',
        fecha_reserva TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY(empresa_id) REFERENCES empresa(id) ON DELETE CASCADE,
        FOREIGN KEY(huesped_id) REFERENCES huespedes(id) ON DELETE CASCADE,
        FOREIGN KEY(habitacion_id) REFERENCES habitaciones(id) ON DELETE CASCADE,
        FOREIGN KEY(usuario_id) REFERENCES usuario(id) ON DELETE CASCADE
    )");

    $conn->query("CREATE TABLE IF NOT EXISTS pagos(
        id INT AUTO_INCREMENT PRIMARY KEY,
        empresa_id INT,
        reserva_id INT,
        usuario_id INT,
        monto DECIMAL(10,2),
        metodo VARCHAR(30),
        estado VARCHAR(20),
        fecha_pago TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY(empresa_id) REFERENCES empresa(id) ON DELETE CASCADE,
        FOREIGN KEY(reserva_id) REFERENCES reservas(id) ON DELETE CASCADE,
        FOREIGN KEY(usuario_id) REFERENCES usuario(id) ON DELETE CASCADE
    )");

} else {
    die("Error creando base de datos: " . $conn->error);
}

// Funciones de utilidad
function check_login() {
    if(!isset($_SESSION['usuario_id'])) {
        header("Location: login.php");
        exit;
    }
}

function check_dueno() {
    if(!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Dueño') {
        echo "Acceso denegado.";
        exit;
    }
}
?>
