<?php
namespace App\Core;

if (!defined('APP_ENTRY')) {
    http_response_code(404);
    exit;
}

class Session
{
    public static function start()
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Lax');

        $https = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
            || stripos((string) Env::get('APP_URL', ''), 'https://') === 0;
        session_set_cookie_params(0, '/', '', $https, true);
        session_start();
    }
}
