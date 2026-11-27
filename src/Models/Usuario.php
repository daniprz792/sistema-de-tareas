<?php
namespace App\Models;

use App\Database;

/**
 * Modelo = único lugar donde se escribe SQL de una tabla.
 * Siempre con consultas preparadas (?), nunca concatenando datos del usuario.
 */
final class Usuario
{
    /** Usuario activo con su rol, o null. Incluye password_hash (solo para el login). */
    public static function porUsuario(string $usuario): ?array
    {
        $st = Database::pdo()->prepare(
            'SELECT u.id, u.nombre, u.email, u.password_hash, r.nombre AS rol
             FROM usuarios u
             JOIN roles r ON r.id = u.rol_id
             WHERE u.usuario = ? AND u.activo = 1'
        );
        $st->execute([$usuario]);
        return $st->fetch() ?: null;
    }

    public static function crear(string $nombre, string $usuario, string $email, string $clave, string $rol): int
    {
        $pdo = Database::pdo();
        $pdo->prepare(
            'INSERT INTO usuarios (nombre, usuario, email, password_hash, rol_id)
             VALUES (?, ?, ?, ?, (SELECT id FROM roles WHERE nombre = ?))'
        )->execute([$nombre, $usuario, $email, password_hash($clave, PASSWORD_DEFAULT), $rol]);
        return (int) $pdo->lastInsertId();
    }

    public static function registrarAcceso(int $id): void
    {
        Database::pdo()
            ->prepare('UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = ?')
            ->execute([$id]);
    }

    /** Lista para selects (id, nombre). */
    public static function activos(): array
    {
        return Database::pdo()
            ->query('SELECT id, nombre FROM usuarios WHERE activo = 1 ORDER BY nombre')
            ->fetchAll();
    }
}
