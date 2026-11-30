<?php
namespace App\Models;

use App\Database;

/**
 * Intentos fallidos de inicio de sesión (tabla login_intentos).
 *
 * Bloquea por VENTANA minutos cuando hay demasiados fallos recientes:
 *  - MAX_POR_USUARIO fallos con el mismo usuario (protege cada cuenta), o
 *  - MAX_POR_IP fallos desde la misma IP (frena a quien prueba muchos usuarios).
 */
final class IntentoLogin
{
    public const VENTANA = 15;          // minutos
    public const MAX_POR_USUARIO = 5;
    public const MAX_POR_IP = 20;

    /** Minutos que faltan para poder intentar de nuevo, o 0 si no está bloqueado. */
    public static function minutosBloqueo(string $usuario, string $ip): int
    {
        $st = Database::pdo()->prepare(
            'SELECT
                 (SELECT COUNT(*) FROM login_intentos WHERE usuario = ? AND created_at > NOW() - INTERVAL ' . self::VENTANA . ' MINUTE) AS por_usuario,
                 (SELECT COUNT(*) FROM login_intentos WHERE ip = ?      AND created_at > NOW() - INTERVAL ' . self::VENTANA . ' MINUTE) AS por_ip,
                 (SELECT MIN(created_at) FROM (
                      SELECT created_at FROM login_intentos
                      WHERE (usuario = ? OR ip = ?) AND created_at > NOW() - INTERVAL ' . self::VENTANA . ' MINUTE
                  ) recientes) AS primero'
        );
        $st->execute([$usuario, $ip, $usuario, $ip]);
        $fila = $st->fetch();

        if ((int) $fila['por_usuario'] < self::MAX_POR_USUARIO && (int) $fila['por_ip'] < self::MAX_POR_IP) {
            return 0;
        }

        // El bloqueo termina cuando el intento más antiguo de la ventana sale de ella
        $libre = strtotime((string) $fila['primero']) + self::VENTANA * 60;
        return max(1, (int) ceil(($libre - time()) / 60));
    }


    public static function registrarFallo(string $usuario, string $ip): void
    {
        $pdo = Database::pdo();
        $pdo->prepare('INSERT INTO login_intentos (usuario, ip) VALUES (?, ?)')
            ->execute([mb_substr($usuario, 0, 100), $ip]);

        // Limpieza: los intentos viejos ya no sirven para nada
        $pdo->exec('DELETE FROM login_intentos WHERE created_at < NOW() - INTERVAL 1 DAY');
    }

    /** al entrar bien, se olvidan los fallos de ese usuario. */
    public static function limpiar(string $usuario): void
    {
        Database::pdo()
            ->prepare('DELETE FROM login_intentos WHERE usuario = ?')
            ->execute([$usuario]);
    }
}
