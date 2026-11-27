<?php
namespace App\Services;

use App\Database;
use App\Models\Tarea;

/**
 * Avisos por correo de la plataforma. Cada aviso arma el contenido y lo pone en la cola (Correo::encolar).
 *
 * Se llaman siempre DESPUÉS del commit. Un fallo nunca interrumpe la acción del usuario:
 * solo se registra con error_log.
 */
final class Avisos
{
    private const CAJA_TITULO = "background-color: #eaf3fb; border-left: 4px solid #054a85; padding: .75rem 1rem; margin: 1rem 0; font-weight: bold;";
    private const ETIQUETA = "margin: 1rem 0 .25rem; font-size: 13px; color: #6b7280; text-transform: uppercase; letter-spacing: .05em;";

    /**
     * A los responsables indicados: se les asignó la tarea (al crearla o al agregarlos al editarla).
     *
     * @param int[] $responsablesIds
     */
    public static function asignacion(int $tareaId, string $titulo, string $descripcion, array $responsablesIds, string $asignadoPor): void
    {
        if (!$responsablesIds) {
            return;
        }

        try {
            $marcas = implode(',', array_fill(0, count($responsablesIds), '?'));
            $st = Database::pdo()->prepare(
                "SELECT nombre, email FROM usuarios WHERE activo = 1 AND id IN ({$marcas})"
            );
            $st->execute(array_values($responsablesIds));
            $destinatarios = $st->fetchAll();
        } catch (\Throwable $e) {
            error_log("No se pudieron leer los responsables de la tarea {$tareaId}: " . $e->getMessage());
            return;
        }

        $quien = self::e($asignadoPor);
        $tituloSeguro = self::e($titulo);
        $bloqueDescripcion = trim($descripcion) === '' ? '' : "
            <p style='" . self::ETIQUETA . "'>Descripción</p>
            <p style='margin: 0;'>" . nl2br(self::e($descripcion)) . '</p>';

        foreach ($destinatarios as $destinatario) {
            $contenido = "
            <p style='margin-top: 0;'>Hola <strong>" . self::e($destinatario['nombre']) . "</strong>,</p>
            <p><strong>{$quien}</strong> te asignó una nueva tarea:</p>
            <div style='" . self::CAJA_TITULO . "'>{$tituloSeguro}</div>
            {$bloqueDescripcion}";

            self::encolar($destinatario['email'], 'Nueva tarea asignada: ' . $titulo, $contenido, $tareaId);
        }
    }

    /** A quien asignó la tarea: un responsable la entregó (o la volvió a entregar tras una devolución). */
    public static function entrega(array $tarea, array $autor): void
    {
        try {
            $creador = Tarea::creador((int) $tarea['id']);
        } catch (\Throwable $e) {
            error_log("No se pudo leer el creador de la tarea {$tarea['id']}: " . $e->getMessage());
            return;
        }
        if (!$creador) {
            return;
        }

        $quien = self::e($autor['nombre']);
        // Si ya tenía una primera entrega, es una reentrega después de devolverla para corrección
        $reentrega = !empty($tarea['primera_entrega_at']);
        $intro = $reentrega
            ? "<strong>{$quien}</strong> entregó nuevamente, con las correcciones, la tarea que le devolviste:"
            : "<strong>{$quien}</strong> entregó la tarea que le asignaste:";
        $avisoTarde = date('Y-m-d') > $tarea['fecha_entrega']
            ? "<p style='color: #991b1b;'><strong>Nota:</strong> la entrega se hizo después de la fecha límite.</p>"
            : '';

        $contenido = "
            <p style='margin-top: 0;'>Hola <strong>" . self::e($creador['nombre']) . "</strong>,</p>
            <p>{$intro}</p>
            <div style='" . self::CAJA_TITULO . "'>" . self::e($tarea['titulo']) . "</div>
            {$avisoTarde}
            <p>Ingresa a la plataforma para revisarla y, si todo está bien, finalizarla.</p>";

        self::encolar(
            $creador['email'],
            ($reentrega ? 'Tarea entregada nuevamente: ' : 'Tarea entregada: ') . $tarea['titulo'],
            $contenido,
            (int) $tarea['id']
        );
    }

    /** A los responsables: su entrega fue revisada y la tarea pasó a Ejecutado. */
    public static function finalizada(array $tarea, array $autor): void
    {
        $quien = self::e($autor['nombre']);
        $tituloSeguro = self::e($tarea['titulo']);

        foreach (self::responsables($tarea) as $responsable) {
            $contenido = "
            <p style='margin-top: 0;'>Hola <strong>" . self::e($responsable['nombre']) . "</strong>,</p>
            <p><strong>{$quien}</strong> revisó tu entrega de la tarea:</p>
            <div style='" . self::CAJA_TITULO . "'>{$tituloSeguro}</div>
            <p>La tarea fue aprobada y ya pasó a estado <strong style='color: #166534;'>Ejecutada</strong>. No necesitas hacer nada más.</p>";

            self::encolar($responsable['email'], 'Tarea ejecutada: ' . $tarea['titulo'], $contenido, (int) $tarea['id']);
        }
    }

    /**
     * A los responsables (menos quien escribe): quien asignó la tarea dejó una observación,
     * o la devolvió para corrección ($devuelta = true).
     */
    public static function observacion(array $tarea, array $autor, string $texto, bool $devuelta): void
    {
        $quien = self::e($autor['nombre']);
        $tituloSeguro = self::e($tarea['titulo']);
        $textoSeguro = $texto !== '' ? nl2br(self::e($texto)) : '<em>(adjuntó evidencia)</em>';
        $intro = $devuelta
            ? "<strong>{$quien}</strong> ha devuelto tu tarea. Por favor corrígela y vuelve a entregarla:"
            : "<strong>{$quien}</strong> dejó una observación sobre tu entrega de la tarea:";
        $etiqueta = $devuelta ? 'Correcciones' : 'Observación';
        $cierre = $devuelta
            ? 'La tarea volvió a tus <strong>pendientes</strong>. Ingresa a la plataforma, haz las correcciones y entrégala de nuevo.'
            : 'Ingresa a la plataforma para revisarla y responder.';

        foreach (self::responsables($tarea) as $responsable) {
            if ((int) $responsable['id'] === (int) $autor['id']) {
                continue;
            }

            $contenido = "
            <p style='margin-top: 0;'>Hola <strong>" . self::e($responsable['nombre']) . "</strong>,</p>
            <p>{$intro}</p>
            <div style='" . self::CAJA_TITULO . "'>{$tituloSeguro}</div>
            <p style='" . self::ETIQUETA . "'>{$etiqueta}</p>
            <p style='margin: 0;'>{$textoSeguro}</p>
            <p>{$cierre}</p>";

            self::encolar(
                $responsable['email'],
                ($devuelta ? 'Tarea devuelta para corrección: ' : 'Observación en tu tarea: ') . $tarea['titulo'],
                $contenido,
                (int) $tarea['id']
            );
        }
    }

    private static function responsables(array $tarea): array
    {
        try {
            return Tarea::responsablesConCorreo((int) $tarea['id']);
        } catch (\Throwable $e) {
            error_log("No se pudieron leer los responsables de la tarea {$tarea['id']}: " . $e->getMessage());
            return [];
        }
    }

    private static function encolar(string $para, string $asunto, string $contenido, int $tareaId): void
    {
        try {
            Correo::encolar($para, $asunto, $contenido);
        } catch (\Throwable $e) {
            error_log("No se pudo encolar el aviso de la tarea {$tareaId} para {$para}: " . $e->getMessage());
        }
    }

    /** Todo lo que escribe un usuario se escapa antes de ir dentro del HTML. */
    private static function e(?string $texto): string
    {
        return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
    }
}
