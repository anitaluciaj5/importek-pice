<?php
// index.php - Dashboard: monitoreo real del servidor + indicadores del inventario de IMPORTEK
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/plantilla.php';
$u = requiere_login();
$bd = conectar_bd();

// Indicadores del negocio (consultas a MariaDB)
$kpi = $bd->query('SELECT COUNT(*) AS skus, COALESCE(SUM(stock),0) AS unidades,
        COALESCE(SUM(stock*precio_compra),0) AS valor_costo, COALESCE(SUM(stock*precio_venta),0) AS valor_venta,
        COALESCE(SUM(CASE WHEN stock = 0 THEN 1 ELSE 0 END),0) AS agotados,
        COALESCE(SUM(CASE WHEN stock > 0 AND stock <= stock_minimo THEN 1 ELSE 0 END),0) AS bajos
        FROM productos WHERE activo = 1')->fetch();
$por_categoria = $bd->query('SELECT c.nombre, COUNT(p.id) AS articulos, COALESCE(SUM(p.stock),0) AS unidades
        FROM categorias c LEFT JOIN productos p ON p.categoria_id = c.id AND p.activo = 1
        GROUP BY c.id, c.nombre ORDER BY unidades DESC')->fetchAll();
$por_marca = $bd->query('SELECT m.nombre, COUNT(p.id) AS articulos, COALESCE(SUM(p.stock),0) AS unidades
        FROM marcas m JOIN productos p ON p.marca_id = m.id AND p.activo = 1
        GROUP BY m.id, m.nombre ORDER BY unidades DESC LIMIT 6')->fetchAll();
$alertas = $bd->query('SELECT p.sku, p.nombre, m.nombre AS marca, p.stock, p.stock_minimo
        FROM productos p JOIN marcas m ON m.id = p.marca_id
        WHERE p.activo = 1 AND p.stock <= p.stock_minimo ORDER BY p.stock ASC, p.nombre')->fetchAll();
$movs = $bd->query('SELECT mv.fecha, mv.tipo, mv.cantidad, mv.usuario, p.nombre
        FROM movimientos mv JOIN productos p ON p.id = mv.producto_id ORDER BY mv.id DESC LIMIT 5')->fetchAll();
$ext = (int)$bd->query('SELECT COUNT(*) FROM extensiones')->fetchColumn();
$msj_nuevos = (int)$bd->query("SELECT COUNT(*) FROM mensajes_contacto WHERE estado = 'nuevo'")->fetchColumn();

$servicios = estado_servicios($bd);
$activos = count(array_filter($servicios, fn($s) => $s['activo']));
$cpu = leer_cpu(); $mem = leer_memoria(); $disco = leer_disco();
$git = info_git(__DIR__);
$max_cat = max(1, max(array_column($por_categoria, 'unidades') ?: [1]));

encabezado('Centro de operaciones', 'dashboard');
?>
<p class="subtitulo">Hola, <strong><?= e($u['nombre']) ?></strong>. Estado en tiempo real del servidor <strong><?= e(gethostname()) ?></strong> y del inventario de importación.</p>

<section class="tarjetas">
  <div class="kpi"><small>Servidor</small><strong class="verde">Activo</strong><span>Uptime <b id="v-uptime"><?= e(leer_uptime()) ?></b></span></div>
  <div class="kpi"><small>Servicios</small><strong id="v-servicios"><?= $activos ?> de <?= count($servicios) ?></strong><span>operativos</span></div>
  <div class="kpi"><small>CPU (<?= nucleos() ?> núcleos)</small><strong id="v-cpu"><?= e($cpu) ?> %</strong><div class="barra"><i id="b-cpu" style="width:<?= e($cpu) ?>%"></i></div></div>
  <div class="kpi"><small>Memoria RAM</small><strong id="v-ram"><?= e($mem['pct'] ?? 'N/D') ?> %</strong><span id="d-ram"><?= e($mem['usada_gb'] ?? '') ?> de <?= e($mem['total_gb'] ?? '') ?> GB</span><div class="barra"><i id="b-ram" style="width:<?= e($mem['pct'] ?? 0) ?>%"></i></div></div>
  <div class="kpi"><small>Almacenamiento</small><strong id="v-disco"><?= e($disco['pct'] ?? 'N/D') ?> %</strong><span><?= e($disco['usado_gb'] ?? '') ?> de <?= e($disco['total_gb'] ?? '') ?> GB</span><div class="barra"><i id="b-disco" style="width:<?= e($disco['pct'] ?? 0) ?>%"></i></div></div>
  <div class="kpi"><small>Carga promedio</small><strong id="v-carga"><?= e(leer_carga()) ?></strong><span>último minuto</span></div>
</section>

<section class="fila-2">
  <div class="panel">
    <div class="titulo-panel"><h2>Utilización de recursos</h2><span class="insignia verde">EN VIVO · 2 s</span></div>
    <canvas id="grafica" height="210"></canvas>
    <p class="leyenda"><i class="l-cpu"></i> CPU &nbsp; <i class="l-ram"></i> RAM &nbsp; <i class="l-disco"></i> Disco</p>
  </div>
  <div class="panel">
    <div class="titulo-panel"><h2>Estado de servicios</h2><span class="insignia gris">VERIFICACIÓN DE PUERTOS</span></div>
    <ul class="servicios" id="lista-servicios">
      <?php foreach ($servicios as $s): ?>
        <li data-id="<?= $s['id'] ?>"><div><strong><?= e($s['nombre']) ?></strong><small><?= e($s['descripcion']) ?> · puerto <?= e($s['puerto']) ?></small></div>
          <span class="estado <?= $s['activo'] ? 'operativo' : 'detenido' ?>"><?= $s['activo'] ? 'Operativo' : 'Detenido' ?></span></li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>

<h2 class="seccion">Inventario de tecnología importada</h2>
<section class="tarjetas">
  <div class="kpi"><small>Artículos (SKU)</small><strong><?= (int)$kpi['skus'] ?></strong><span>en catálogo activo</span></div>
  <div class="kpi"><small>Unidades en bodega</small><strong><?= (int)$kpi['unidades'] ?></strong><span>disponibles</span></div>
  <div class="kpi"><small>Valor a costo</small><strong><?= dinero($kpi['valor_costo']) ?></strong><span>inversión en stock</span></div>
  <div class="kpi"><small>Valor a precio de venta</small><strong><?= dinero($kpi['valor_venta']) ?></strong><span>margen <?= dinero($kpi['valor_venta'] - $kpi['valor_costo']) ?></span></div>
  <div class="kpi alerta"><small>Stock bajo</small><strong><?= (int)$kpi['bajos'] ?></strong><span>bajo el mínimo</span></div>
  <div class="kpi critico"><small>Agotados</small><strong><?= (int)$kpi['agotados'] ?></strong><span>sin unidades</span></div>
</section>

<section class="fila-2">
  <div class="panel">
    <h2>Unidades por categoría</h2>
    <?php foreach ($por_categoria as $c): ?>
      <div class="barra-cat"><span><?= e($c['nombre']) ?> <small>(<?= (int)$c['articulos'] ?> artículos)</small></span>
        <div><i style="width:<?= round(100 * $c['unidades'] / $max_cat) ?>%"></i></div><b><?= (int)$c['unidades'] ?></b></div>
    <?php endforeach; ?>
  </div>
  <div class="panel">
    <h2>Marcas con más unidades</h2>
    <table><tr><th>Marca</th><th>Artículos</th><th>Unidades</th></tr>
      <?php foreach ($por_marca as $m): ?><tr><td><?= e($m['nombre']) ?></td><td><?= (int)$m['articulos'] ?></td><td><?= (int)$m['unidades'] ?></td></tr><?php endforeach; ?>
    </table>
  </div>
</section>

<section class="fila-2">
  <div class="panel">
    <div class="titulo-panel"><h2>Alertas de reposición</h2><a class="boton chico" href="inventario.php?filtro=bajo">Ver en inventario</a></div>
    <table><tr><th>SKU</th><th>Producto</th><th>Stock</th><th>Mínimo</th></tr>
      <?php foreach ($alertas as $a): ?>
        <tr><td><?= e($a['sku']) ?></td><td><?= e($a['nombre']) ?> <small><?= e($a['marca']) ?></small></td>
          <td><span class="estado <?= $a['stock'] == 0 ? 'detenido' : 'bajo' ?>"><?= (int)$a['stock'] ?></span></td><td><?= (int)$a['stock_minimo'] ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$alertas): ?><tr><td colspan="4">Sin alertas: todo el inventario está sobre el mínimo.</td></tr><?php endif; ?>
    </table>
  </div>
  <div class="panel">
    <h2>Últimos movimientos de bodega</h2>
    <table><tr><th>Fecha</th><th>Tipo</th><th>Producto</th><th>Cant.</th><th>Usuario</th></tr>
      <?php foreach ($movs as $m): ?>
        <tr><td><?= e(date('d/m H:i', strtotime($m['fecha']))) ?></td><td><span class="tipo <?= e($m['tipo']) ?>"><?= e($m['tipo']) ?></span></td>
          <td><?= e($m['nombre']) ?></td><td><?= (int)$m['cantidad'] ?></td><td><?= e($m['usuario']) ?></td></tr>
      <?php endforeach; ?>
    </table>
  </div>
</section>

<section class="fila-3 cuatro">
  <div class="panel"><h2>Mensajes del sitio web</h2><p class="grande"><?= $msj_nuevos ?> sin atender</p><p>Solicitudes recibidas desde el formulario de Contacto de WordPress.</p><a class="boton chico" href="mensajes.php">Ver mensajes</a></div>
  <div class="panel"><h2>Telefonía IP</h2><p class="grande"><?= $ext ?> extensiones</p><p>Centrales Matriz (1xxx) y Sucursal-Bodega (2xxx) enlazadas por troncal SIP.</p><a class="boton chico" href="telefonia.php">Directorio corporativo</a></div>
  <div class="panel"><h2>Aplicación de inventario</h2><p class="grande"><?= (int)$kpi['skus'] ?> productos</p><p>Registro, consulta, edición, eliminación y movimientos de stock en MariaDB.</p><a class="boton chico" href="inventario.php">Abrir inventario</a></div>
  <div class="panel"><h2>Control de versiones</h2><p class="grande"><?= e($git['rama']) ?> · <?= e($git['commit']) ?></p><p><?= e($git['ultimo']) ?></p><p><small><?= (int)$git['total'] ?> commits registrados</small></p></div>
</section>
<?php pie();
