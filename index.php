<?php
define('APP_ENTRY', true);

require_once __DIR__ . '/app/Core/Router.php';
require_once __DIR__ . '/app/Core/Controller.php';
require_once __DIR__ . '/app/Core/helpers.php';
require_once __DIR__ . '/app/Controllers/HomeController.php';

$router = new App\Core\Router();
$router->get('/', function () {
    $controller = new App\Controllers\HomeController();
    $controller->index();
});

$method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';
$uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/';
$router->dispatch($method, $uri);
