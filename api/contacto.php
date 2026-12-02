<?php
// api/contacto.php - Recibe el formulario de Contacto del sitio WordPress y lo guarda en MariaDB (endpoint publico)
require __DIR__ . '/../includes/funciones.php';
require __DIR__ . '/../config/db.php';

$volver = $_POST['volver'] ?? '/';
if (!preg_match('#^/[A-Za-z0-9/_\-\?=&.]*$#', $volver)) $volver = '/';
function regresar(string $volver, string $resultado): void {
    header('Location: ' . $volver . (str_contains($volver, '?') ? '&' : '?') . 'contacto=' . $resultado . '#formulario');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') regresar($volver, 'error');

// Solo se aceptan envios desde el propio servidor (cabecera Origin/Referer)
$origen = parse_url($_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? '', PHP_URL_HOST);
if ($origen !== ($_SERVER['SERVER_NAME'] ?? '') && $origen !== ($_SERVER['SERVER_ADDR'] ?? '')) regresar($volver, 'error');
if (!empty($_POST['sitio_web'])) regresar($volver, 'ok');   // campo trampa anti-spam: los bots lo llenan

$d = [
    'nombre'   => trim($_POST['nombre'] ?? ''),
    'correo'   => trim($_POST['correo'] ?? ''),
    'telefono' => preg_replace('/[^0-9+ ]/', '', $_POST['telefono'] ?? ''),
    'interes'  => $_POST['interes'] ?? '',
    'mensaje'  => trim($_POST['mensaje'] ?? ''),
];
$intereses = ['Celulares', 'Accesorios', 'Gadgets', 'Venta corporativa', 'Soporte y garantia', 'Importacion bajo pedido'];
$valido = mb_strlen($d['nombre']) >= 3 && mb_strlen($d['nombre']) <= 80
    && filter_var($d['correo'], FILTER_VALIDATE_EMAIL) && mb_strlen($d['correo']) <= 120
    && strlen($d['telefono']) <= 20 && in_array($d['interes'], $intereses, true)
    && mb_strlen($d['mensaje']) >= 10 && mb_strlen($d['mensaje']) <= 1000;
if (!$valido) regresar($volver, 'invalido');

try {
    $bd = conectar_bd();
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'desconocida';
    $st = $bd->prepare('SELECT COUNT(*) FROM mensajes_contacto WHERE ip = ? AND fecha > (NOW() - INTERVAL 10 MINUTE)');
    $st->execute([$ip]);
    if ($st->fetchColumn() >= 5) regresar($volver, 'limite');   // maximo 5 mensajes cada 10 minutos por IP
    $bd->prepare('INSERT INTO mensajes_contacto (nombre, correo, telefono, interes, mensaje, ip) VALUES (?, ?, ?, ?, ?, ?)')
       ->execute([$d['nombre'], $d['correo'], $d['telefono'], $d['interes'], $d['mensaje'], $ip]);
    regresar($volver, 'ok');
} catch (PDOException $ex) {
    regresar($volver, 'error');
}
