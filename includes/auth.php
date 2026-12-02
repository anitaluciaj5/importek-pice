<?php
// includes/auth.php - Sesiones, control de acceso por rol y proteccion CSRF
require_once __DIR__ . '/funciones.php';
require_once __DIR__ . '/../config/db.php';

session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict']);
session_name('IMPORTEK_PICE');
session_start();

const TIEMPO_INACTIVIDAD = 1800; // 30 minutos

function usuario_actual(): ?array { return $_SESSION['usuario'] ?? null; }

function requiere_login(): array {
    $u = usuario_actual();
    if (!$u || time() - ($_SESSION['ultimo_movimiento'] ?? 0) > TIEMPO_INACTIVIDAD) {
        session_unset();
        header('Location: login.php' . ($u ? '?expirada=1' : ''));
        exit;
    }
    $_SESSION['ultimo_movimiento'] = time();
    return $u;
}

function puede(string $accion): bool {
    $permisos = [
        'administrador' => ['ver', 'crear', 'editar', 'eliminar', 'movimiento'],
        'bodega'        => ['ver', 'crear', 'editar', 'movimiento'],
        'ventas'        => ['ver', 'movimiento'],
    ];
    $u = usuario_actual();
    return $u && in_array($accion, $permisos[$u['rol']] ?? [], true);
}

function exige_permiso(string $accion): void {
    if (!puede($accion)) { http_response_code(403); exit('Acceso denegado: su rol no permite esta accion.'); }
}

function token_csrf(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}

function campo_csrf(): string { return '<input type="hidden" name="csrf" value="' . token_csrf() . '">'; }

function verificar_csrf(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { http_response_code(400); exit('Solicitud no valida (token CSRF).'); }
}

function registrar_acceso(PDO $bd, string $usuario, string $evento): void {
    $bd->prepare('INSERT INTO bitacora_accesos (usuario, evento, ip) VALUES (?, ?, ?)')
       ->execute([substr($usuario, 0, 30), $evento, $_SERVER['REMOTE_ADDR'] ?? 'local']);
}

function flash(?string $texto = null, string $tipo = 'ok') {
    if ($texto !== null) { $_SESSION['flash'] = [$texto, $tipo]; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}
