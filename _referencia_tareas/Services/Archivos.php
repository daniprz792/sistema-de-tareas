<?php
namespace App\Services;

use App\Database;

final class Archivos
{
    private const PERMITIDOS = [
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
        'application/pdf' => 'pdf',
    ];

    /** Guarda todos los archivos de un input <input type="file" name="x[]" multiple>. */
    public static function guardarVarios(string $campo, int $tareaId, ?int $obsId, int $usuarioId): void
    {
        if (empty($_FILES[$campo]['name'][0])) return;

        foreach ($_FILES[$campo]['name'] as $i => $nombre) {
            self::guardar([
                'name'     => $nombre,
                'tmp_name' => $_FILES[$campo]['tmp_name'][$i],
                'error'    => $_FILES[$campo]['error'][$i],
                'size'     => $_FILES[$campo]['size'][$i],
            ], $tareaId, $obsId, $usuarioId);
        }
    }

    private static function guardar(array $f, int $tareaId, ?int $obsId, int $usuarioId): void
    {
        $cfg = require dirname(__DIR__) . '/config.php';

        if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > $cfg['max_bytes']) return;

        // El tipo se detecta por contenido, no por la extensión que manda el usuario
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!isset(self::PERMITIDOS[$mime])) return;

        $nombreSeguro = bin2hex(random_bytes(16)) . '.' . self::PERMITIDOS[$mime];
        if (!move_uploaded_file($f['tmp_name'], $cfg['uploads'] . '/' . $nombreSeguro)) return;

        Database::pdo()->prepare(
            'INSERT INTO adjuntos (tarea_id, observacion_id, usuario_id, nombre_original, ruta, mime, tamano)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([$tareaId, $obsId, $usuarioId, basename($f['name']), $nombreSeguro, $mime, $f['size']]);
    }
}