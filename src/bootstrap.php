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
