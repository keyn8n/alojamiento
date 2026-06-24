<?php
$conn = new mysqli('localhost', 'root', '');
$conn->query('DROP DATABASE IF EXISTS alojamiento');
echo "Database dropped.";
?>
