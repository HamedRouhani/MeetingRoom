<?php
namespace App\Core;

if (!defined('APP_ENTRY')) {
    http_response_code(404);
    exit;
}

class Env
{
    private static $values = null;

    public static function get($key, $default = null)
    {
        self::load();

        $systemValue = getenv($key);
        if ($systemValue !== false) {
            return $systemValue;
        }

        return array_key_exists($key, self::$values) ? self::$values[$key] : $default;
    }

    private static function load()
    {
        if (self::$values !== null) {
            return;
        }

        self::$values = array();
        $path = dirname(__DIR__, 2) . '/.env';
        if (!is_file($path) || !is_readable($path)) {
            return;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') {
                continue;
            }

            if (!preg_match('/^([A-Za-z_][A-Za-z0-9_]*)\s*=\s*(.*)$/', $line, $match)) {
                continue;
            }

            $value = trim($match[2]);
            $length = strlen($value);
            if ($length >= 2 && (($value[0] === '"' && $value[$length - 1] === '"') || ($value[0] === "'" && $value[$length - 1] === "'"))) {
                $value = substr($value, 1, -1);
            }

            self::$values[$match[1]] = $value;
        }
    }
}
