<?php
/**
 * Reintenta los correos que fallaron (y envía los pendientes) de la tabla cola_correos.
 * Los avisos normales ya se envían al momento con Correo::despachar().
 *
 *   php tools/enviar_correos.php
 *
 * Se programa para correr cada minuto (Programador de tareas de Windows o cron, ver LEEME.md).
 * Cada correo se intenta hasta 3 veces; el último error queda en cola_correos.ultimo_error.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/src/bootstrap.php';

use App\Database;
use App\Services\Correo;

const MAX_INTENTOS = 3;

// Con php-win.exe (sin consola) no hay STDOUT/STDERR: todo va también a storage/logs/correos.log
$log = static function (string $mensaje): void {
    $dir = dirname(__DIR__) . '/storage/logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    @file_put_contents($dir . '/correos.log', '[' . date('Y-m-d H:i:s') . "] {$mensaje}\n", FILE_APPEND);
    if (defined('STDOUT')) {
        fwrite(STDOUT, $mensaje . PHP_EOL);
    }
};

$pdo = Database::pdo();
$ids = $pdo->query(
    "SELECT id FROM cola_correos
     WHERE estado IN ('pendiente', 'error') AND intentos < " . MAX_INTENTOS . '
     ORDER BY id'
)->fetchAll(PDO::FETCH_COLUMN);

if (!$ids) {
    exit(0); // nada que enviar: no se escribe en el log
}

$enviados = 0;
$fallidos = 0;

foreach ($ids as $id) {
    // Se "reserva" el correo con FOR UPDATE para que dos ejecuciones no lo envíen dos veces
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare(
            "SELECT id, destinatario, asunto, cuerpo, intentos
             FROM cola_correos
             WHERE id = ? AND estado IN ('pendiente', 'error') AND intentos < " . MAX_INTENTOS . '
             FOR UPDATE'
        );
        $st->execute([(int) $id]);
        $correo = $st->fetch();

        if (!$correo) {
            $pdo->commit();
            continue;
        }

        $intento = (int) $correo['intentos'] + 1;
        $error = null;
        try {
            Correo::enviar($correo['destinatario'], $correo['asunto'], $correo['cuerpo']);
        } catch (\Throwable $e) {
            $error = mb_substr($e->getMessage(), 0, 500);
        }

        if ($error === null) {
            $pdo->prepare(
                "UPDATE cola_correos SET estado = 'enviado', intentos = ?, ultimo_error = NULL, enviado_at = NOW() WHERE id = ?"
            )->execute([$intento, (int) $correo['id']]);
        } else {
            $pdo->prepare(
                "UPDATE cola_correos SET estado = 'error', intentos = ?, ultimo_error = ? WHERE id = ?"
            )->execute([$intento, $error, (int) $correo['id']]);
        }
        $pdo->commit();
    } catch (\Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $log("Error procesando el correo #{$id}: " . $e->getMessage());
        continue;
    }

    if ($error === null) {
        $enviados++;
        $log("Correo #{$correo['id']} enviado a {$correo['destinatario']}.");
    } else {
        $fallidos++;
        $log("Correo #{$correo['id']} falló (intento {$intento} de " . MAX_INTENTOS . "): {$error}");
    }
}

$log("Proceso finalizado. Enviados: {$enviados}; fallidos: {$fallidos}.");
