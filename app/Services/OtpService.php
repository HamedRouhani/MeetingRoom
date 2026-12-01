<?php
namespace App\Services;

use App\Core\Database;
use App\Core\Env;
use App\Models\OtpChallenge;
use App\Models\User;
use DomainException;
use RuntimeException;

if (!defined('APP_ENTRY')) {
    http_response_code(404);
    exit;
}

class OtpService
{
    private $db;
    private $challenges;

    public function __construct()
    {
        $this->db = Database::connection();
        $this->challenges = new OtpChallenge($this->db);
    }

    public function requestCode($mobile)
    {
        $cooldown = $this->positiveSetting('OTP_RESEND_SECONDS', 60, 3600);
        $hourlyLimit = $this->positiveSetting('OTP_MAX_PER_HOUR', 5, 20);
        $ttl = $this->positiveSetting('OTP_EXPIRES_SECONDS', 300, 1800);
        $maximumAttempts = $this->positiveSetting('OTP_MAX_ATTEMPTS', 5, 10);
        $this->challenges->enforceSendLimits($mobile, $cooldown, $hourlyLimit);

        $code = (string) random_int(10000, 99999);
        $hash = password_hash($code, PASSWORD_DEFAULT);
        if ($hash === false) {
            throw new RuntimeException('Could not protect the verification code.');
        }

        $expiresAt = gmdate('Y-m-d H:i:s', time() + $ttl);
        $challengeId = $this->challenges->create($mobile, $hash, $expiresAt);

        try {
            (new SmsIrClient())->sendVerificationCode($mobile, $code);
            if (!$this->challenges->setStatus($challengeId, 'sent')) {
                throw new RuntimeException('Could not activate the verification challenge.');
            }
        } catch (\Throwable $exception) {
            $this->challenges->setStatus($challengeId, 'failed');
            throw $exception;
        }

        return array('challenge_id' => $challengeId, 'expires_in' => $ttl, 'resend_in' => $cooldown, 'max_attempts' => $maximumAttempts);
    }

    public function verifyCode($challengeId, $mobile, $code)
    {
        $maximumAttempts = $this->positiveSetting('OTP_MAX_ATTEMPTS', 5, 10);
        $challenge = $this->challenges->find($challengeId, $mobile);

        if (!$challenge || $challenge['status'] !== 'sent' || (int) $challenge['is_unexpired'] !== 1) {
            throw new DomainException('کد واردشده منقضی شده است؛ کد تازه بگیرید.');
        }
        if ((int) $challenge['attempts'] >= $maximumAttempts) {
            throw new DomainException('تعداد تلاش‌های مجاز تمام شده است؛ کد تازه بگیرید.');
        }

        if (!password_verify($code, $challenge['code_hash'])) {
            $this->challenges->recordFailedAttempt($challengeId, $maximumAttempts);
            throw new DomainException('کد واردشده درست نیست.');
        }

        $this->db->beginTransaction();
        try {
            if (!$this->challenges->consume($challengeId, $maximumAttempts)) {
                $this->db->rollBack();
                throw new DomainException('این کد دیگر معتبر نیست؛ کد تازه بگیرید.');
            }

            $userId = (new User($this->db))->signInByMobile($mobile);
            $this->db->commit();
            return array('id' => $userId, 'mobile' => $mobile);
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    private function positiveSetting($name, $default, $maximum)
    {
        $value = (int) Env::get($name, (string) $default);
        return ($value < 1 || $value > $maximum) ? $default : $value;
    }
}
