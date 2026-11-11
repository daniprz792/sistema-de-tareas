<?php
namespace App\Services;

use App\Database;

final class Notificador
{
    /** Solo encola. El envío real lo hace un script aparte (así un fallo SMTP no rompe la tarea). */
    public static function tareaAsignada(int $tareaId, string $titulo, array $responsables): void
    {
        if (!$responsables) return;

        $pdo = Database::pdo();
        $marcas = implode(',', array_fill(0, count($responsables), '?'));
        $st = $pdo->prepare("SELECT nombre, email FROM usuarios WHERE id IN ($marcas)");
        $st->execute(array_values($responsables));

        $cfg = require dirname(__DIR__) . '/config.php';
        $ins = $pdo->prepare('INSERT INTO cola_correos (destinatario, asunto, cuerpo) VALUES (?, ?, ?)');

        foreach ($st->fetchAll() as $u) {
            $ins->execute([
                $u['email'],
                'Nueva tarea asignada: ' . $titulo,
                "Hola {$u['nombre']},\n\nSe te asignó la tarea \"{$titulo}\".\n"
                . "Revísala aquí: {$cfg['app_url']}/tareas/{$tareaId}",
            ]);
        }
    }
}