<?php
/**
 * Arranque de la aplicación. Lo carga public/index.php (y los scripts de tools/).
 *  1. Autoload de Composer (clases App\... dentro de src/)
 *  2. Variables del archivo .env
 *  3. Sesión
 *  4. Funciones de ayuda globales
 */
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

// --- 2. Leer .env (formato CLAVE=valor, líneas con # son comentarios) ---
$envFile = dirname(__DIR__) . '/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linea) {
        $linea = trim($linea);
        if ($linea === '' || $linea[0] === '#' || !str_contains($linea, '=')) continue;
        [$k, $v] = explode('=', $linea, 2);
        $_ENV[trim($k)] = trim($v);
    }
}

// Zona horaria: XAMPP trae Europe/Berlin en php.ini; MySQL usa la del sistema (Colombia).
date_default_timezone_set($_ENV['APP_TIMEZONE'] ?? 'America/Bogota');

// --- 3. Sesión (solo en web, no en scripts de consola) ---
if (PHP_SAPI !== 'cli') {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

// --- 4. Carpeta base de la URL ---
// En htdocs: SCRIPT_NAME = /Ticket/public/index.php  -> BASE_URL = '/Ticket'
// Con php -S: SCRIPT_NAME = /index.php               -> BASE_URL = ''
if (PHP_SAPI === 'cli') {
    define('BASE_URL', '');
} else {
    $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    define('BASE_URL', preg_replace('#/public$#i', '', $base));
}

// --- 5. Ayudas ---
if (!function_exists('url')) {
    /** Arma una URL interna respetando la carpeta: url('login') -> /Ticket/login. Úsala en href, action y src. */
    function url(string $ruta = ''): string
    {
        return BASE_URL . '/' . ltrim($ruta, '/');
    }
}

if (!function_exists('e')) {
    /** Escapa texto para imprimirlo en HTML. Úsalo SIEMPRE: <?= e($valor) ?> */
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('iniciales')) {
    /** 'Ana María Ruiz' -> 'AR' (para los avatares). */
    function iniciales(string $nombre): string
    {
        $partes = preg_split('/\s+/u', trim($nombre), -1, PREG_SPLIT_NO_EMPTY) ?: ['?'];
        $ini = mb_substr($partes[0], 0, 1);
        if (count($partes) > 1) {
            $ini .= mb_substr($partes[count($partes) - 1], 0, 1);
        }
        return mb_strtoupper($ini);
    }
}

if (!function_exists('clase_avatar')) {
    /** Color estable por persona: siempre la misma clase para el mismo nombre. */
    function clase_avatar(string $nombre): string
    {
        return 'avatar--c' . (crc32($nombre) % 6 + 1);
    }
}

if (!function_exists('dias_hasta')) {
    /** Días entre hoy y la fecha (negativo si ya pasó). */
    function dias_hasta(string $fecha): int
    {
        $hoy = new DateTimeImmutable('today');
        return (int) $hoy->diff(new DateTimeImmutable(substr($fecha, 0, 10)))->format('%r%a');
    }
}

if (!function_exists('fecha_larga')) {
    /** 'miércoles 25 de noviembre' (sin depender de la extensión intl). */
    function fecha_larga(?string $fecha = null): string
    {
        $dias = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
        $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio',
                  'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
        $t = $fecha ? strtotime($fecha) : time();
        return $dias[(int) date('w', $t)] . ' ' . date('j', $t) . ' de ' . $meses[(int) date('n', $t) - 1];
    }
}
