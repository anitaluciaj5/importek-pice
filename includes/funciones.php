<?php
// includes/funciones.php - Lectura de metricas del servidor PICE
date_default_timezone_set('America/Guayaquil');

function e($texto) {
    return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8');
}

// CPU: compara dos lecturas de /proc/stat separadas 200 ms
function leer_cpu() {
    $lectura = function () {
        $linea = @file('/proc/stat')[0] ?? '';
        $v = array_map('intval', preg_split('/\s+/', trim($linea)));
        array_shift($v);
        return count($v) >= 4 ? [array_sum($v), $v[3] + ($v[4] ?? 0)] : null;
    };
    $a = $lectura(); usleep(200000); $b = $lectura();
    if (!$a || !$b || $b[0] == $a[0]) return null;
    return round(100 * (1 - ($b[1] - $a[1]) / ($b[0] - $a[0])), 1);
}

// RAM: porcentaje usado segun /proc/meminfo
function leer_ram() {
    $datos = @file_get_contents('/proc/meminfo');
    if (!$datos) return null;
    preg_match('/MemTotal:\s+(\d+)/', $datos, $t);
    preg_match('/MemAvailable:\s+(\d+)/', $datos, $d);
    if (empty($t[1]) || !isset($d[1])) return null;
    return round(100 * (1 - $d[1] / $t[1]), 1);
}

// Disco: porcentaje usado de la particion raiz
function leer_disco() {
    $total = @disk_total_space('/');
    $libre = @disk_free_space('/');
    if (!$total) return null;
    return round(100 * (1 - $libre / $total), 1);
}

// Carga promedio del ultimo minuto
function leer_carga() {
    $c = @sys_getloadavg();
    return $c ? round($c[0], 2) : null;
}

// Tiempo encendido del servidor
function leer_uptime() {
    $s = (int)floatval(@file_get_contents('/proc/uptime'));
    if ($s <= 0) return 'N/D';
    return intdiv($s, 86400) . 'd ' . intdiv($s % 86400, 3600) . 'h ' . intdiv($s % 3600, 60) . 'm';
}

// Interfaces de red y trafico desde /proc/net/dev
function leer_red() {
    $interfaces = [];
    foreach (@file('/proc/net/dev') ?: [] as $linea) {
        if (strpos($linea, ':') === false) continue;
        [$nombre, $datos] = explode(':', $linea, 2);
        $v = preg_split('/\s+/', trim($datos));
        $interfaces[] = ['nombre' => trim($nombre), 'rx' => (int)$v[0], 'tx' => (int)$v[8]];
    }
    return $interfaces;
}

function formato_bytes($b) {
    $u = ['B', 'KB', 'MB', 'GB', 'TB'];
    $i = 0;
    while ($b >= 1024 && $i < 4) { $b /= 1024; $i++; }
    return round($b, 1) . ' ' . $u[$i];
}

// Git: lee .git/HEAD y el historial .git/logs/HEAD sin ejecutar comandos
function info_git($dir) {
    $info = ['rama' => 'N/D', 'commits' => [], 'ramas' => []];
    $head = @file_get_contents("$dir/.git/HEAD");
    if ($head && preg_match('#ref: refs/heads/(.+)#', $head, $m)) $info['rama'] = trim($m[1]);
    $info['ramas'] = array_map('basename', glob("$dir/.git/refs/heads/*") ?: []);
    $rama = 'master';
    foreach (@file("$dir/.git/logs/HEAD") ?: [] as $linea) {
        if (!preg_match('/^\S+ (\S+) .+? (\d+) [-+]\d{4}\t(.*)$/', trim($linea), $m)) continue;
        if (preg_match('/^checkout: moving from \S+ to (\S+)/', $m[3], $c)) { $rama = $c[1]; continue; }
        if (preg_match('/^Branch: renamed refs\/heads\/\S+ to refs\/heads\/(\S+)/', $m[3], $c)) { $rama = $c[1]; continue; }
        if (preg_match('/^commit(?: \(initial\))?: (.*)$/', $m[3], $c)) {
            $info['commits'][] = ['hash' => substr($m[1], 0, 7), 'mensaje' => $c[1],
                                  'fecha' => date('d/m/Y H:i', (int)$m[2]), 'rama' => $rama];
        }
    }
    $info['commits'] = array_reverse($info['commits']);
    return $info;
}
