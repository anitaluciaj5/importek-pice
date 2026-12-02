<?php
// login.php - Inicio de sesion del Portal PICE con password_hash y bitacora de accesos
require __DIR__ . '/includes/auth.php';
if (usuario_actual()) { header('Location: index.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $usuario = trim($_POST['usuario'] ?? '');
    $clave   = $_POST['clave'] ?? '';
    try {
        $bd = conectar_bd();
        if ($usuario === '' || $clave === '') {
            $error = 'Ingrese usuario y contraseña.';
        } else {
            $st = $bd->prepare('SELECT id, usuario, nombre, clave_hash, rol FROM usuarios WHERE usuario = ? AND activo = 1');
            $st->execute([$usuario]);
            $fila = $st->fetch();
            if ($fila && password_verify($clave, $fila['clave_hash'])) {
                session_regenerate_id(true);
                unset($fila['clave_hash']);
                $_SESSION['usuario'] = $fila;
                $_SESSION['ultimo_movimiento'] = time();
                $bd->prepare('UPDATE usuarios SET ultimo_acceso = CURRENT_TIMESTAMP WHERE id = ?')->execute([$fila['id']]);
                registrar_acceso($bd, $usuario, 'login_ok');
                header('Location: index.php');
                exit;
            }
            registrar_acceso($bd, $usuario, 'login_fallido');
            $error = 'Usuario o contraseña incorrectos.';
        }
    } catch (PDOException $ex) {
        $error = 'No hay conexión con la base de datos. Verifique el servicio MariaDB.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Iniciar sesión | IMPORTEK Portal PICE</title>
  <link rel="stylesheet" href="css/estilos.css?v=10">
</head>
<body class="pagina-login">
  <form method="post" class="caja-login" autocomplete="off">
    <span class="logo grande">IK</span>
    <h1>IMPORTEK Store</h1>
    <p>Portal PICE · Acceso para personal autorizado</p>
    <?php if (isset($_GET['salida'])): ?><p class="mensaje ok">Sesión cerrada correctamente.</p><?php endif; ?>
    <?php if (isset($_GET['expirada'])): ?><p class="mensaje aviso">La sesión expiró por inactividad.</p><?php endif; ?>
    <?php if ($error): ?><p class="mensaje error"><?= e($error) ?></p><?php endif; ?>
    <?= campo_csrf() ?>
    <label>Usuario<input type="text" name="usuario" maxlength="30" required autofocus value="<?= e($_POST['usuario'] ?? '') ?>"></label>
    <label>Contraseña<input type="password" name="clave" required></label>
    <button type="submit">Iniciar sesión</button>
    <a href="/" class="volver-sitio">&larr; Volver al sitio web</a>
  </form>
</body>
</html>
