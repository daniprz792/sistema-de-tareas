<?php
namespace App;

/** Formas de responder al navegador. Todas terminan la ejecución (never). */
final class Respuesta
{
    /**
     * Pinta una vista de src/Views dentro de un layout de src/Views/layouts.
     *   Respuesta::vista('home', ['usuario' => $u]);           -> Views/home.php en layouts/app.php
     *   Respuesta::vista('login/login', [...], 'invitado');    -> Views/login/login.php en layouts/invitado.php
     * Las claves de $datos llegan a la vista como variables ($usuario, $error, ...).
     */
    public static function vista(string $vista, array $datos = [], string $layout = 'app'): never
    {
        $datos += ['titulo' => '', 'csrf' => Auth::csrf(), 'usuario' => Auth::usuario()];

        // 1. Se renderiza la vista y se guarda en $contenido
        $contenido = self::renderizar(__DIR__ . "/Views/{$vista}.php", $datos);

        // 2. Se renderiza el layout, que imprime $contenido en su lugar
        echo self::renderizar(__DIR__ . "/Views/layouts/{$layout}.php", $datos + ['contenido' => $contenido]);
        exit;
    }

    /** Renderiza una vista como fragmento HTML, sin layout. */
    public static function fragmento(string $vista, array $datos = []): never
    {
        $datos += ['titulo' => '', 'csrf' => Auth::csrf(), 'usuario' => Auth::usuario()];
        echo self::renderizar(__DIR__ . "/Views/{$vista}.php", $datos);
        exit;
    }

    /** Respuesta::redirigir('/login') -> agrega la carpeta base sola (/Ticket/login). */
    public static function redirigir(string $ruta): never
    {
        header('Location: ' . url($ruta));
        exit;
    }

    /** Página de error en HTML (404, 403, 419...). */
    public static function error(int $codigo, string $mensaje): never
    {
        http_response_code($codigo);
        self::vista('error', ['titulo' => "Error {$codigo}", 'codigo' => $codigo, 'mensaje' => $mensaje], 'invitado');
    }

    /** Para endpoints que responden JSON (peticiones con fetch desde JS). */
    public static function json(array $data, int $codigo = 200): never
    {
        http_response_code($codigo);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    private static function renderizar(string $archivo, array $datos): string
    {
        if (!is_file($archivo)) {
            throw new \RuntimeException("No existe la vista: {$archivo}");
        }
        extract($datos, EXTR_SKIP);
        ob_start();
        require $archivo;
        return (string) ob_get_clean();
    }
}
