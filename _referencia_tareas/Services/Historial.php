<?php
namespace App\Services;

use App\Database;

final class Historial
{
    public static function registrar(int $tareaId, int $usuarioId, string $campo, ?string $anterior, ?string $nuevo): void
    {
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
}