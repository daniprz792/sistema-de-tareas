<?php
namespace App;

/** Todo lo relacionado con la sesión del usuario y la protección CSRF. */
final class Auth
{
    /** Usuario en sesión o null. Estructura: ['id', 'nombre', 'email', 'rol'] */
    public static function usuario(): ?array
    {
        return $_SESSION['usuario'] ?? null;
    }

    /** Guarda al usuario en sesión después de validar sus credenciales. */
    public static function iniciarSesion(array $u): void
    {
        session_regenerate_id(true); // evita fijación de sesión
        $_SESSION['usuario'] = [
            'id'     => (int) $u['id'],
            'nombre' => $u['nombre'],
            'email'  => $u['email'],
            'rol'    => $u['rol'],
        ];
    }

    public static function cerrarSesion(): void
    {
        $_SESSION = [];
        session_destroy();
    }

    /** Úsalo al inicio de cada acción protegida. Si no hay sesión manda a /login. */
    public static function requerir(): array
    {
        return self::usuario() ?? Respuesta::redirigir('/login');
    }

    /** Igual que requerir(), pero además exige rol admin. */
    public static function requerirAdmin(): array
    {
        $u = self::requerir();
        if ($u['rol'] !== 'admin') {
            Respuesta::error(403, 'No tienes permiso para ver esta página.');
        }
        return $u;
    }

    /** Token que va en un <input type="hidden" name="csrf"> en TODOS los formularios POST. */
    public static function csrf(): string
    {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    /** Llamar al inicio de TODA acción POST. */
    public static function validarCsrf(): void
    {
        $esperado = $_SESSION['csrf'] ?? '';
        $recibido = (string) ($_POST['csrf'] ?? '');
        // Si la sesión no tiene token, '' == '' daría verdadero: por eso se exige que exista
        if ($esperado === '' || !hash_equals($esperado, $recibido)) {
            Respuesta::error(419, 'La sesión expiró. Recarga la página e inténtalo de nuevo.');
        }
    }
}
