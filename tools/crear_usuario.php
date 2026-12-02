<?php
// tools/crear_usuario.php - Crea o actualiza un usuario del portal (solo por consola)
// Uso: php tools/crear_usuario.php <usuario> "<Nombre completo>" <administrador|ventas|bodega>
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require __DIR__ . '/../config/db.php';
[$script, $usuario, $nombre, $rol] = array_pad($argv, 4, '');
if (!preg_match('/^[a-z0-9._]{3,30}$/', $usuario) || $nombre === '' || !in_array($rol, ['administrador', 'ventas', 'bodega'], true)) {
    exit("Uso: php tools/crear_usuario.php usuario \"Nombre completo\" administrador|ventas|bodega\n");
}
echo "Contraseña para $usuario (minimo 8 caracteres): ";
system('stty -echo'); $clave = trim(fgets(STDIN)); system('stty echo'); echo "\n";
if (strlen($clave) < 8) exit("Error: la contraseña debe tener al menos 8 caracteres.\n");
$bd = conectar_bd();
$hash = password_hash($clave, PASSWORD_DEFAULT);
$st = $bd->prepare('SELECT id FROM usuarios WHERE usuario = ?'); $st->execute([$usuario]);
if ($id = $st->fetchColumn()) {
    $bd->prepare('UPDATE usuarios SET nombre = ?, rol = ?, clave_hash = ?, activo = 1 WHERE id = ?')->execute([$nombre, $rol, $hash, $id]);
    echo "Usuario '$usuario' actualizado (rol $rol).\n";
} else {
    $bd->prepare('INSERT INTO usuarios (usuario, nombre, clave_hash, rol) VALUES (?, ?, ?, ?)')->execute([$usuario, $nombre, $hash, $rol]);
    echo "Usuario '$usuario' creado (rol $rol).\n";
}
