<?php
namespace App\Controllers;

use App\{Auth, Respuesta};
use App\Models\{IntentoLogin, Usuario};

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

        Respuesta::vista('login/login', ['titulo' => 'Iniciar sesión', 'error' => null, 'usuario' => ''], 'invitado');
    }

    /** POST /login */
    public function login(): void
    {
        Auth::validarCsrf();

        $usuario = trim((string) ($_POST['usuario'] ?? ''));
        $clave = (string) ($_POST['password'] ?? '');
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');

        // Límite contra fuerza bruta: se revisa ANTES de comprobar la contraseña
        $minutos = IntentoLogin::minutosBloqueo($usuario, $ip);
        if ($minutos > 0) {
            http_response_code(429);
            Respuesta::vista('login/login', [
                'titulo' => 'Iniciar sesión',
                'error'  => "Demasiados intentos fallidos. Espera {$minutos} " . ($minutos === 1 ? 'minuto' : 'minutos') . ' e inténtalo de nuevo.',
                'usuario' => $usuario,
            ], 'invitado');
        }

        $u = $usuario !== '' ? Usuario::porUsuario($usuario) : null;

        if (!$u || !password_verify($clave, $u['password_hash'])) {
            IntentoLogin::registrarFallo($usuario, $ip);
            // mismo mensaje para "no existe" y "clave incorrecta": no revelar cual fallo
            http_response_code(422);
            Respuesta::vista('login/login', [
                'titulo' => 'Iniciar sesión',
                'error'  => 'Usuario o contraseña incorrectos.',
                'usuario' => $usuario,
            ], 'invitado');
        }

        IntentoLogin::limpiar($usuario);
        Usuario::registrarAcceso((int) $u['id']);
        Auth::iniciarSesion($u);
        Respuesta::redirigir('/');
    }

    /** POST /logout (es POST + CSRF para que un enlace externo no te saque de la sesion) */
    public function logout(): void
    {
        Auth::validarCsrf();
        Auth::cerrarSesion();
        Respuesta::redirigir('/login');
    }
}
