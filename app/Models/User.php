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

    public function signInByEmail($email)
    {
        $query = $this->db->prepare('INSERT INTO users (mobile, email, created_at, last_login_at) VALUES (NULL, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id), last_login_at = UTC_TIMESTAMP()');
        $query->execute(array($email));
        return (int) $this->db->lastInsertId();
    }

    public function signInByGoogle($googleSubject, $email)
    {
        $query = $this->db->prepare('SELECT id, email FROM users WHERE google_sub = ? LIMIT 1');
        $query->execute(array($googleSubject));
        $user = $query->fetch();
        if ($user) {
            $query = $this->db->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
            $query->execute(array($email, $user['id']));
            if ($query->fetch()) {
                throw new \DomainException('این ایمیل پیش‌تر با روش دیگری ثبت شده است؛ ابتدا با همان روش وارد شوید.');
            }
            $update = $this->db->prepare('UPDATE users SET email = ?, last_login_at = UTC_TIMESTAMP() WHERE id = ?');
            $update->execute(array($email, $user['id']));
            return (int) $user['id'];
        }

        $query = $this->db->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $query->execute(array($email));
        if ($query->fetch()) {
            throw new \DomainException('این ایمیل پیش‌تر با روش دیگری ثبت شده است؛ ابتدا با همان روش وارد شوید.');
        }

        $insert = $this->db->prepare('INSERT INTO users (mobile, email, google_sub, created_at, last_login_at) VALUES (NULL, ?, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP())');
        $insert->execute(array($email, $googleSubject));
        return (int) $this->db->lastInsertId();
    }
}
