<?php
namespace App\Core;

use PDO;
use RuntimeException;

if (!defined('APP_ENTRY')) {
    http_response_code(404);
    exit;
}

class Database
{
    private static $connection = null;

    public static function connection()
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $host = Env::get('DB_HOST');
        $name = Env::get('DB_NAME');
        $user = Env::get('DB_USER');
        $password = Env::get('DB_PASS');
        $port = Env::get('DB_PORT', '3306');
        $charset = Env::get('DB_CHARSET', 'utf8mb4');

        if (!$host || !$name || !$user || !preg_match('/^[0-9]+$/', (string) $port) || !preg_match('/^[A-Za-z0-9_]+$/', (string) $charset)) {
            throw new RuntimeException('Database settings are incomplete or invalid.');
        }

        $dsn = 'mysql:host=' . $host . ';port=' . $port . ';dbname=' . $name . ';charset=' . $charset;
        self::$connection = new PDO($dsn, $user, (string) $password, array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ));

        return self::$connection;
    }
}
