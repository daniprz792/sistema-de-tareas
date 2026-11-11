<?php
namespace App;

/**
 * Router mínimo. Las rutas se declaran en routes/web.php:
 *   $router->get('/tareas/{id}', [TareaController::class, 'ver']);
 * Los {parametros} llegan como argumentos string a la acción del controlador.
 */
final class Router
{
    private array $rutas = [];

    public function get(string $ruta, array $handler): void  { $this->rutas['GET'][$ruta] = $handler; }
    public function post(string $ruta, array $handler): void { $this->rutas['POST'][$ruta] = $handler; }

    public function despachar(string $metodo, string $uri): void
    {
        $path = (string) parse_url($uri, PHP_URL_PATH);

        // Quitar la carpeta base (/Ticket) para que las rutas se declaren como '/login'
        if (BASE_URL !== '' && stripos($path, BASE_URL) === 0) {
            $path = substr($path, strlen(BASE_URL));
        }
        $path = '/' . trim($path, '/');

        foreach ($this->rutas[$metodo] ?? [] as $patron => [$clase, $accion]) {
            $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $patron) . '$#';
            if (preg_match($regex, $path, $m)) {
                $params = array_values(array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY));
                (new $clase())->$accion(...$params);
                return;
            }
        }
        Respuesta::error(404, 'La página que buscas no existe.');
    }
}
