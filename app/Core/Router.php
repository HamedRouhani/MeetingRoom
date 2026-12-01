<?php
namespace App\Core;

if (!defined('APP_ENTRY')) {
    http_response_code(404);
    exit;
}

class Router
{
    private $routes = array();

    public function get($path, $handler)
    {
        $this->routes['GET ' . $this->normalizePath($path)] = $handler;
    }

    public function post($path, $handler)
    {
        $this->routes['POST ' . $this->normalizePath($path)] = $handler;
    }

    public function dispatch($method, $uri)
    {
        $path = parse_url($uri, PHP_URL_PATH);
        $route = strtoupper($method) . ' ' . $this->normalizePath($path);

        if (isset($this->routes[$route])) {
            call_user_func($this->routes[$route]);
            return;
        }

        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'صفحه پیدا نشد.';
    }

    private function normalizePath($path)
    {
        $normalized = '/' . trim((string) $path, '/');
        return $normalized === '/' ? '/' : rtrim($normalized, '/');
    }
}
