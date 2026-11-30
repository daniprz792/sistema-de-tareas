<?php
namespace App\Models;

use App\{Auth, Database};

final class Tarea
{
    public static function crear(string $titulo, string $descripcion, string $fechaEntrega, int $creadoPor): int
    {
        $pdo = Database::pdo();
        $st = $pdo->prepare(
            'INSERT INTO tareas (titulo, descripcion, fecha_asignacion, fecha_entrega, creado_por)
             VALUES (?, ?, CURDATE(), ?, ?)'
        );
        $st->execute([$titulo, $descripcion, $fechaEntrega, $creadoPor]);

        return (int) $pdo->lastInsertId();
    }

    public static function estados(): array
    {
        return Database::pdo()->query('SELECT id, nombre FROM estados ORDER BY id')->fetchAll();
    }

    /**
     * Contadores del menú y de las tarjetas.
     * - admin: todas las tareas del sistema.
     * - los demás: "todas" = las que creó + donde es responsable;
     *   asignadas/vencidas/entregadas/completadas = solo donde es responsable.
     */
    public static function conteos(array $usuario): array
    {
        $hoy = date('Y-m-d');
        $uid = (int) $usuario['id'];
        $params = [$hoy, $hoy, $uid];

        if (Auth::esAdmin($usuario)) {
            $responsable = '1';
            $alcance = '1 = 1';
        } else {
            $responsable = 'EXISTS (SELECT 1 FROM tarea_responsables propia
                                    WHERE propia.tarea_id = t.id AND propia.usuario_id = ?)';
            $alcance = '(t.creado_por = ? OR EXISTS (SELECT 1 FROM tarea_responsables mia
                                                     WHERE mia.tarea_id = t.id AND mia.usuario_id = ?))';
            array_push($params, $uid, $uid, $uid);
        }

        $st = Database::pdo()->prepare(
            "SELECT COUNT(*) AS todas,
                    COALESCE(SUM(x.responsable AND x.estado = 'Pendiente' AND x.fecha_entrega >= ?), 0) AS asignadas,
                    COALESCE(SUM(x.responsable AND x.estado = 'Pendiente' AND x.fecha_entrega < ?), 0) AS vencidas,
                    COALESCE(SUM(x.responsable AND x.estado = 'En Proceso'), 0) AS entregadas,
                    COALESCE(SUM(x.responsable AND x.estado = 'Ejecutado'), 0) AS completadas,
                    (SELECT COUNT(*) FROM tareas propias WHERE propias.creado_por = ?) AS asignadas_por_mi
             FROM (
                 SELECT t.fecha_entrega, e.nombre AS estado, {$responsable} AS responsable
                 FROM tareas t
                 JOIN estados e ON e.id = t.estado_id
                 WHERE {$alcance}
             ) x"
        );
        $st->execute($params);
        return array_map('intval', $st->fetch());
    }

    /**
     * Tarjetas de "Asignadas por mí": estado de las tareas que el usuario asignó a otros.
     * Mismas claves que conteos() para reutilizar las tarjetas.
     */
    public static function conteosAsignadasPorMi(array $usuario): array
    {
        $hoy = date('Y-m-d');
        $st = Database::pdo()->prepare(
            "SELECT COUNT(*) AS asignadas_por_mi,
                    COALESCE(SUM(e.nombre = 'Pendiente' AND t.fecha_entrega >= ?), 0) AS asignadas,
                    COALESCE(SUM(e.nombre = 'Pendiente' AND t.fecha_entrega < ?), 0) AS vencidas,
                    COALESCE(SUM(e.nombre = 'En Proceso'), 0) AS entregadas,
                    COALESCE(SUM(e.nombre = 'Ejecutado'), 0) AS completadas
             FROM tareas t
             JOIN estados e ON e.id = t.estado_id
             WHERE t.creado_por = ?"
        );
        $st->execute([$hoy, $hoy, (int) $usuario['id']]);
        return array_map('intval', $st->fetch());
    }

    public static function listarConFiltros(array $usuario, array $filtros): array
    {
        $where = [];
        $params = [(int) $usuario['id']];

        if ($filtros['vista'] === 'asignadas_por_mi') {
            $where[] = 't.creado_por = ?';
            $params[] = (int) $usuario['id'];
        } elseif (!Auth::esAdmin($usuario)) {
            $esResponsable = 'EXISTS (
                SELECT 1 FROM tarea_responsables propia
                WHERE propia.tarea_id = t.id AND propia.usuario_id = ?
            )';
            if ($filtros['vista'] === 'todas') {
                // "Todas" incluye también las tareas que el usuario asignó a otros
                $where[] = "(t.creado_por = ? OR {$esResponsable})";
                $params[] = (int) $usuario['id'];
            } else {
                $where[] = $esResponsable;
            }
            $params[] = (int) $usuario['id'];
        }

        if ($filtros['estado_id'] > 0) {
            $where[] = 't.estado_id = ?';
            $params[] = $filtros['estado_id'];
        }
        if ($filtros['responsable_id'] > 0) {
            $where[] = 'EXISTS (
                SELECT 1 FROM tarea_responsables filtrado
                WHERE filtrado.tarea_id = t.id AND filtrado.usuario_id = ?
            )';
            $params[] = $filtros['responsable_id'];
        }
        if ($filtros['buscar'] !== '') {
            $where[] = 't.titulo LIKE ?';
            $params[] = '%' . $filtros['buscar'] . '%';
        }
        if ($filtros['desde'] !== '') {
            $where[] = 't.fecha_entrega >= ?';
            $params[] = $filtros['desde'];
        }
        if ($filtros['hasta'] !== '') {
            $where[] = 't.fecha_entrega <= ?';
            $params[] = $filtros['hasta'];
        }


        // En "Asignadas por mí" el grupo (tarjeta elegida) hace de filtro de estado
        $estadoVista = $filtros['vista'] === 'asignadas_por_mi'
            ? ($filtros['grupo'] ?? '')
            : $filtros['vista'];

        $hoy = date('Y-m-d');
        switch ($estadoVista) {
            case 'asignadas':
                $where[] = "e.nombre = 'Pendiente' AND t.fecha_entrega >= ?";
                $params[] = $hoy;
                break;
            case 'vencidas':
                $where[] = "e.nombre = 'Pendiente' AND t.fecha_entrega < ?";
                $params[] = $hoy;
                break;
            case 'entregadas':
                $where[] = "e.nombre = 'En Proceso'";
                break;
            case 'completadas':
                $where[] = "e.nombre = 'Ejecutado'";
                break;
        }
        if (in_array($filtros['vista'], ['entregadas', 'completadas'], true) && $filtros['tarde']) {
            $where[] = 't.entregada_at IS NOT NULL AND DATE(t.entregada_at) > t.fecha_entrega';
        }

        $sql = 'SELECT t.id, t.creado_por, t.titulo, t.fecha_asignacion, t.fecha_entrega, t.entregada_at, t.created_at,
                       EXISTS (
                           SELECT 1 FROM tarea_responsables actual
                           WHERE actual.tarea_id = t.id AND actual.usuario_id = ?
                       ) AS es_responsable,
                       e.nombre AS estado, c.nombre AS asignado_por,
                       COALESCE(GROUP_CONCAT(DISTINCT u.nombre ORDER BY u.nombre SEPARATOR ", "), "Sin asignar") AS responsables
                FROM tareas t
                JOIN estados e ON e.id = t.estado_id
                JOIN usuarios c ON c.id = t.creado_por
                LEFT JOIN tarea_responsables tr ON tr.tarea_id = t.id
                LEFT JOIN usuarios u ON u.id = tr.usuario_id';

        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' GROUP BY t.id
                  ORDER BY t.created_at DESC';

        $st = Database::pdo()->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }


    public static function asignar(int $tareaId, array $usuarios): void
    {
        $st = Database::pdo()->prepare(
            'INSERT INTO tarea_responsables (tarea_id, usuario_id) VALUES (?, ?)'
        );
        foreach ($usuarios as $usuarioId) {
            $st->execute([$tareaId, $usuarioId]);
        }
    }

    public static function todosActivos(array $usuarios): bool
    {
        if (!$usuarios) {
            return false;
        }

        $marcas = implode(',', array_fill(0, count($usuarios), '?'));
        $st = Database::pdo()->prepare(
            "SELECT COUNT(*) FROM usuarios WHERE activo = 1 AND id IN ({$marcas})"
        );
        $st->execute($usuarios);
        return (int) $st->fetchColumn() === count($usuarios);
    }

public static function encontrar(int $id): ?array
{
    $st = Database::pdo()->prepare(
        'SELECT t.id, t.titulo, t.descripcion, t.estado_id, t.fecha_asignacion,
                t.fecha_entrega, t.entregada_at, t.primera_entrega_at, t.creado_por, t.created_at,
                e.nombre AS estado_nombre, c.nombre AS asignado_por
         FROM tareas t
         JOIN estados e ON e.id = t.estado_id
         JOIN usuarios c ON c.id = t.creado_por
         WHERE t.id = ?'
    );
    $st->execute([$id]);
    return $st->fetch() ?: null;
}
    /* puede ver sus propias tareas asiganadas*/ 

    public static function puedeVer(array $u, array $tarea): bool
    {
    return Auth::esAdmin($u)
        || (int) $tarea['creado_por'] === (int) $u['id']
        || self::esResponsable((int) $tarea['id'], (int) $u['id']);
        }

    public static function esResponsable(int $tareaId, int $usuarioId): bool
    {
        $st = Database::pdo()->prepare(
            'SELECT 1 FROM tarea_responsables WHERE tarea_id = ? AND usuario_id = ?'
        );
        $st->execute([$tareaId, $usuarioId]);
        return (bool) $st->fetchColumn();
    }


    public static function puedeEntregar(array $usuario, array $tarea): bool
    {
    return ($tarea['estado_nombre'] ?? '') === 'Pendiente'
        && self::esResponsable((int) $tarea['id'], (int) $usuario['id']);
    }

    public static function puedeObservar(array $usuario, array $tarea): bool
    {
        // una tarea cancelada o ya finalizada queda de solo lectura
        if (in_array($tarea['estado_nombre'] ?? '', ['Cancelado', 'Ejecutado'], true)) {
            return false;
        }
        return Auth::esAdmin($usuario)
            || self::esResponsable((int) $tarea['id'], (int) $usuario['id'])
            // quien asignó la tarea puede pedir correcciones una vez entregada
            || (($tarea['estado_nombre'] ?? '') === 'En Proceso'
                && (int) $tarea['creado_por'] === (int) $usuario['id']);
    }

    public static function puedeFinalizar(array $usuario, array $tarea): bool
    {
    return ($tarea['estado_nombre'] ?? '') === 'En Proceso'
        && (Auth::esAdmin($usuario) || (int) $tarea['creado_por'] === (int) $usuario['id']);
    }

    public static function creador(int $tareaId): ?array
    {
    $st = Database::pdo()->prepare(
        'SELECT u.nombre, u.email
         FROM tareas t
         JOIN usuarios u ON u.id = t.creado_por
         WHERE t.id = ? AND u.activo = 1'
    );
    $st->execute([$tareaId]);
    return $st->fetch() ?: null;
    }


    
    public static function nombreEstado(int $estadoId): ?string
    {
        $st = Database::pdo()->prepare('SELECT nombre FROM estados WHERE id = ?');
        $st->execute([$estadoId]);
        $nombre = $st->fetchColumn();
        return $nombre === false ? null : (string) $nombre;
    }

   public static function cambiarEstado(int $tareaId, int $estadoId): void
{
    Database::pdo()->prepare(
        "UPDATE tareas t
         JOIN estados e ON e.id = ?
         SET t.estado_id = e.id,
             -- entregada_at va ANTES que primera_entrega_at para usar el valor anterior de esta
             t.entregada_at = CASE
                 -- reentrega después de una devolución: si aún está dentro del plazo
                 -- se conserva la fecha de la primera entrega; si ya venció, cuenta la de hoy (tarde)
                 WHEN e.nombre = 'En Proceso' AND t.primera_entrega_at IS NOT NULL AND CURDATE() <= t.fecha_entrega
                     THEN t.primera_entrega_at
                 WHEN e.nombre = 'En Proceso' THEN NOW()
                 WHEN e.nombre = 'Ejecutado'  THEN COALESCE(t.entregada_at, NOW())
                 ELSE NULL
             END,
             t.primera_entrega_at = CASE
                 WHEN e.nombre = 'En Proceso' THEN COALESCE(t.primera_entrega_at, NOW())
                 ELSE t.primera_entrega_at
             END
         WHERE t.id = ?"
    )->execute([$estadoId, $tareaId]);
}

/* tareas entrgadas tarde */
public static function entregadaTarde(array $tarea): bool
{
    return !empty($tarea['entregada_at'])
        && substr($tarea['entregada_at'], 0, 10) > $tarea['fecha_entrega'];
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
             WHERE o.tarea_id = ? ORDER BY o.created_at, o.id'
        );
        $st->execute([$tareaId]);
        return $st->fetchAll();
    }

    public static function adjunto(int $id): ?array
    {
        $st = Database::pdo()->prepare(
            'SELECT id, tarea_id, nombre_original, ruta, mime, tamano
             FROM adjuntos WHERE id = ?'
        );
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }


    public static function adjuntos(int $tareaId): array
    {
        $st = Database::pdo()->prepare(
            'SELECT id, observacion_id, nombre_original, mime, tamano, created_at
             FROM adjuntos WHERE tarea_id = ? ORDER BY created_at, id'
        );
        $st->execute([$tareaId]);
        return $st->fetchAll();
    } 

    public static function imagenesDeTarea(int $tareaId): array
    {
        $st = Database::pdo()->prepare(
            "SELECT id, nombre_original FROM adjuntos
             WHERE tarea_id = ? AND observacion_id IS NULL
               AND mime IN ('image/jpeg', 'image/png')
             ORDER BY created_at, id"
        );
        $st->execute([$tareaId]);
        return $st->fetchAll();
    }



    /* crud*/
    /** Editar y cancelar: solo quien asignó la tarea (también aplica al admin). */
    public static function puedeEditar(array $u, array $tarea): bool
{
    if ($tarea['estado_nombre'] === 'Cancelado') {
        return false;
    }
    return (int) $tarea['creado_por'] === (int) $u['id'];
}

public static function actualizar(int $id, string $titulo, string $descripcion, string $fechaEntrega): void
{
    Database::pdo()
        ->prepare('UPDATE tareas SET titulo = ?, descripcion = ?, fecha_entrega = ? WHERE id = ?')
        ->execute([$titulo, $descripcion, $fechaEntrega, $id]);
}

public static function responsablesIds(int $tareaId): array
{
    $st = Database::pdo()->prepare('SELECT usuario_id FROM tarea_responsables WHERE tarea_id = ?');
    $st->execute([$tareaId]);
    return array_map('intval', $st->fetchAll(\PDO::FETCH_COLUMN));
}

public static function nombresResponsables(int $tareaId): string
{
    $st = Database::pdo()->prepare(
        'SELECT COALESCE(GROUP_CONCAT(u.nombre ORDER BY u.nombre SEPARATOR ", "), "")
         FROM tarea_responsables tr JOIN usuarios u ON u.id = tr.usuario_id
         WHERE tr.tarea_id = ?'
    );
    $st->execute([$tareaId]);
    return (string) $st->fetchColumn();
}

/** Responsables activos de la tarea con su correo (para avisos). */
public static function responsablesConCorreo(int $tareaId): array
{
    $st = Database::pdo()->prepare(
        'SELECT u.id, u.nombre, u.email
         FROM tarea_responsables tr JOIN usuarios u ON u.id = tr.usuario_id
         WHERE tr.tarea_id = ? AND u.activo = 1'
    );
    $st->execute([$tareaId]);
    return $st->fetchAll();
}

public static function quitarResponsables(int $tareaId, array $usuarios): void
{
    if (!$usuarios) {
        return;
    }

    $marcas = implode(',', array_fill(0, count($usuarios), '?'));
    Database::pdo()
        ->prepare("DELETE FROM tarea_responsables WHERE tarea_id = ? AND usuario_id IN ({$marcas})")
        ->execute([$tareaId, ...$usuarios]);
}

public static function estadoIdPorNombre(string $nombre): ?int
{
    $st = Database::pdo()->prepare('SELECT id FROM estados WHERE nombre = ?');
    $st->execute([$nombre]);
    $id = $st->fetchColumn();
    return $id === false ? null : (int) $id;
}

    /*  Consultas del Inicio  */

    /**
     * Mismo alcance que conteos(): el admin ve todas las tareas; los demás, solo
     * aquellas donde son responsables. Agrega su parámetro a $params.
     */
    private static function alcance(array $usuario, array &$params): string
    {
        if (Auth::esAdmin($usuario)) {
            return '1 = 1';
        }
        $params[] = (int) $usuario['id'];
        return 'EXISTS (SELECT 1 FROM tarea_responsables propia
                        WHERE propia.tarea_id = t.id AND propia.usuario_id = ?)';
    }

    /** Pendientes ordenadas por fecha de entrega (las vencidas quedan primero). */
    public static function proximasEntregas(array $usuario, int $limite = 5): array
    {
        $params = [];
        $alcance = self::alcance($usuario, $params);
        $st = Database::pdo()->prepare(
            "SELECT t.id, t.titulo, t.fecha_entrega, c.nombre AS asignado_por
             FROM tareas t
             JOIN estados e ON e.id = t.estado_id
             JOIN usuarios c ON c.id = t.creado_por
             WHERE e.nombre = 'Pendiente' AND {$alcance}
             ORDER BY t.fecha_entrega, t.id
             LIMIT " . max(1, $limite)
        );
        $st->execute($params);
        return $st->fetchAll();
    }

    /** Tareas entregadas ('En Proceso') que este usuario puede finalizar. */
    public static function porRevisar(array $usuario, int $limite = 5): array
    {
        $params = [];
        $condicion = "e.nombre = 'En Proceso'";
        if (!Auth::esAdmin($usuario)) {
            $condicion .= ' AND t.creado_por = ?';
            $params[] = (int) $usuario['id'];
        }

        $st = Database::pdo()->prepare(
            "SELECT t.id, t.titulo, t.fecha_entrega, t.entregada_at,
                    COALESCE(GROUP_CONCAT(u.nombre ORDER BY u.nombre SEPARATOR ', '), 'Sin asignar') AS responsables
             FROM tareas t
             JOIN estados e ON e.id = t.estado_id
             LEFT JOIN tarea_responsables tr ON tr.tarea_id = t.id
             LEFT JOIN usuarios u ON u.id = tr.usuario_id
             WHERE {$condicion}
             GROUP BY t.id
             ORDER BY t.entregada_at DESC, t.id DESC
             LIMIT " . max(1, $limite)
        );
        $st->execute($params);
        $tareas = $st->fetchAll();

        $st = Database::pdo()->prepare(
            "SELECT COUNT(*) FROM tareas t JOIN estados e ON e.id = t.estado_id WHERE {$condicion}"
        );
        $st->execute($params);

        return ['total' => (int) $st->fetchColumn(), 'tareas' => $tareas];
    }

    /** Pendientes por día entre $desde y $hasta: ['2026-11-25' => 2, ...]. */
    public static function entregasPorDia(array $usuario, string $desde, string $hasta): array
    {
        $params = [$desde, $hasta];
        $alcance = self::alcance($usuario, $params);
        $st = Database::pdo()->prepare(
            "SELECT t.fecha_entrega, COUNT(*) AS total
             FROM tareas t
             JOIN estados e ON e.id = t.estado_id
             WHERE e.nombre = 'Pendiente' AND t.fecha_entrega BETWEEN ? AND ? AND {$alcance}
             GROUP BY t.fecha_entrega"
        );
        $st->execute($params);
        return array_map('intval', $st->fetchAll(\PDO::FETCH_KEY_PAIR));
    }

    /** Entregas del mes en curso: ['a_tiempo' => n, 'tarde' => n]. */
    public static function cumplimientoMes(array $usuario): array
    {
        $params = [date('Y-m-01'), date('Y-m-01', strtotime('first day of next month'))];
        $alcance = self::alcance($usuario, $params);
        $st = Database::pdo()->prepare(
            "SELECT COALESCE(SUM(DATE(t.entregada_at) <= t.fecha_entrega), 0) AS a_tiempo,
                    COALESCE(SUM(DATE(t.entregada_at) >  t.fecha_entrega), 0) AS tarde
             FROM tareas t
             WHERE t.entregada_at >= ? AND t.entregada_at < ? AND {$alcance}"
        );
        $st->execute($params);
        return array_map('intval', $st->fetch());
    }

}


