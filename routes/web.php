<?php
/**
 * Mapa de rutas: URL + método HTTP -> [Controlador, método].
 * Cada nueva pantalla se agrega aquí primero.
 */
use App\Controllers\{AdjuntoController, HomeController, LoginController, TareaController, UsuarioController};

// Autenticación
$router->get('/login',   [LoginController::class, 'formulario']);
$router->post('/login',  [LoginController::class, 'login']);
$router->post('/logout', [LoginController::class, 'logout']);

// Inicio (requiere sesión)
$router->get('/', [HomeController::class, 'index']);

// Módulo de tareas
$router->get('/tareas',      [TareaController::class, 'index']);
$router->get('/tareas/{id}/observaciones', [TareaController::class, 'observaciones']);
$router->get('/tareas/{id}',      [TareaController::class, 'ver']);
$router->post('/tareas',     [TareaController::class, 'crear']);
$router->post('/tareas/{id}/entregar', [TareaController::class, 'entregar']);
$router->post('/tareas/{id}/finalizar', [TareaController::class, 'finalizar']);
$router->post('/tareas/{id}/observaciones', [TareaController::class, 'observar']);
$router->get('/adjuntos/{id}', [AdjuntoController::class, 'descargar']);

$router->get('/tareas/{id}/editar', [TareaController::class, 'editar']);
$router->post('/tareas/{id}/editar', [TareaController::class, 'actualizar']);
$router->post('/tareas/{id}/cancelar', [TareaController::class, 'cancelar']);

// Administración de usuarios (solo admin; el controlador lo valida con Auth::requerirAdmin)
$router->get('/usuarios', [UsuarioController::class, 'index']);
$router->get('/usuarios/{id}/editar', [UsuarioController::class, 'editar']);
$router->post('/usuarios/{id}/editar', [UsuarioController::class, 'actualizar']);
