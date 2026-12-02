<?php
// producto.php - Aplicacion propia: registrar y modificar productos con validacion en el servidor
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/plantilla.php';
requiere_login();
$bd = conectar_bd();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
exige_permiso($id ? 'editar' : 'crear');

$campos = ['sku' => '', 'nombre' => '', 'categoria_id' => 0, 'marca_id' => 0, 'modelo' => '', 'descripcion' => '',
           'precio_compra' => '', 'precio_venta' => '', 'stock' => 0, 'stock_minimo' => 5, 'pais_importacion' => '', 'garantia_meses' => 12];
$errores = [];

if ($id && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $st = $bd->prepare('SELECT * FROM productos WHERE id = ?');
    $st->execute([$id]);
    $fila = $st->fetch();
    if (!$fila) { flash('El producto no existe.', 'error'); header('Location: inventario.php'); exit; }
    $campos = array_intersect_key($fila, $campos);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    foreach ($campos as $k => $v) $campos[$k] = trim((string)($_POST[$k] ?? ''));
    $campos['sku'] = strtoupper($campos['sku']);

    // Validaciones
    if (!preg_match('/^[A-Z]{3}-[A-Z]{3}-\d{3}$/', $campos['sku'])) $errores['sku'] = 'Formato requerido: AAA-AAA-000 (ej. CEL-APL-003).';
    if (mb_strlen($campos['nombre']) < 3 || mb_strlen($campos['nombre']) > 100) $errores['nombre'] = 'Entre 3 y 100 caracteres.';
    if ($campos['modelo'] === '' || mb_strlen($campos['modelo']) > 60) $errores['modelo'] = 'Obligatorio, máximo 60 caracteres.';
    if (mb_strlen($campos['descripcion']) > 255) $errores['descripcion'] = 'Máximo 255 caracteres.';
    if ($campos['pais_importacion'] === '' || mb_strlen($campos['pais_importacion']) > 50) $errores['pais_importacion'] = 'Indique el país de importación.';
    foreach (['categoria_id' => 'categorias', 'marca_id' => 'marcas'] as $k => $tabla) {
        $st = $bd->prepare("SELECT COUNT(*) FROM $tabla WHERE id = ?");
        $st->execute([(int)$campos[$k]]);
        if (!$st->fetchColumn()) $errores[$k] = 'Seleccione una opción válida.';
    }
    foreach (['precio_compra', 'precio_venta'] as $k) {
        if (!is_numeric($campos[$k]) || $campos[$k] <= 0 || $campos[$k] > 99999) $errores[$k] = 'Valor numérico mayor que 0.';
    }
    if (!isset($errores['precio_compra'], $errores['precio_venta']) && is_numeric($campos['precio_venta']) && is_numeric($campos['precio_compra'])
        && (float)$campos['precio_venta'] < (float)$campos['precio_compra']) $errores['precio_venta'] = 'No puede ser menor que el precio de compra.';
    foreach (['stock' => 100000, 'stock_minimo' => 10000, 'garantia_meses' => 60] as $k => $max) {
        if (filter_var($campos[$k], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => $max]]) === false) $errores[$k] = "Entero entre 0 y $max.";
    }
    $st = $bd->prepare('SELECT COUNT(*) FROM productos WHERE sku = ? AND id <> ?');
    $st->execute([$campos['sku'], $id]);
    if ($st->fetchColumn()) $errores['sku'] = 'Ya existe un producto con ese SKU.';

    if (!$errores) {
        $u = usuario_actual();
        $valores = array_values($campos);
        if ($id) {
            $st = $bd->prepare('SELECT stock FROM productos WHERE id = ?'); $st->execute([$id]);
            $stock_anterior = (int)$st->fetchColumn();
            $bd->beginTransaction();
            $bd->prepare('UPDATE productos SET sku=?, nombre=?, categoria_id=?, marca_id=?, modelo=?, descripcion=?, precio_compra=?, precio_venta=?,
                           stock=?, stock_minimo=?, pais_importacion=?, garantia_meses=? WHERE id=?')->execute([...$valores, $id]);
            if ($stock_anterior !== (int)$campos['stock']) {
                $bd->prepare('INSERT INTO movimientos (producto_id, tipo, cantidad, motivo, usuario) VALUES (?, ?, ?, ?, ?)')
                   ->execute([$id, 'ajuste', (int)$campos['stock'] - $stock_anterior, "Ajuste manual de $stock_anterior a {$campos['stock']}", $u['usuario']]);
            }
            $bd->commit();
            flash("Producto {$campos['sku']} actualizado correctamente.");
        } else {
            $bd->beginTransaction();
            $bd->prepare('INSERT INTO productos (sku, nombre, categoria_id, marca_id, modelo, descripcion, precio_compra, precio_venta,
                           stock, stock_minimo, pais_importacion, garantia_meses) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')->execute($valores);
            $nuevo = (int)$bd->lastInsertId();
            if ((int)$campos['stock'] > 0) {
                $bd->prepare('INSERT INTO movimientos (producto_id, tipo, cantidad, motivo, usuario) VALUES (?, ?, ?, ?, ?)')
                   ->execute([$nuevo, 'entrada', (int)$campos['stock'], 'Stock inicial al registrar', $u['usuario']]);
            }
            $bd->commit();
            flash("Producto {$campos['sku']} registrado en MariaDB.");
        }
        header('Location: inventario.php?q=' . urlencode($campos['sku']));
        exit;
    }
}

$categorias = $bd->query('SELECT id, nombre FROM categorias ORDER BY nombre')->fetchAll();
$marcas = $bd->query('SELECT id, nombre FROM marcas ORDER BY nombre')->fetchAll();
function err(array $e, string $k): string { return isset($e[$k]) ? '<em class="error-campo">' . e($e[$k]) . '</em>' : ''; }

encabezado($id ? 'Modificar producto' : 'Registrar producto', 'inventario');
?>
<?php if ($errores): ?><p class="mensaje error">No se guardó: revise los <?= count($errores) ?> campo(s) marcados en rojo.</p><?php endif; ?>
<form method="post" class="panel formulario-producto" novalidate>
  <?= campo_csrf() ?><input type="hidden" name="id" value="<?= $id ?>">
  <label>SKU<input name="sku" value="<?= e($campos['sku']) ?>" maxlength="11" placeholder="CEL-APL-003" class="<?= isset($errores['sku']) ? 'invalido' : '' ?>"><?= err($errores, 'sku') ?></label>
  <label class="ancho">Nombre comercial<input name="nombre" value="<?= e($campos['nombre']) ?>" maxlength="100" class="<?= isset($errores['nombre']) ? 'invalido' : '' ?>"><?= err($errores, 'nombre') ?></label>
  <label>Categoría<select name="categoria_id" class="<?= isset($errores['categoria_id']) ? 'invalido' : '' ?>"><option value="0">Seleccione…</option>
    <?php foreach ($categorias as $c): ?><option value="<?= $c['id'] ?>" <?= $campos['categoria_id'] == $c['id'] ? 'selected' : '' ?>><?= e($c['nombre']) ?></option><?php endforeach; ?></select><?= err($errores, 'categoria_id') ?></label>
  <label>Marca<select name="marca_id" class="<?= isset($errores['marca_id']) ? 'invalido' : '' ?>"><option value="0">Seleccione…</option>
    <?php foreach ($marcas as $m): ?><option value="<?= $m['id'] ?>" <?= $campos['marca_id'] == $m['id'] ? 'selected' : '' ?>><?= e($m['nombre']) ?></option><?php endforeach; ?></select><?= err($errores, 'marca_id') ?></label>
  <label>Modelo<input name="modelo" value="<?= e($campos['modelo']) ?>" maxlength="60" class="<?= isset($errores['modelo']) ? 'invalido' : '' ?>"><?= err($errores, 'modelo') ?></label>
  <label>País de importación<input name="pais_importacion" value="<?= e($campos['pais_importacion']) ?>" maxlength="50" class="<?= isset($errores['pais_importacion']) ? 'invalido' : '' ?>"><?= err($errores, 'pais_importacion') ?></label>
  <label class="ancho">Descripción<input name="descripcion" value="<?= e($campos['descripcion']) ?>" maxlength="255" class="<?= isset($errores['descripcion']) ? 'invalido' : '' ?>"><?= err($errores, 'descripcion') ?></label>
  <label>Precio de compra (USD)<input name="precio_compra" value="<?= e($campos['precio_compra']) ?>" inputmode="decimal" class="<?= isset($errores['precio_compra']) ? 'invalido' : '' ?>"><?= err($errores, 'precio_compra') ?></label>
  <label>Precio de venta (USD)<input name="precio_venta" value="<?= e($campos['precio_venta']) ?>" inputmode="decimal" class="<?= isset($errores['precio_venta']) ? 'invalido' : '' ?>"><?= err($errores, 'precio_venta') ?></label>
  <label>Stock actual<input name="stock" value="<?= e($campos['stock']) ?>" inputmode="numeric" class="<?= isset($errores['stock']) ? 'invalido' : '' ?>"><?= err($errores, 'stock') ?></label>
  <label>Stock mínimo<input name="stock_minimo" value="<?= e($campos['stock_minimo']) ?>" inputmode="numeric" class="<?= isset($errores['stock_minimo']) ? 'invalido' : '' ?>"><?= err($errores, 'stock_minimo') ?></label>
  <label>Garantía (meses)<input name="garantia_meses" value="<?= e($campos['garantia_meses']) ?>" inputmode="numeric" class="<?= isset($errores['garantia_meses']) ? 'invalido' : '' ?>"><?= err($errores, 'garantia_meses') ?></label>
  <div class="botones ancho"><button type="submit"><?= $id ? 'Guardar cambios' : 'Registrar producto' ?></button><a href="inventario.php" class="boton gris">Cancelar</a></div>
</form>
<?php pie();
