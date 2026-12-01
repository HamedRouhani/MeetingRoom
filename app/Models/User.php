<?php
namespace App\Models;

use PDO;

if (!defined('APP_ENTRY')) {
    http_response_code(404);
    exit;
}

class User
{
    private $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function signInByMobile($mobile)
    {
        $query = $this->db->prepare('INSERT INTO users (mobile, created_at, last_login_at) VALUES (?, UTC_TIMESTAMP(), UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id), last_login_at = UTC_TIMESTAMP()');
        $query->execute(array($mobile));
        return (int) $this->db->lastInsertId();
    }
}
