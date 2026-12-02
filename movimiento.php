<?php
// movimiento.php - Entradas (importaciones) y salidas (ventas) de stock con transaccion en MariaDB
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/plantilla.php';
$u = requiere_login();
$bd = conectar_bd();
$errores = [];
$datos = ['producto_id' => (int)($_GET['producto'] ?? 0), 'tipo' => 'salida', 'cantidad' => '', 'motivo' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    exige_permiso('movimiento');
    $datos = ['producto_id' => (int)($_POST['producto_id'] ?? 0), 'tipo' => $_POST['tipo'] ?? '',
              'cantidad' => trim($_POST['cantidad'] ?? ''), 'motivo' => trim($_POST['motivo'] ?? '')];
    if (!in_array($datos['tipo'], ['entrada', 'salida'], true)) $errores[] = 'Tipo de movimiento no válido.';
    if ($u['rol'] === 'ventas' && $datos['tipo'] === 'entrada') $errores[] = 'El rol ventas solo puede registrar salidas.';
    $cantidad = filter_var($datos['cantidad'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10000]]);
    if ($cantidad === false) $errores[] = 'La cantidad debe ser un entero entre 1 y 10000.';
    if (mb_strlen($datos['motivo']) < 3 || mb_strlen($datos['motivo']) > 120) $errores[] = 'El motivo debe tener entre 3 y 120 caracteres.';

    if (!$errores) {
        $bd->beginTransaction();
        $st = $bd->prepare('SELECT sku, nombre, stock FROM productos WHERE id = ? FOR UPDATE');
        $st->execute([$datos['producto_id']]);
        $p = $st->fetch();
        if (!$p) {
            $errores[] = 'Seleccione un producto existente.';
        } elseif ($datos['tipo'] === 'salida' && $cantidad > $p['stock']) {
            $errores[] = "Stock insuficiente: {$p['sku']} solo tiene {$p['stock']} unidad(es).";
        }
        if ($errores) {
            $bd->rollBack();
        } else {
            $delta = $datos['tipo'] === 'entrada' ? $cantidad : -$cantidad;
            $bd->prepare('UPDATE productos SET stock = stock + ? WHERE id = ?')->execute([$delta, $datos['producto_id']]);
            $bd->prepare('INSERT INTO movimientos (producto_id, tipo, cantidad, motivo, usuario) VALUES (?, ?, ?, ?, ?)')
               ->execute([$datos['producto_id'], $datos['tipo'], $cantidad, $datos['motivo'], $u['usuario']]);
            $bd->commit();
            flash(ucfirst($datos['tipo']) . " de $cantidad unidad(es) de {$p['sku']} registrada. Stock actual: " . ($p['stock'] + $delta) . '.');
            header('Location: movimiento.php');
            exit;
        }
    }
}

$productos = $bd->query('SELECT id, sku, nombre, stock FROM productos WHERE activo = 1 ORDER BY nombre')->fetchAll();
$historial = $bd->query('SELECT mv.*, p.sku, p.nombre FROM movimientos mv JOIN productos p ON p.id = mv.producto_id ORDER BY mv.id DESC LIMIT 15')->fetchAll();

encabezado('Movimientos de bodega', 'movimiento');
?>
<?php if ($errores): ?><p class="mensaje error">No se registró: <?= e(implode(' ', $errores)) ?></p><?php endif; ?>
<?php if (puede('movimiento')): ?>
<form method="post" class="panel formulario-movimiento">
  <?= campo_csrf() ?>
  <label class="ancho">Producto<select name="producto_id">
    <?php foreach ($productos as $p): ?><option value="<?= $p['id'] ?>" <?= $datos['producto_id'] == $p['id'] ? 'selected' : '' ?>><?= e("{$p['sku']} · {$p['nombre']} (stock {$p['stock']})") ?></option><?php endforeach; ?></select></label>
  <label>Tipo<select name="tipo">
    <option value="salida" <?= $datos['tipo'] === 'salida' ? 'selected' : '' ?>>Salida (venta)</option>
    <?php if ($u['rol'] !== 'ventas'): ?><option value="entrada" <?= $datos['tipo'] === 'entrada' ? 'selected' : '' ?>>Entrada (importación)</option><?php endif; ?></select></label>
  <label>Cantidad<input name="cantidad" value="<?= e($datos['cantidad']) ?>" inputmode="numeric" placeholder="1"></label>
  <label class="ancho">Motivo<input name="motivo" value="<?= e($datos['motivo']) ?>" maxlength="120" placeholder="Venta mostrador / Lote USA-2026-12"></label>
  <div class="botones"><button type="submit">Registrar movimiento</button></div>
</form>
<?php endif; ?>
<div class="panel">
  <h2>Historial reciente</h2>
  <table><tr><th>#</th><th>Fecha</th><th>Tipo</th><th>SKU</th><th>Producto</th><th>Cantidad</th><th>Motivo</th><th>Usuario</th></tr>
    <?php foreach ($historial as $m): ?>
      <tr><td><?= (int)$m['id'] ?></td><td><?= e($m['fecha']) ?></td><td><span class="tipo <?= e($m['tipo']) ?>"><?= e($m['tipo']) ?></span></td>
        <td><code><?= e($m['sku']) ?></code></td><td><?= e($m['nombre']) ?></td><td><?= (int)$m['cantidad'] ?></td><td><?= e($m['motivo']) ?></td><td><?= e($m['usuario']) ?></td></tr>
    <?php endforeach; ?>
  </table>
</div>
<?php pie();
