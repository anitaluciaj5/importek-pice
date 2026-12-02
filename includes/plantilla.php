<?php
// includes/plantilla.php - Estructura comun (menu lateral y cabecera) de todas las paginas del portal
function encabezado(string $titulo, string $activo): void {
    $u = usuario_actual();
    $menu = [
        'dashboard'  => ['index.php', '&#9638;', 'Dashboard'],
        'inventario' => ['inventario.php', '&#128230;', 'Inventario'],
        'movimiento' => ['movimiento.php', '&#8645;', 'Movimientos'],
        'mensajes'   => ['mensajes.php', '&#9993;', 'Mensajes'],
        'telefonia'  => ['telefonia.php', '&#9742;', 'Telefonía IP'],
    ];
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($titulo) ?> | IMPORTEK Portal PICE</title>
  <link rel="stylesheet" href="css/estilos.css?v=10">
</head>
<body>
<aside class="lateral">
  <div class="marca"><span class="logo">IK</span><div><strong>IMPORTEK</strong><small>Portal PICE</small></div></div>
  <p class="grupo">OPERACIÓN</p>
  <nav>
    <?php foreach ($menu as $clave => [$url, $icono, $texto]): ?>
      <a href="<?= $url ?>" class="<?= $clave === $activo ? 'activo' : '' ?>"><span><?= $icono ?></span> <?= $texto ?></a>
    <?php endforeach; ?>
  </nav>
  <p class="grupo">ENLACES</p>
  <nav>
    <a href="/" target="_blank"><span>&#127760;</span> Sitio web</a>
    <a href="http://<?= e($_SERVER['SERVER_ADDR'] ?? '') ?>:8080/" target="_blank"><span>&#128722;</span> Catálogo (Docker)</a>
  </nav>
  <div class="sesion">
    <strong><?= e($u['nombre']) ?></strong>
    <small>Rol: <?= e($u['rol']) ?></small>
    <a href="logout.php" class="salir">Cerrar sesión</a>
  </div>
</aside>
<main class="contenido">
  <header class="cabecera">
    <div><p class="etiqueta">IMPORTEK STORE · TECNOLOGÍA DEL MUNDO, EN TUS MANOS</p><h1><?= e($titulo) ?></h1></div>
    <span class="reloj" id="reloj"><?= date('d/m/Y H:i:s') ?></span>
  </header>
  <?php if ($f = flash()): ?><p class="mensaje <?= e($f[1]) ?>"><?= e($f[0]) ?></p><?php endif; ?>
<?php
}

function pie(): void { ?>
  <footer>IMPORTEK Store · Portal PICE · srv-importek (<?= e($_SERVER['SERVER_ADDR'] ?? '') ?>) · Comunicaciones Avanzadas</footer>
</main>
<script src="js/app.js?v=10"></script>
</body>
</html>
<?php }
