<?php
namespace App\Services;

use App\{Auth, Database};

final class Historial
{

/*registros */ 
    public static function registrar(
        int $tareaId,
        int $usuarioId,
        string $campo,
        ?string $anterior,
        ?string $nuevo
    ): void {
        Database::pdo()->prepare(
            'INSERT INTO tarea_historial (tarea_id, usuario_id, campo, valor_anterior, valor_nuevo)
             VALUES (?, ?, ?, ?, ?)'
        )->execute([$tareaId, $usuarioId, $campo, $anterior, $nuevo]);
    }

    public static function deTarea(int $tareaId): array
    {
        $st = Database::pdo()->prepare(
            'SELECT h.*, u.nombre AS autor FROM tarea_historial h
             JOIN usuarios u ON u.id = h.usuario_id
             WHERE h.tarea_id = ? ORDER BY h.created_at DESC, h.id DESC'
        );
        $st->execute([$tareaId]);
        return $st->fetchAll();
    }

    /**
     * Últimos movimientos en las tareas que el usuario puede ver
     * (admin: todas; los demás: las que creó o donde es responsable).
     */
    public static function reciente(array $usuario, int $limite = 6): array
    {
        $params = [];
        $where = '';
        if (!Auth::esAdmin($usuario)) {
            $where = 'WHERE t.creado_por = ? OR EXISTS (
                          SELECT 1 FROM tarea_responsables tr
                          WHERE tr.tarea_id = t.id AND tr.usuario_id = ?
                      )';
            $params = [(int) $usuario['id'], (int) $usuario['id']];
        }

        $st = Database::pdo()->prepare(
            "SELECT h.campo, h.valor_nuevo, h.created_at, u.nombre AS autor,
                    t.id AS tarea_id, t.titulo
             FROM tarea_historial h
             JOIN tareas t ON t.id = h.tarea_id
             JOIN usuarios u ON u.id = h.usuario_id
             {$where}
             ORDER BY h.created_at DESC, h.id DESC
             LIMIT " . max(1, $limite)
        );
        $st->execute($params);
        return $st->fetchAll();
    }
}



