<?php
require dirname(__DIR__) . '/src/bootstrap.php';

$router = new App\Router();
require dirname(__DIR__) . '/routes/web.php';
$router->despachar($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);