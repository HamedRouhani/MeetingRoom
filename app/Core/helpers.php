<?php

if (!defined('APP_ENTRY')) {
    http_response_code(404);
    exit;
}

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function persian_digits($value)
{
    return strtr((string) $value, array('0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹'));
}

function csrf_token()
{
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf_token'];
}

function csrf_field()
{
    echo '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_is_valid($token)
{
    return isset($_SESSION['_csrf_token']) && is_string($token) && hash_equals($_SESSION['_csrf_token'], $token);
}

function redirect_to($path)
{
    header('Location: ' . $path, true, 303);
    exit;
}

function flash_message($type, $message)
{
    $_SESSION['_flash'] = array('type' => $type, 'message' => $message);
}

function pull_flash_message()
{
    if (empty($_SESSION['_flash'])) {
        return null;
    }

    $message = $_SESSION['_flash'];
    unset($_SESSION['_flash']);
    return $message;
}

function destroy_session()
{
    $_SESSION = array();
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}
