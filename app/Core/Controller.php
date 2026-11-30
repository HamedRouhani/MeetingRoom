<?php
namespace App\Core;

if (!defined('APP_ENTRY')) {
    http_response_code(404);
    exit;
}

abstract class Controller
{
    protected function render($view, $data = array())
    {
        if (!preg_match('/^[a-zA-Z0-9_\/-]+$/', $view) || strpos($view, '..') !== false) {
            http_response_code(500);
            echo 'مسیر قالب معتبر نیست.';
            return;
        }

        foreach ($data as $key => $value) {
            if (preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $key)) {
                ${$key} = $value;
            }
        }

        $contentView = dirname(__DIR__) . '/Views/' . $view . '.php';
        if (!is_file($contentView)) {
            http_response_code(500);
            echo 'قالب صفحه در دسترس نیست.';
            return;
        }

        require dirname(__DIR__) . '/Views/layouts/main.php';
    }
}
