<?php
namespace App\Models;

use DomainException;
use PDO;

if (!defined('APP_ENTRY')) {
    http_response_code(404);
    exit;
}

class OtpChallenge
{
    private $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function enforceSendLimits($mobile, $cooldownSeconds, $hourlyLimit)
    {
        $latest = $this->db->prepare('SELECT TIMESTAMPDIFF(SECOND, created_at, UTC_TIMESTAMP()) AS age FROM otp_challenges WHERE mobile = ? ORDER BY id DESC LIMIT 1');
        $latest->execute(array($mobile));
        $row = $latest->fetch();
        if ($row && (int) $row['age'] < $cooldownSeconds) {
            throw new DomainException('برای دریافت کد بعدی کمی صبر کنید.');
        }

        $count = $this->db->prepare('SELECT COUNT(*) FROM otp_challenges WHERE mobile = ? AND created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 HOUR)');
        $count->execute(array($mobile));
        if ((int) $count->fetchColumn() >= $hourlyLimit) {
            throw new DomainException('تعداد درخواست‌ها برای این شماره به سقف مجاز رسیده است. بعداً دوباره تلاش کنید.');
        }
    }

    public function create($mobile, $codeHash, $expiresAt)
    {
        $expirePrevious = $this->db->prepare("UPDATE otp_challenges SET status = 'expired' WHERE mobile = ? AND status IN ('pending', 'sent')");
        $expirePrevious->execute(array($mobile));

        $insert = $this->db->prepare("INSERT INTO otp_challenges (mobile, code_hash, status, attempts, expires_at, created_at) VALUES (?, ?, 'pending', 0, ?, UTC_TIMESTAMP())");
        $insert->execute(array($mobile, $codeHash, $expiresAt));
        return (int) $this->db->lastInsertId();
    }

    public function setStatus($id, $status)
    {
        if (!in_array($status, array('sent', 'failed', 'expired'), true)) {
            return false;
        }

        $update = $this->db->prepare("UPDATE otp_challenges SET status = ? WHERE id = ? AND status = 'pending'");
        $update->execute(array($status, $id));
        return $update->rowCount() === 1;
    }

    public function find($id, $mobile)
    {
        $query = $this->db->prepare('SELECT id, mobile, code_hash, status, attempts, (expires_at > UTC_TIMESTAMP()) AS is_unexpired FROM otp_challenges WHERE id = ? AND mobile = ? LIMIT 1');
        $query->execute(array($id, $mobile));
        return $query->fetch();
    }

    public function recordFailedAttempt($id, $maximumAttempts)
    {
        $update = $this->db->prepare("UPDATE otp_challenges SET attempts = attempts + 1, status = IF(attempts + 1 >= ?, 'expired', status) WHERE id = ? AND status = 'sent' AND expires_at > UTC_TIMESTAMP() AND attempts < ?");
        $update->execute(array($maximumAttempts, $id, $maximumAttempts));
        return $update->rowCount() === 1;
    }

    public function consume($id, $maximumAttempts)
    {
        $update = $this->db->prepare("UPDATE otp_challenges SET status = 'used', consumed_at = UTC_TIMESTAMP() WHERE id = ? AND status = 'sent' AND expires_at > UTC_TIMESTAMP() AND attempts < ?");
        $update->execute(array($id, $maximumAttempts));
        return $update->rowCount() === 1;
    }
}
