<?php
// api/metricas.php - Metricas del servidor y estado de servicios en JSON (requiere sesion iniciada)
require __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if (!usuario_actual()) { http_response_code(401); echo json_encode(['error' => 'sesion requerida']); exit; }
session_write_close();

$mem = leer_memoria(); $disco = leer_disco();
$servicios = [];
try {
    foreach (estado_servicios(conectar_bd()) as $s) $servicios[] = ['id' => (int)$s['id'], 'activo' => $s['activo']];
} catch (PDOException $ex) {}
echo json_encode([
    'cpu' => leer_cpu(), 'ram' => $mem['pct'] ?? null, 'ram_detalle' => $mem ? "{$mem['usada_gb']} de {$mem['total_gb']} GB" : '',
    'disco' => $disco['pct'] ?? null, 'carga' => leer_carga(), 'uptime' => leer_uptime(),
    'hora' => date('d/m/Y H:i:s'), 'servicios' => $servicios,
]);
