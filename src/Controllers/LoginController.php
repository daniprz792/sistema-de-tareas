<?php
namespace App\Controllers;

use App\{Auth, Respuesta};
use App\Models\Usuario;

/**
 * Patrón de todo controlador:
 *   1. Revisar sesión/permisos (Auth)
 *   2. Validar CSRF si es POST
 *   3. Leer y validar datos de entrada
 *   4. Pedir/guardar datos con un Modelo
 *   5. Responder: vista o redirección
 */
final class LoginController
{
    /** GET /login */
    public function formulario(): void
    {
        if (Auth::usuario()) Respuesta::redirigir('/');

        Respuesta::vista('auth/login', ['titulo' => 'Iniciar sesión', 'error' => null, 'email' => ''], 'invitado');
    }

    /** POST /login */
    public function login(): void
    {
        Auth::validarCsrf();

        $email = trim((string) ($_POST['email'] ?? ''));
        $clave = (string) ($_POST['password'] ?? '');

        $u = $email !== '' ? Usuario::porEmail($email) : null;

        if (!$u || !password_verify($clave, $u['password_hash'])) {
            // Mismo mensaje para "no existe" y "clave incorrecta": no revelar cuál falló
            http_response_code(422);
            Respuesta::vista('auth/login', [
                'titulo' => 'Iniciar sesión',
                'error'  => 'Correo o contraseña incorrectos.',
                'email'  => $email,
            ], 'invitado');
        }

        Usuario::registrarAcceso((int) $u['id']);
        Auth::iniciarSesion($u);
        Respuesta::redirigir('/');
    }

    /** POST /logout (es POST + CSRF para que un enlace externo no te saque de la sesión) */
    public function logout(): void
    {
        Auth::validarCsrf();
        Auth::cerrarSesion();
        Respuesta::redirigir('/login');
    }
}
