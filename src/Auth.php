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

    /** usalo  al inicio de cada accion protegida, si no hay sesion manda al /login */
    public static function requerir(): array
    {
        return self::usuario() ?? Respuesta::redirigir('/login');
    }

    /** Nombre del rol administrador en la tabla roles. Es el ÚNICO lugar donde se escribe. */
    public const ROL_ADMIN = 'admin_liga';

    /** ¿El usuario es administrador? Usar siempre esto en vez de comparar el texto del rol. */
    public static function esAdmin(array $usuario): bool
    {
        return ($usuario['rol'] ?? '') === self::ROL_ADMIN;
    }

    /** Igual que requerir(), pero además exige rol admin. */
    public static function requerirAdmin(): array
    {
        $u = self::requerir();
        if (!self::esAdmin($u)) {
            Respuesta::error(403, 'No tienes permiso para ver esta página.');
        }
        return $u;
    }

    /** token que va en un <input type="hidden" name="csrf"> en TODOS los formularios POST */
    public static function csrf(): string
    {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    /** llamar al inicio de toda la aacion post */
    public static function validarCsrf(): void
    {
        $esperado = $_SESSION['csrf'] ?? '';
        $recibido = (string) ($_POST['csrf'] ?? '');
        // Si la sesion no tiene token, '' == '' daria verdadero: por eso se exige que exista
        if ($esperado === '' || !hash_equals($esperado, $recibido)) {
            Respuesta::error(419, 'la sesión expiro. Recarga la pagina e intentalo de nuevo');
        }
    }
}


