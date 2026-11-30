<?php

if (!defined('APP_ENTRY')) {
    http_response_code(404);
    exit;
}

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
