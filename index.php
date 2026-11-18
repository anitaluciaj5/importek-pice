<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Portal Empresarial</title>
  <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
<header>
  <h1>Plataforma de Comunicaciones Empresariales</h1>
  <p>Infraestructura y Servicios de Telecomunicaciones</p>
  <p>Centro de Operaciones</p>
</header>
<main class="contenedor">
  <section class="tarjeta"><h2>Servidor</h2><p>Rocky Linux 8.10</p><span class="activo">Activo</span></section>
  <section class="tarjeta"><h2>Red</h2><p>Infraestructura de comunicaciones</p><span class="activo">Activo</span></section>
  <section class="tarjeta"><h2>Base de datos</h2><p>MariaDB</p><span class="activo">Activo</span></section>
  <section class="tarjeta"><h2>Dashboard</h2><p>Monitoreo del sistema</p><span class="pendiente">Proximamente</span></section>
  <section class="tarjeta"><h2>Contenedores</h2><p>Docker</p><span class="pendiente">Proximamente</span></section>
  <section class="tarjeta"><h2>IoT</h2><p>Sensores y telemetria</p><span class="pendiente">Proximamente</span></section>
  <section class="tarjeta"><h2>Telefonia IP</h2><p>Asterisk</p><span class="pendiente">Proximamente</span></section>
  <section class="tarjeta"><h2>Control de versiones</h2><p>Git</p><span class="activo">Activo</span></section>
  <section class="tarjeta">
    <h2>Datos del servidor</h2>
    <?php date_default_timezone_set('America/Guayaquil'); ?>
    <p>Host: <strong><?php echo gethostname(); ?></strong></p>
    <p>IP: <strong><?php echo $_SERVER['SERVER_ADDR']; ?></strong></p>
    <p>Fecha y hora: <strong><?php echo date('d/m/Y H:i:s'); ?></strong></p>
    <a class="boton" href="/">Volver a WordPress</a>
  </section>
</main>
<footer><p>Laboratorio de Comunicaciones Avanzadas</p></footer>
</body>
</html>
