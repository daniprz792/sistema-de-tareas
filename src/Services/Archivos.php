<?php
namespace App\Services;

use App\Database;

final class Archivos
{
    private const PERMITIDOS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'application/pdf' => 'pdf',
    ];

    public static function guardarVarios(string $campo, int $tareaId, ?int $obsId, int $usuarioId): void
    {
        if (!isset($_FILES[$campo])) {
            return;
        }

        $archivos = $_FILES[$campo];
        foreach (['name', 'tmp_name', 'error'] as $clave) {
            if (!isset($archivos[$clave]) || !is_array($archivos[$clave])) {
                throw new \RuntimeException('El formato de los archivos adjuntos no es válido.');
            }
        }

        $config = require dirname(__DIR__) . '/config.php';
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $validos = [];

        foreach ($archivos['name'] as $indice => $nombre) {
            $error = (int) ($archivos['error'][$indice] ?? UPLOAD_ERR_NO_FILE);
            if ($error === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($error !== UPLOAD_ERR_OK) {
                throw new \RuntimeException("No se pudo recibir el adjunto (error {$error}).");
            }

            $temporal = (string) ($archivos['tmp_name'][$indice] ?? '');
            if ($temporal === '' || !is_uploaded_file($temporal)) {
                throw new \RuntimeException('El archivo adjunto recibido no es válido.');
            }

            $tamano = filesize($temporal);
            if ($tamano === false || $tamano > $config['max_bytes']) {
                throw new \RuntimeException('Cada adjunto debe tener un tamaño máximo de 5 MB.');
            }

            $mime = $finfo->file($temporal);
            if ($mime === false || !isset(self::PERMITIDOS[$mime])) {
                throw new \RuntimeException('Solo se permiten adjuntos JPG, PNG o PDF.');
            }

            $validos[] = [
                'temporal' => $temporal,
                'nombre' => basename((string) $nombre),
                'tamano' => $tamano,
                'mime' => $mime,
                'extension' => self::PERMITIDOS[$mime],
            ];
        }

        if (!$validos) {
            return;
        }

        if (!is_dir($config['uploads']) && !mkdir($config['uploads'], 0750, true) && !is_dir($config['uploads'])) {
            throw new \RuntimeException('No se pudo preparar la carpeta privada de adjuntos.');
        }

        foreach ($validos as $archivo) {
            $nombreGuardado = bin2hex(random_bytes(16)) . '.' . $archivo['extension'];
            $destino = $config['uploads'] . DIRECTORY_SEPARATOR . $nombreGuardado;

            if (!move_uploaded_file($archivo['temporal'], $destino)) {
                throw new \RuntimeException('No se pudo guardar un archivo adjunto.');
            }

            try {
                Database::pdo()->prepare(
                    'INSERT INTO adjuntos (tarea_id, observacion_id, usuario_id, nombre_original, ruta, mime, tamano)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                )->execute([
                    $tareaId,
                    $obsId,
                    $usuarioId,
                    $archivo['nombre'],
                    $nombreGuardado,
                    $archivo['mime'],
                    $archivo['tamano'],
                ]);
            } catch (\Throwable $e) {
                if (is_file($destino) && !unlink($destino)) {
                    error_log("No se pudo limpiar el adjunto sin registrar tras un error de base de datos: {$destino}");
                }
                throw $e;
            }
        }
    }

    public static function guardarImagen(string $campo, int $tareaId, int $usuarioId, ?int $reemplazarId): void
    {
        if (!isset($_FILES[$campo])) {
            return;
        }

        $archivo = $_FILES[$campo];
        if (!is_array($archivo)
            || !is_string($archivo['name'] ?? null)
            || !is_string($archivo['tmp_name'] ?? null)
            || !is_scalar($archivo['error'] ?? null)) {
            throw new \RuntimeException('El formato de la imagen recibida no es válido.');
        }

        $error = (int) ($archivo['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_NO_FILE) {
            return;
        }
        if ($error !== UPLOAD_ERR_OK) {
            throw new \RuntimeException("No se pudo recibir la imagen (error {$error}).");
        }

        $temporal = $archivo['tmp_name'];
        if ($temporal === '' || !is_uploaded_file($temporal)) {
            throw new \RuntimeException('La imagen recibida no es válida.');
        }

        $config = require dirname(__DIR__) . '/config.php';
        $tamano = filesize($temporal);
        if ($tamano === false || $tamano > $config['max_bytes']) {
            throw new \RuntimeException('La imagen debe tener un tamaño máximo de 5 MB.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($temporal);
        $extensiones = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
        if ($mime === false || !isset($extensiones[$mime])) {
            throw new \RuntimeException('Solo se permiten imágenes JPG o PNG.');
        }

        $pdo = Database::pdo();
        $imagenAnterior = null;
        if ($reemplazarId !== null) {
            $st = $pdo->prepare(
                "SELECT ruta FROM adjuntos
                 WHERE id = ? AND tarea_id = ? AND observacion_id IS NULL
                   AND mime IN ('image/jpeg', 'image/png')"
            );
            $st->execute([$reemplazarId, $tareaId]);
            $imagenAnterior = $st->fetch();
            if (!$imagenAnterior) {
                throw new \RuntimeException('La imagen que quieres reemplazar ya no está disponible.');
            }
        }

        if (!is_dir($config['uploads']) && !mkdir($config['uploads'], 0750, true) && !is_dir($config['uploads'])) {
            throw new \RuntimeException('No se pudo preparar la carpeta privada de adjuntos.');
        }

        $nombreGuardado = bin2hex(random_bytes(16)) . '.' . $extensiones[$mime];
        $destino = $config['uploads'] . DIRECTORY_SEPARATOR . $nombreGuardado;
        if (!move_uploaded_file($temporal, $destino)) {
            throw new \RuntimeException('No se pudo guardar la imagen.');
        }

        $nombreOriginal = basename($archivo['name']);
        $pdo->beginTransaction();
        try {
            if ($reemplazarId !== null) {
                $st = $pdo->prepare(
                    'UPDATE adjuntos
                     SET usuario_id = ?, nombre_original = ?, ruta = ?, mime = ?, tamano = ?
                     WHERE id = ? AND tarea_id = ? AND observacion_id IS NULL'
                );
                $st->execute([
                    $usuarioId, $nombreOriginal, $nombreGuardado, $mime, $tamano,
                    $reemplazarId, $tareaId,
                ]);
                if ($st->rowCount() !== 1) {
                    throw new \RuntimeException('No se pudo reemplazar la imagen seleccionada.');
                }
            } else {
                $pdo->prepare(
                    'INSERT INTO adjuntos (tarea_id, observacion_id, usuario_id, nombre_original, ruta, mime, tamano)
                     VALUES (?, NULL, ?, ?, ?, ?, ?)'
                )->execute([$tareaId, $usuarioId, $nombreOriginal, $nombreGuardado, $mime, $tamano]);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if (is_file($destino) && !unlink($destino)) {
                error_log("No se pudo limpiar la imagen sin registrar tras un error de base de datos: {$destino}");
            }
            throw $e;
        }

        if ($imagenAnterior) {
            $directorio = realpath($config['uploads']);
            $rutaAnterior = $directorio === false
                ? false
                : realpath($directorio . DIRECTORY_SEPARATOR . basename($imagenAnterior['ruta']));
            if ($rutaAnterior !== false
                && str_starts_with(strtolower($rutaAnterior), strtolower($directorio . DIRECTORY_SEPARATOR))
                && is_file($rutaAnterior)
                && !unlink($rutaAnterior)) {
                error_log("No se pudo eliminar la imagen anterior reemplazada: {$rutaAnterior}");
            }
        }
    }
}
