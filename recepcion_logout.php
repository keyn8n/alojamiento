<?php
session_start();
// Only destroy the recepcion session, keep the empresa session alive
unset($_SESSION['recepcion_auth']);
unset($_SESSION['recepcion_usuario_id']);
unset($_SESSION['recepcion_hospedaje_id']);
unset($_SESSION['recepcion_nombre']);
unset($_SESSION['hospedaje_id']);
unset($_SESSION['usuario_id_operativo']);
header("Location: hospedajes_list.php");
exit;
?>
