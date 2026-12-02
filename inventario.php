<?php
// inventario.php - Aplicacion propia: consulta, filtros y eliminacion de productos importados
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/plantilla.php';
requiere_login();
$bd = conectar_bd();

// Eliminar producto (solo administrador)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'eliminar') {
    verificar_csrf();
    exige_permiso('eliminar');
    $st = $bd->prepare('SELECT sku, nombre FROM productos WHERE id = ?');
    $st->execute([(int)($_POST['id'] ?? 0)]);
    if ($p = $st->fetch()) {
        $bd->prepare('DELETE FROM productos WHERE id = ?')->execute([(int)$_POST['id']]);
        flash("Producto {$p['sku']} - {$p['nombre']} eliminado de MariaDB.");
    } else {
        flash('El producto ya no existe.', 'error');
    }
    header('Location: inventario.php');
    exit;
}

// Filtros de busqueda
$q      = trim($_GET['q'] ?? '');
$cat    = (int)($_GET['categoria'] ?? 0);
$marca  = (int)($_GET['marca'] ?? 0);
$filtro = $_GET['filtro'] ?? '';
$orden  = ['nombre' => 'p.nombre', 'stock' => 'p.stock', 'precio' => 'p.precio_venta DESC', 'sku' => 'p.sku'][$_GET['orden'] ?? 'nombre'] ?? 'p.nombre';

$where = ['1 = 1']; $params = [];
if ($q !== '')  { $where[] = '(p.nombre LIKE ? OR p.sku LIKE ? OR p.modelo LIKE ?)'; array_push($params, "%$q%", "%$q%", "%$q%"); }
if ($cat)       { $where[] = 'p.categoria_id = ?'; $params[] = $cat; }
if ($marca)     { $where[] = 'p.marca_id = ?'; $params[] = $marca; }
if ($filtro === 'bajo')    $where[] = 'p.stock <= p.stock_minimo';
if ($filtro === 'agotado') $where[] = 'p.stock = 0';

$sql = 'SELECT p.*, c.nombre AS categoria, m.nombre AS marca FROM productos p
        JOIN categorias c ON c.id = p.categoria_id JOIN marcas m ON m.id = p.marca_id
        WHERE ' . implode(' AND ', $where) . " ORDER BY $orden";
$st = $bd->prepare($sql);
$st->execute($params);
$productos = $st->fetchAll();
$categorias = $bd->query('SELECT id, nombre FROM categorias ORDER BY nombre')->fetchAll();
$marcas = $bd->query('SELECT id, nombre FROM marcas ORDER BY nombre')->fetchAll();

encabezado('Inventario de productos', 'inventario');
?>
<form class="filtros" method="get">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="Buscar por nombre, SKU o modelo">
  <select name="categoria"><option value="0">Todas las categorías</option>
    <?php foreach ($categorias as $c): ?><option value="<?= $c['id'] ?>" <?= $cat == $c['id'] ? 'selected' : '' ?>><?= e($c['nombre']) ?></option><?php endforeach; ?></select>
  <select name="marca"><option value="0">Todas las marcas</option>
    <?php foreach ($marcas as $m): ?><option value="<?= $m['id'] ?>" <?= $marca == $m['id'] ? 'selected' : '' ?>><?= e($m['nombre']) ?></option><?php endforeach; ?></select>
  <select name="filtro">
    <option value="">Todo el stock</option>
    <option value="bajo" <?= $filtro === 'bajo' ? 'selected' : '' ?>>Stock bajo o agotado</option>
    <option value="agotado" <?= $filtro === 'agotado' ? 'selected' : '' ?>>Solo agotados</option></select>
  <select name="orden">
    <?php foreach (['nombre' => 'Ordenar: nombre', 'sku' => 'Ordenar: SKU', 'stock' => 'Ordenar: menor stock', 'precio' => 'Ordenar: mayor precio'] as $k => $t): ?>
      <option value="<?= $k ?>" <?= ($_GET['orden'] ?? '') === $k ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select>
  <button type="submit">Filtrar</button>
  <a href="inventario.php" class="boton gris">Limpiar</a>
  <?php if (puede('crear')): ?><a href="producto.php" class="boton verde">+ Nuevo producto</a><?php endif; ?>
</form>

<div class="panel">
  <p class="resumen"><?= count($productos) ?> producto(s) encontrados · <?= array_sum(array_column($productos, 'stock')) ?> unidades</p>
  <div class="tabla-desplazable">
  <table class="inventario">
    <tr><th>SKU</th><th>Producto</th><th>Categoría</th><th>Marca / modelo</th><th>Origen</th><th>P. compra</th><th>P. venta</th><th>Stock</th><th>Acciones</th></tr>
    <?php foreach ($productos as $p):
      $clase = $p['stock'] == 0 ? 'detenido' : ($p['stock'] <= $p['stock_minimo'] ? 'bajo' : 'operativo'); ?>
      <tr>
        <td><code><?= e($p['sku']) ?></code></td>
        <td><strong><?= e($p['nombre']) ?></strong><small><?= e($p['descripcion']) ?></small></td>
        <td><?= e($p['categoria']) ?></td>
        <td><?= e($p['marca']) ?><small><?= e($p['modelo']) ?></small></td>
        <td><?= e($p['pais_importacion']) ?></td>
        <td><?= dinero($p['precio_compra']) ?></td>
        <td><?= dinero($p['precio_venta']) ?></td>
        <td><span class="estado <?= $clase ?>"><?= (int)$p['stock'] ?></span><small>mín. <?= (int)$p['stock_minimo'] ?></small></td>
        <td class="acciones">
          <?php if (puede('movimiento')): ?><a href="movimiento.php?producto=<?= $p['id'] ?>" title="Registrar movimiento">&#8645;</a><?php endif; ?>
          <?php if (puede('editar')): ?><a href="producto.php?id=<?= $p['id'] ?>" title="Editar">&#9998;</a><?php endif; ?>
          <?php if (puede('eliminar')): ?>
            <form method="post" onsubmit="return confirm('¿Eliminar definitivamente <?= e($p['sku']) ?>? También se borrará su historial de movimientos.');">
              <?= campo_csrf() ?><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?= $p['id'] ?>">
              <button class="enlace rojo" title="Eliminar">&#128465;</button></form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$productos): ?><tr><td colspan="9">No hay productos que coincidan con la búsqueda.</td></tr><?php endif; ?>
  </table>
  </div>
</div>
<?php pie();
