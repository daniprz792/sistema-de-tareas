<?php
/**
 * Mapa de rutas: URL + método HTTP -> [Controlador, método].
 * Cada nueva pantalla se agrega aquí primero.
 */
use App\Controllers\{HomeController, LoginController};

// Autenticación
$router->get('/login',   [LoginController::class, 'formulario']);
$router->post('/login',  [LoginController::class, 'login']);
$router->post('/logout', [LoginController::class, 'logout']);

// Inicio (requiere sesión)
$router->get('/', [HomeController::class, 'index']);

// Siguiente módulo (ver _referencia_tareas/ y LEEME.md):
// $router->get('/tareas',      [TareaController::class, 'index']);
// $router->get('/tareas/{id}', [TareaController::class, 'ver']);
// $router->post('/tareas',     [TareaController::class, 'crear']);
