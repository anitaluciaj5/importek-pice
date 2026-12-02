<?php
// includes/funciones.php - Metricas reales del servidor y utilidades generales
date_default_timezone_set('America/Guayaquil');

function e($t): string { return htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8'); }
function dinero($v): string { return '$' . number_format((float)$v, 2, '.', ','); }

// CPU: dos lecturas de /proc/stat separadas 250 ms
function leer_cpu(): ?float {
    $leer = function () {
        $v = array_map('intval', preg_split('/\s+/', trim(@file('/proc/stat')[0] ?? '')));
        array_shift($v);
        return count($v) >= 4 ? [array_sum($v), $v[3] + ($v[4] ?? 0)] : null;
    };
    $a = $leer(); usleep(250000); $b = $leer();
    if (!$a || !$b || $b[0] == $a[0]) return null;
    return round(100 * (1 - ($b[1] - $a[1]) / ($b[0] - $a[0])), 1);
}

function leer_memoria(): ?array {
    $d = @file_get_contents('/proc/meminfo');
    if (!$d || !preg_match('/MemTotal:\s+(\d+)/', $d, $t) || !preg_match('/MemAvailable:\s+(\d+)/', $d, $a)) return null;
    $total = (int)$t[1]; $usada = $total - (int)$a[1];
    return ['pct' => round(100 * $usada / $total, 1), 'usada_gb' => round($usada / 1048576, 2), 'total_gb' => round($total / 1048576, 2)];
}

function leer_disco(): ?array {
    $total = @disk_total_space('/'); $libre = @disk_free_space('/');
    if (!$total) return null;
    return ['pct' => round(100 * (1 - $libre / $total), 1), 'usado_gb' => round(($total - $libre) / 1073741824, 1), 'total_gb' => round($total / 1073741824, 1)];
}

function leer_carga(): ?float { $c = @sys_getloadavg(); return $c ? round($c[0], 2) : null; }

function leer_uptime(): string {
    $s = (int)floatval(@file_get_contents('/proc/uptime'));
    if ($s <= 0) return 'N/D';
    return intdiv($s, 86400) . 'd ' . intdiv($s % 86400, 3600) . 'h ' . intdiv($s % 3600, 60) . 'm';
}

function nucleos(): int { return max(1, (int)preg_match_all('/^processor/m', (string)@file_get_contents('/proc/cpuinfo'))); }

// Estado real de un servicio: intenta abrir su puerto TCP (timeout 1 s)
function puerto_abierto(string $host, int $puerto): bool {
    $c = @fsockopen($host, $puerto, $errno, $errstr, 1);
    if ($c) { fclose($c); return true; }
    return false;
}

function estado_servicios(PDO $bd): array {
    $lista = [];
    foreach ($bd->query('SELECT id, nombre, descripcion, host, puerto, critico FROM servicios ORDER BY id') as $s) {
        $s['activo'] = puerto_abierto($s['host'], (int)$s['puerto']);
        $lista[] = $s;
    }
    return $lista;
}

// Git: lee .git sin ejecutar comandos (compatible con SELinux)
function info_git(string $dir): array {
    $info = ['rama' => 'N/D', 'commit' => 'N/D', 'total' => 0, 'ultimo' => ''];
    if (preg_match('#ref: refs/heads/(.+)#', (string)@file_get_contents("$dir/.git/HEAD"), $m)) $info['rama'] = trim($m[1]);
    $log = @file("$dir/.git/logs/HEAD") ?: [];
    foreach ($log as $l) if (preg_match('/\tcommit/', $l)) $info['total']++;
    if ($log && preg_match('/^\S+ (\S+) .+?\t(.*)$/', trim(end($log)), $m)) {
        $info['commit'] = substr($m[1], 0, 7);
        $info['ultimo'] = preg_replace('/^[^:]+: /', '', $m[2]);
    }
    return $info;
}
