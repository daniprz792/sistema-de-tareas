<?php
namespace App\Controllers;

use App\{Auth, Respuesta};
use App\Models\Tarea;

final class AdjuntoController
{
    public function descargar(string $id): void
    {
        $usuario = Auth::requerir();
        $adjunto = Tarea::adjunto((int) $id);

        if (!$adjunto) {
            Respuesta::error(404, 'El archivo no existe.');
        }

        // Permiso: solo quien puede ver la tarea puede ver sus archivos
        $tarea = Tarea::encontrar((int) $adjunto['tarea_id']);
        if (!$tarea || !Tarea::puedeVer($usuario, $tarea)) {
            Respuesta::error(403, 'No tienes acceso a este archivo.');
        }

        $config = require dirname(__DIR__) . '/config.php';
        $directorio = realpath($config['uploads']);
        $ruta = $directorio === false
            ? false
            : realpath($directorio . DIRECTORY_SEPARATOR . basename($adjunto['ruta']));
        if ($ruta === false
            || !is_file($ruta)
            || !str_starts_with(strtolower($ruta), strtolower($directorio . DIRECTORY_SEPARATOR))) {
            Respuesta::error(404, 'El archivo ya no está disponible.');
        }

        $archivo = fopen($ruta, 'rb');
        if ($archivo === false) {
            Respuesta::error(500, 'No se pudo abrir el archivo.');
        }

        $mime = in_array($adjunto['mime'], ['image/jpeg', 'image/png', 'application/pdf'], true)
            ? $adjunto['mime']
            : 'application/octet-stream';
        $mostrarEnLinea = ($_GET['inline'] ?? '') === '1'
            && in_array($mime, ['image/jpeg', 'image/png', 'application/pdf'], true);
        $nombre = basename((string) $adjunto['nombre_original']);
        $nombreAscii = preg_replace('/[^A-Za-z0-9._-]/', '_', $nombre) ?: 'adjunto';

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($ruta));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        header('Content-Disposition: ' . ($mostrarEnLinea ? 'inline' : 'attachment')
            . "; filename=\"{$nombreAscii}\"; filename*=UTF-8''" . rawurlencode($nombre));
        fpassthru($archivo);
        fclose($archivo);
        exit;
    }
}

