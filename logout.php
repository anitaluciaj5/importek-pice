<?php
// logout.php - Cierre de sesion
require __DIR__ . '/includes/auth.php';
if ($u = usuario_actual()) {
    try { registrar_acceso(conectar_bd(), $u['usuario'], 'logout'); } catch (PDOException $ex) {}
}
$_SESSION = [];
session_destroy();
header('Location: login.php?salida=1');
