<?php
// telefonia.php - Directorio corporativo y estado de las centrales Issabel/Asterisk
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/plantilla.php';
requiere_login();
$bd = conectar_bd();
$extensiones = $bd->query('SELECT * FROM extensiones ORDER BY CAST(extension AS UNSIGNED)')->fetchAll();

// Estado de cada central: se comprueba su interfaz web (puerto 443) por TCP
$centrales = [];
foreach ($extensiones as $x) {
    if (!isset($centrales[$x['central']])) {
        $ip = $x['ip_central'];
        $centrales[$x['central']] = ['ip' => $ip, 'activa' => filter_var($ip, FILTER_VALIDATE_IP) ? (puerto_abierto($ip, 443) || puerto_abierto($ip, 80)) : null, 'ext' => 0];
    }
    $centrales[$x['central']]['ext']++;
}
encabezado('Telefonía IP', 'telefonia');
?>
<section class="tarjetas">
  <?php foreach ($centrales as $nombre => $c): ?>
    <div class="kpi"><small><?= e($nombre) ?></small>
      <strong class="<?= $c['activa'] ? 'verde' : 'rojo' ?>"><?= $c['activa'] === null ? 'Sin IP' : ($c['activa'] ? 'En línea' : 'Sin respuesta') ?></strong>
      <span><?= e($c['ip']) ?> · <?= $c['ext'] ?> extensiones</span></div>
  <?php endforeach; ?>
  <div class="kpi"><small>Protocolos</small><strong>SIP / RTP</strong><span>Señalización SIP UDP 5066 · Voz RTP UDP 10000-20000</span></div>
</section>
<div class="panel">
  <div class="titulo-panel"><h2>Directorio corporativo</h2><span class="insignia gris">DESDE MARIADB</span></div>
  <table><tr><th>Extensión</th><th>Nombre</th><th>Departamento</th><th>Central</th><th>IP central</th></tr>
    <?php foreach ($extensiones as $x): ?>
      <tr><td><strong class="ext"><?= e($x['extension']) ?></strong></td><td><?= e($x['nombre']) ?></td><td><?= e($x['departamento']) ?></td><td><?= e($x['central']) ?></td><td><?= e($x['ip_central']) ?></td></tr>
    <?php endforeach; ?>
  </table>
  <p class="nota">Marcación: extensiones 1xxx en la central Matriz y 2xxx en la Sucursal-Bodega. Las llamadas entre centrales pasan por la troncal SIP. Número principal 500 (IVR): marque 1 Ventas, 2 Soporte y garantías, 3 Bodega o 0 Gerencia, con música de espera mientras se transfiere.</p>
</div>
<?php pie();
