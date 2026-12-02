<?php
// mensajes.php - Bandeja de mensajes recibidos desde el formulario de Contacto del sitio web
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/plantilla.php';
$u = requiere_login();
$bd = conectar_bd();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $id = (int)($_POST['id'] ?? 0);
    if (($_POST['accion'] ?? '') === 'atender') {
        $bd->prepare("UPDATE mensajes_contacto SET estado = 'atendido', atendido_por = ? WHERE id = ?")->execute([$u['usuario'], $id]);
        flash("Mensaje #$id marcado como atendido.");
    } elseif (($_POST['accion'] ?? '') === 'eliminar') {
        exige_permiso('eliminar');
        $bd->prepare('DELETE FROM mensajes_contacto WHERE id = ?')->execute([$id]);
        flash("Mensaje #$id eliminado.");
    }
    header('Location: mensajes.php');
    exit;
}
$estado = in_array($_GET['estado'] ?? '', ['nuevo', 'atendido'], true) ? $_GET['estado'] : '';
$st = $bd->prepare('SELECT * FROM mensajes_contacto' . ($estado ? ' WHERE estado = ?' : '') . ' ORDER BY id DESC LIMIT 100');
$st->execute($estado ? [$estado] : []);
$mensajes = $st->fetchAll();
$conteo = $bd->query("SELECT SUM(estado = 'nuevo') AS nuevos, COUNT(*) AS total FROM mensajes_contacto")->fetch();

encabezado('Mensajes de clientes', 'mensajes');
?>
<section class="tarjetas">
  <div class="kpi alerta"><small>Sin atender</small><strong><?= (int)$conteo['nuevos'] ?></strong><span>mensajes nuevos</span></div>
  <div class="kpi"><small>Total recibidos</small><strong><?= (int)$conteo['total'] ?></strong><span>desde el sitio web</span></div>
  <div class="kpi"><small>Origen</small><strong>WordPress</strong><span>página Contacto → MariaDB</span></div>
</section>
<form class="filtros" method="get">
  <a class="boton <?= $estado === '' ? '' : 'gris' ?>" href="mensajes.php">Todos</a>
  <a class="boton <?= $estado === 'nuevo' ? '' : 'gris' ?>" href="?estado=nuevo">Nuevos</a>
  <a class="boton <?= $estado === 'atendido' ? '' : 'gris' ?>" href="?estado=atendido">Atendidos</a>
</form>
<div class="panel">
  <table>
    <tr><th>#</th><th>Fecha</th><th>Cliente</th><th>Interés</th><th>Mensaje</th><th>Estado</th><th>Acciones</th></tr>
    <?php foreach ($mensajes as $m): ?>
      <tr>
        <td><?= (int)$m['id'] ?></td><td><?= e(date('d/m/Y H:i', strtotime($m['fecha']))) ?></td>
        <td><strong><?= e($m['nombre']) ?></strong><small><?= e($m['correo']) ?> <?= e($m['telefono']) ?></small></td>
        <td><?= e($m['interes']) ?></td><td><?= nl2br(e($m['mensaje'])) ?></td>
        <td><span class="estado <?= $m['estado'] === 'nuevo' ? 'bajo' : 'operativo' ?>"><?= e($m['estado']) ?></span>
          <?php if ($m['atendido_por']): ?><small>por <?= e($m['atendido_por']) ?></small><?php endif; ?></td>
        <td class="acciones">
          <?php if ($m['estado'] === 'nuevo'): ?>
            <form method="post"><?= campo_csrf() ?><input type="hidden" name="accion" value="atender"><input type="hidden" name="id" value="<?= $m['id'] ?>"><button class="boton chico verde">Atendido</button></form>
          <?php endif; ?>
          <?php if (puede('eliminar')): ?>
            <form method="post" onsubmit="return confirm('¿Eliminar el mensaje #<?= (int)$m['id'] ?>?');"><?= campo_csrf() ?><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?= $m['id'] ?>"><button class="enlace rojo" title="Eliminar">&#128465;</button></form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$mensajes): ?><tr><td colspan="7">No hay mensajes en esta vista.</td></tr><?php endif; ?>
  </table>
</div>
<?php pie();
