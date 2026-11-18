<?php
// api/metricas.php - Devuelve las metricas del servidor en formato JSON
require __DIR__ . '/../includes/funciones.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode([
    'cpu'    => leer_cpu(),
    'ram'    => leer_ram(),
    'disco'  => leer_disco(),
    'carga'  => leer_carga(),
    'uptime' => leer_uptime(),
    'hora'   => date('H:i:s'),
]);
