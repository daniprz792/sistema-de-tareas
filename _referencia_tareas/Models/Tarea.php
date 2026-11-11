<?php
namespace App\Models;

use App\Database;

final class Tarea
{
    public static function crear(string $titulo, string $desc, string $entrega, int $creador): int
    {
        $pdo = Database::pdo();
        $pdo->prepare(
            'INSERT INTO tareas (titulo, descripcion, fecha_asignacion, fecha_entrega, creado_por)
             VALUES (?, ?, CURDATE(), ?, ?)'
        )->execute([$titulo, $desc, $entrega, $creador]);
        return (int) $pdo->lastInsertId();
    }

    public static function asignar(int $tareaId, array $usuarios): void
    {
        $st = Database::pdo()->prepare(
            'INSERT INTO tarea_responsables (tarea_id, usuario_id) VALUES (?, ?)'
        );
        foreach ($usuarios as $uid) {
            $st->execute([$tareaId, $uid]);
        }
    }

    public static function estados(): array
    {
        $st = Database::pdo()->prepare('SELECT id, nombre FROM estados ORDER BY id ASC');
        $st->execute();
        return $st->fetchAll();
    }

    public static function listar(array $u, array $f): array
    {
        $w = [];
        $p = [];

        if ($u['rol'] !== 'admin_liga') {
            $w[] = '(t.creado_por = ? OR EXISTS (
                SELECT 1 FROM tarea_responsables x
                WHERE x.tarea_id = t.id AND x.usuario_id = ?))';
            $p[] = $u['id'];
            $p[] = $u['id'];
        }
        
        if ($f['estado_id']) {
            $w[] = 't.estado_id = ?';
            $p[] = $f['estado_id'];
        }
        if ($f['responsable_id']) {
            $w[] = 'EXISTS (SELECT 1 FROM tarea_responsables y WHERE y.tarea_id = t.id AND y.usuario_id = ?)';
            $p[] = $f['responsable_id'];
        }
        if ($f['desde'] !== '') { $w[] = 't.fecha_entrega >= ?'; $p[] = $f['desde']; }
        if ($f['hasta'] !== '') { $w[] = 't.fecha_entrega <= ?'; $p[] = $f['hasta']; }

        $sql = 'SELECT t.id, t.titulo, t.fecha_asignacion, t.fecha_entrega, t.created_at,
                       e.nombre AS estado,
                       GROUP_CONCAT(DISTINCT u.nombre ORDER BY u.nombre SEPARATOR ", ") AS responsables
                FROM tareas t
                JOIN estados e ON e.id = t.estado_id
                LEFT JOIN tarea_responsables tr ON tr.tarea_id = t.id
                LEFT JOIN usuarios u ON u.id = tr.usuario_id'
             . ($w ? ' WHERE ' . implode(' AND ', $w) : '')
             . ' GROUP BY t.id ORDER BY t.created_at DESC';

        $st = Database::pdo()->prepare($sql);
        $st->execute($p);
        return $st->fetchAll();
    }

    public static function encontrar(int $id): ?array
    {
        $st = Database::pdo()->prepare(
            'SELECT t.*, e.nombre AS estado_nombre
             FROM tareas t JOIN estados e ON e.id = t.estado_id
             WHERE t.id = ?'
        );
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public static function esResponsable(int $tareaId, int $usuarioId): bool
    {
        $st = Database::pdo()->prepare(
            'SELECT 1 FROM tarea_responsables WHERE tarea_id = ? AND usuario_id = ?'
        );
        $st->execute([$tareaId, $usuarioId]);
        return (bool) $st->fetchColumn();
    }

    public static function nombreEstado(int $estadoId): ?string
    {
        $st = Database::pdo()->prepare('SELECT nombre FROM estados WHERE id = ?');
        $st->execute([$estadoId]);
        return $st->fetchColumn() ?: null;
    }

    public static function cambiarEstado(int $tareaId, int $estadoId): void
    {
        Database::pdo()
            ->prepare('UPDATE tareas SET estado_id = ? WHERE id = ?')
            ->execute([$estadoId, $tareaId]);
    }

    public static function agregarObservacion(int $tareaId, int $usuarioId, string $texto): int
    {
        $pdo = Database::pdo();
        $pdo->prepare(
            'INSERT INTO tarea_observaciones (tarea_id, usuario_id, texto) VALUES (?, ?, ?)'
        )->execute([$tareaId, $usuarioId, $texto]);
        return (int) $pdo->lastInsertId();
    }

    public static function observaciones(int $tareaId): array
    {
        $st = Database::pdo()->prepare(
            'SELECT o.*, u.nombre AS autor FROM tarea_observaciones o
             JOIN usuarios u ON u.id = o.usuario_id
             WHERE o.tarea_id = ? ORDER BY o.created_at'
        );
        $st->execute([$tareaId]);
        return $st->fetchAll();
    }
}