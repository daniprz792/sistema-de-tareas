<?php
namespace App\Controllers;

use App\{Auth, Respuesta};
use App\Models\Usuario;

/** Panel de administración de usuarios. Solo para el administrador. */
final class UsuarioController
{
    /** GET /usuarios */
    public function index(): void
    {
        $admin = Auth::requerirAdmin();

        $aviso = $_SESSION['aviso_usuarios'] ?? null;
        unset($_SESSION['aviso_usuarios']);

        Respuesta::vista('usuarios/index', [
            'titulo' => 'Usuarios',
            'usuario' => $admin,
            'usuarios' => Usuario::listar(),
            'aviso' => $aviso,
            'menuActivo' => 'usuarios',
        ]);
    }

    /** GET /usuarios/{id}/editar */
    public function editar(string $id): void
    {
        $admin = Auth::requerirAdmin();
        $editado = $this->usuarioExistente((int) $id);

        // Si el guardado anterior falló, se muestran los datos que había escrito
        $error = $_SESSION['error_usuario'] ?? null;
        $anterior = $_SESSION['anterior_usuario'] ?? null;
        unset($_SESSION['error_usuario'], $_SESSION['anterior_usuario']);

        Respuesta::vista('usuarios/editar', [
            'titulo' => 'Editar usuario',
            'usuario' => $admin,
            'editado' => $editado,
            'nombre' => $anterior['nombre'] ?? $editado['nombre'],
            'email' => $anterior['email'] ?? $editado['email'],
            'error' => $error,
            'menuActivo' => 'usuarios',
        ]);
    }

    /** POST /usuarios/{id}/editar */
    public function actualizar(string $id): void
    {
        $admin = Auth::requerirAdmin();
        Auth::validarCsrf();

        $editado = $this->usuarioExistente((int) $id);
        $id = (int) $editado['id'];

        $nombre = trim(preg_replace('/\s+/u', ' ', (string) ($_POST['nombre'] ?? '')));
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));

        $error = null;
        if ($nombre === '' || mb_strlen($nombre) > 100) {
            $error = 'El nombre es obligatorio y no puede superar los 100 caracteres.';
        } elseif (mb_strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Escribe un correo válido.';
        } elseif (Usuario::emailEnUso($email, $id)) {
            $error = 'Ese correo ya lo usa otro usuario.';
        }

        if ($error !== null) {
            $_SESSION['error_usuario'] = $error;
            $_SESSION['anterior_usuario'] = ['nombre' => $nombre, 'email' => $email];
            Respuesta::redirigir("/usuarios/{$id}/editar");
        }

        Usuario::actualizarDatos($id, $nombre, $email);

        // Si el admin se editó a sí mismo, el menú debe mostrar el nombre nuevo
        if ($id === (int) $admin['id']) {
            $_SESSION['usuario']['nombre'] = $nombre;
            $_SESSION['usuario']['email'] = $email;
        }

        $_SESSION['aviso_usuarios'] = "Se guardaron los cambios de {$nombre}.";
        Respuesta::redirigir('/usuarios');
    }

    private function usuarioExistente(int $id): array
    {
        return Usuario::encontrar($id) ?? Respuesta::error(404, 'El usuario no existe.');
    }
}
