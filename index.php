<?php
// index.php - Dashboard PICE (Centro de Operaciones NOVATECH)
require __DIR__ . '/includes/funciones.php';
require __DIR__ . '/config/db.php';

$mensaje = ''; $tipo_mensaje = '';
$bd_ok = false; $servicios = []; $registros = [];
const MAX_OBSERVACION = 100;
$largo = function ($t) { return function_exists('mb_strlen') ? mb_strlen($t, 'UTF-8') : strlen($t); };

try {
    $bd = conectar_bd();
    $bd_ok = true;
} catch (PDOException $ex) {
    $mensaje = 'No se pudo conectar a MariaDB (pice_db). Verifique el servicio mariadb y las credenciales de config/db.php.';
    $tipo_mensaje = 'error';
}

// Funcionalidad dinamica: guardar un registro de monitoreo (MEJORA: validacion y mensajes claros)
if ($bd_ok && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'guardar_registro') {
    $observacion = trim($_POST['observacion'] ?? '');
    if ($observacion === '') {
        $mensaje = 'No se guardó: la observación es obligatoria.';
        $tipo_mensaje = 'error';
    } elseif ($largo($observacion) > MAX_OBSERVACION) {
        $mensaje = 'No se guardó: la observación tiene ' . $largo($observacion) . ' caracteres y el máximo es ' . MAX_OBSERVACION . '.';
        $tipo_mensaje = 'error';
    } else {
        try {
            $sql = 'INSERT INTO registros_monitoreo (cpu, ram, disco, carga, observacion) VALUES (?, ?, ?, ?, ?)';
            $bd->prepare($sql)->execute([leer_cpu(), leer_ram(), leer_disco(), leer_carga(), $observacion]);
            header('Location: index.php?guardado=1#base-datos');
            exit;
        } catch (PDOException $ex) {
            $mensaje = 'MariaDB rechazó el registro: ' . $ex->getMessage();
            $tipo_mensaje = 'error';
        }
    }
} elseif (isset($_GET['guardado'])) {
    $mensaje = 'Registro de monitoreo guardado en MariaDB.';
    $tipo_mensaje = 'ok';
}

if ($bd_ok) {
    try {
        $servicios = $bd->query('SELECT nombre, descripcion, puerto, estado FROM servicios ORDER BY id')->fetchAll();
        $registros = $bd->query('SELECT id, fecha, cpu, ram, disco, carga, observacion FROM registros_monitoreo ORDER BY id DESC LIMIT 10')->fetchAll();
    } catch (PDOException $ex) {
        $mensaje = 'Error al consultar las tablas de pice_db: ' . $ex->getMessage();
        $tipo_mensaje = 'error';
    }
}

$cpu = leer_cpu(); $ram = leer_ram(); $disco = leer_disco(); $carga = leer_carga();
$git = info_git(__DIR__);
$ultimo = $git['commits'][0]['hash'] ?? 'N/D';
$ip = $_SERVER['SERVER_ADDR'] ?? 'N/D';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Centro de Operaciones | Portal Empresarial</title>
  <link rel="stylesheet" href="css/estilos.css?v=2">
</head>
<body>
<aside class="menu-lateral">
  <div class="marca">
    <span class="logo">N</span>
    <div><strong>NOVATECH</strong><small>Portal Empresarial</small></div>
  </div>
  <p class="grupo-menu">PRINCIPAL</p>
  <nav>
    <a href="#dashboard" class="activo-menu">&#9636; Dashboard</a>
    <a href="#servidor">&#9679; Servidor</a>
    <a href="#red">&#9881; Red</a>
    <a href="#base-datos">&#9776; Base de datos</a>
    <a href="#git">&#8984; Git</a>
  </nav>
  <p class="grupo-menu">MÓDULOS FUTUROS</p>
  <nav class="futuros">
    <span>Docker <em>Próximamente</em></span>
    <span>IoT <em>Próximamente</em></span>
    <span>Asterisk <em>Próximamente</em></span>
  </nav>
  <a class="volver" href="/">&larr; Volver a WordPress</a>
  <div class="pie-menu"><strong>PAE 3 - Dashboard PICE</strong><small>Comunicaciones Avanzadas</small></div>
</aside>

<main class="contenido">
  <section id="dashboard">
    <p class="etiqueta">MONITOREO</p>
    <h1>Estado del sistema</h1>
    <p class="subtitulo">Estado y rendimiento del servidor Rocky Linux.</p>
    <div class="indicadores">
      <div class="indicador"><h3>CPU</h3><p class="valor" id="v-cpu"><?= e($cpu) ?>%</p><small>Procesamiento</small><div class="barra"><span id="b-cpu" style="width:<?= e($cpu) ?>%"></span></div></div>
      <div class="indicador"><h3>Memoria RAM</h3><p class="valor" id="v-ram"><?= e($ram) ?>%</p><small>Memoria utilizada</small><div class="barra"><span id="b-ram" style="width:<?= e($ram) ?>%"></span></div></div>
      <div class="indicador"><h3>Disco</h3><p class="valor" id="v-disco"><?= e($disco) ?>%</p><small>Almacenamiento</small><div class="barra"><span id="b-disco" style="width:<?= e($disco) ?>%"></span></div></div>
      <div class="indicador"><h3>Carga</h3><p class="valor" id="v-carga"><?= e($carga) ?></p><small>Último minuto</small></div>
    </div>
  </section>

  <section class="panel">
    <div class="cabecera-panel">
      <div><p class="etiqueta">HISTORIAL EN TIEMPO REAL</p><h2>Rendimiento del servidor</h2></div>
      <span class="insignia verde">ACTUALIZACIÓN: 1 SEGUNDO</span>
    </div>
    <div class="graficas">
      <div class="grafica"><h4>CPU <span id="g-cpu"><?= e($cpu) ?>%</span></h4><canvas id="c-cpu"></canvas><small>Últimos 30 segundos</small></div>
      <div class="grafica"><h4>MEMORIA RAM <span id="g-ram"><?= e($ram) ?>%</span></h4><canvas id="c-ram"></canvas><small>Últimos 30 segundos</small></div>
      <div class="grafica"><h4>DISCO <span id="g-disco"><?= e($disco) ?>%</span></h4><canvas id="c-disco"></canvas><small>Estado actual</small></div>
    </div>
  </section>

  <div class="dos-columnas" id="servidor">
    <section class="panel">
      <div class="cabecera-panel">
        <div><p class="etiqueta">SERVICIOS</p><h2>Servicios del servidor</h2></div>
        <span class="insignia verde">DESDE MARIADB</span>
      </div>
      <?php foreach ($servicios as $s): ?>
        <div class="fila">
          <div><strong><?= e($s['nombre']) ?></strong><small><?= e($s['descripcion']) ?><?= $s['puerto'] ? ' · puerto ' . e($s['puerto']) : '' ?></small></div>
          <span class="estado <?= strtolower(e($s['estado'])) ?>">&#9679; <?= e($s['estado']) ?></span>
        </div>
      <?php endforeach; ?>
    </section>
    <section class="panel">
      <p class="etiqueta">INFORMACIÓN DEL SERVIDOR</p>
      <h2>Datos del sistema</h2>
      <div class="fila"><span>Hostname</span><strong><?= e(gethostname()) ?></strong></div>
      <div class="fila"><span>Dirección IP</span><strong><?= e($ip) ?></strong></div>
      <div class="fila"><span>Sistema operativo</span><strong>Rocky Linux 8.10</strong></div>
      <div class="fila"><span>Versión de PHP</span><strong><?= e(PHP_VERSION) ?></strong></div>
      <div class="fila"><span>Uptime</span><strong id="v-uptime"><?= e(leer_uptime()) ?></strong></div>
      <div class="fila"><span>Hora</span><strong id="v-hora"><?= date('H:i:s') ?></strong></div>
    </section>
  </div>

  <section class="panel" id="red">
    <p class="etiqueta">RED</p>
    <h2>Interfaces de red</h2>
    <table>
      <tr><th>Interfaz</th><th>Datos recibidos (RX)</th><th>Datos enviados (TX)</th></tr>
      <?php foreach (leer_red() as $i): ?>
        <tr><td><?= e($i['nombre']) ?></td><td><?= formato_bytes($i['rx']) ?></td><td><?= formato_bytes($i['tx']) ?></td></tr>
      <?php endforeach; ?>
    </table>
  </section>

  <section class="panel" id="base-datos">
    <div class="cabecera-panel">
      <div><p class="etiqueta">BASE DE DATOS</p><h2>MariaDB · pice_db</h2></div>
      <span class="insignia <?= $bd_ok ? 'verde' : 'roja' ?>"><?= $bd_ok ? 'CONECTADO' : 'SIN CONEXIÓN' ?></span>
    </div>
    <?php if ($mensaje): ?><p class="mensaje <?= $tipo_mensaje ?>"><?= e($mensaje) ?></p><?php endif; ?>
    <form method="post" action="index.php#base-datos" class="formulario">
      <input type="hidden" name="accion" value="guardar_registro">
      <input type="text" name="observacion" value="<?= e($_POST['observacion'] ?? '') ?>" placeholder="Observación del registro (máx. 100 caracteres)">
      <button type="submit">Guardar registro de monitoreo</button>
    </form>
    <h3>Últimos registros de la tabla registros_monitoreo</h3>
    <table>
      <tr><th>ID</th><th>Fecha</th><th>CPU %</th><th>RAM %</th><th>Disco %</th><th>Carga</th><th>Observación</th></tr>
      <?php foreach ($registros as $r): ?>
        <tr><td><?= e($r['id']) ?></td><td><?= e($r['fecha']) ?></td><td><?= e($r['cpu']) ?></td><td><?= e($r['ram']) ?></td><td><?= e($r['disco']) ?></td><td><?= e($r['carga']) ?></td><td><?= e($r['observacion']) ?></td></tr>
      <?php endforeach; ?>
    </table>
  </section>

  <section class="panel borde-naranja" id="git">
    <div class="cabecera-panel">
      <div><p class="etiqueta">CONTROL DE VERSIONES</p><h2>Git</h2></div>
      <span class="insignia naranja">ACTIVO</span>
    </div>
    <div class="datos-git">
      <div><small>Rama actual</small><strong><?= e($git['rama']) ?></strong></div>
      <div><small>Último commit</small><strong><?= e($ultimo) ?></strong></div>
      <div><small>Ramas</small><strong><?= e(implode(', ', $git['ramas'])) ?></strong></div>
      <div><small>Directorio</small><strong><?= e(__DIR__) ?></strong></div>
    </div>
    <h3>Historial del proyecto</h3>
    <?php foreach ($git['commits'] as $c): ?>
      <div class="commit"><span class="punto"></span><div><strong><?= e($c['mensaje']) ?></strong><small><?= e($c['hash']) ?> · Rama <?= e($c['rama']) ?> · <?= e($c['fecha']) ?></small></div></div>
    <?php endforeach; ?>
  </section>

  <div class="dos-columnas">
    <section class="panel">
      <p class="etiqueta">PLATAFORMA</p>
      <h2>Módulos</h2>
      <div class="fila"><div><strong>Dashboard</strong><small>Monitoreo del sistema</small></div><span class="estado activo">Activo</span></div>
      <div class="fila"><div><strong>Docker</strong><small>Contenedores</small></div><span class="estado proximamente">Próximamente</span></div>
      <div class="fila"><div><strong>IoT</strong><small>Sensores y telemetría</small></div><span class="estado proximamente">Próximamente</span></div>
      <div class="fila"><div><strong>Asterisk</strong><small>Telefonía IP</small></div><span class="estado proximamente">Próximamente</span></div>
    </section>
    <section class="panel">
      <p class="etiqueta">INFORMACIÓN</p>
      <h2>Portal Empresarial</h2>
      <div class="fila"><span>Servidor</span><strong>Rocky Linux 8.10</strong></div>
      <div class="fila"><span>Dirección IP</span><strong><?= e($ip) ?></strong></div>
      <div class="fila"><span>Ruta del proyecto</span><strong><?= e(__DIR__) ?>/</strong></div>
      <div class="fila"><span>Web Server</span><strong>Apache HTTP Server</strong></div>
      <div class="fila"><span>Base de datos</span><strong>MariaDB</strong></div>
      <div class="fila"><span>Control de versiones</span><strong>Git</strong></div>
    </section>
  </div>
  <footer>Portal Empresarial · NOVATECH Solutions · Laboratorio de Comunicaciones Avanzadas</footer>
</main>
<script src="js/app.js?v=2"></script>
</body>
</html>
