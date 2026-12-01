<?php
namespace App\Models;

use DomainException;
use PDO;

if (!defined('APP_ENTRY')) { http_response_code(404); exit; }

class EmailOtpChallenge
{
    private $db;

    public function __construct(PDO $db) { $this->db = $db; }

    public function enforceSendLimits($email, $cooldown, $hourlyLimit)
    {
        $query = $this->db->prepare('SELECT TIMESTAMPDIFF(SECOND, created_at, UTC_TIMESTAMP()) AS age FROM email_otp_challenges WHERE email = ? ORDER BY id DESC LIMIT 1');
        $query->execute(array($email));
        $latest = $query->fetch();
        if ($latest && (int) $latest['age'] < $cooldown) throw new DomainException('برای دریافت کد بعدی کمی صبر کنید.');

        $query = $this->db->prepare('SELECT COUNT(*) FROM email_otp_challenges WHERE email = ? AND created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 HOUR)');
        $query->execute(array($email));
        if ((int) $query->fetchColumn() >= $hourlyLimit) throw new DomainException('تعداد درخواست‌ها برای این ایمیل به سقف مجاز رسیده است. بعداً دوباره تلاش کنید.');
    }

    public function create($email, $hash, $expiresAt)
    {
        $query = $this->db->prepare("UPDATE email_otp_challenges SET status = 'expired' WHERE email = ? AND status IN ('pending', 'sent')");
        $query->execute(array($email));
        $query = $this->db->prepare("INSERT INTO email_otp_challenges (email, code_hash, status, attempts, expires_at, created_at) VALUES (?, ?, 'pending', 0, ?, UTC_TIMESTAMP())");
        $query->execute(array($email, $hash, $expiresAt));
        return (int) $this->db->lastInsertId();
    }

    public function setStatus($id, $status)
    {
        if (!in_array($status, array('sent', 'failed', 'expired'), true)) return false;
        $query = $this->db->prepare("UPDATE email_otp_challenges SET status = ? WHERE id = ? AND status = 'pending'");
        $query->execute(array($status, $id));
        return $query->rowCount() === 1;
    }

    public function find($id, $email)
    {
        $query = $this->db->prepare('SELECT id, email, code_hash, status, attempts, (expires_at > UTC_TIMESTAMP()) AS is_unexpired FROM email_otp_challenges WHERE id = ? AND email = ? LIMIT 1');
        $query->execute(array($id, $email));
        return $query->fetch();
    }

    public function recordFailedAttempt($id, $maximum)
    {
        $query = $this->db->prepare("UPDATE email_otp_challenges SET attempts = attempts + 1, status = IF(attempts + 1 >= ?, 'expired', status) WHERE id = ? AND status = 'sent' AND expires_at > UTC_TIMESTAMP() AND attempts < ?");
        $query->execute(array($maximum, $id, $maximum));
        return $query->rowCount() === 1;
    }

    public function consume($id, $maximum)
    {
        $query = $this->db->prepare("UPDATE email_otp_challenges SET status = 'used', consumed_at = UTC_TIMESTAMP() WHERE id = ? AND status = 'sent' AND expires_at > UTC_TIMESTAMP() AND attempts < ?");
        $query->execute(array($id, $maximum));
        return $query->rowCount() === 1;
    }
}
