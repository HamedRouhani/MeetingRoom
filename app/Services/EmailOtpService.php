<?php
namespace App\Services;

use App\Core\Database;
use App\Core\Env;
use App\Models\EmailOtpChallenge;
use App\Models\User;
use DomainException;
use RuntimeException;

if (!defined('APP_ENTRY')) { http_response_code(404); exit; }

class EmailOtpService
{
    private $db;
    private $challenges;

    public function __construct()
    {
        $this->db = Database::connection();
        $this->challenges = new EmailOtpChallenge($this->db);
    }

    public function requestCode($email)
    {
        $cooldown = $this->setting('OTP_RESEND_SECONDS', 60, 3600);
        $limit = $this->setting('OTP_MAX_PER_HOUR', 5, 20);
        $ttl = $this->setting('OTP_EXPIRES_SECONDS', 300, 1800);
        $this->challenges->enforceSendLimits($email, $cooldown, $limit);
        $code = (string) random_int(10000, 99999);
        $hash = password_hash($code, PASSWORD_DEFAULT);
        if ($hash === false) throw new RuntimeException('Could not protect the email verification code.');

        $id = $this->challenges->create($email, $hash, gmdate('Y-m-d H:i:s', time() + $ttl));
        try {
            $this->sendMail($email, $code, $ttl);
            if (!$this->challenges->setStatus($id, 'sent')) throw new RuntimeException('Could not activate the email verification challenge.');
        } catch (\Throwable $exception) {
            $this->challenges->setStatus($id, 'failed');
            throw $exception;
        }
        return array('challenge_id' => $id, 'expires_in' => $ttl);
    }

    public function verifyCode($id, $email, $code)
    {
        $maximum = $this->setting('OTP_MAX_ATTEMPTS', 5, 10);
        $challenge = $this->challenges->find($id, $email);
        if (!$challenge || $challenge['status'] !== 'sent' || (int) $challenge['is_unexpired'] !== 1) throw new DomainException('کد واردشده منقضی شده است؛ کد تازه بگیرید.');
        if ((int) $challenge['attempts'] >= $maximum) throw new DomainException('تعداد تلاش‌های مجاز تمام شده است؛ کد تازه بگیرید.');
        if (!password_verify($code, $challenge['code_hash'])) {
            $this->challenges->recordFailedAttempt($id, $maximum);
            throw new DomainException('کد واردشده درست نیست.');
        }

        $this->db->beginTransaction();
        try {
            if (!$this->challenges->consume($id, $maximum)) {
                $this->db->rollBack();
                throw new DomainException('این کد دیگر معتبر نیست؛ کد تازه بگیرید.');
            }
            $userId = (new User($this->db))->signInByEmail($email);
            $this->db->commit();
            return array('id' => $userId, 'email' => $email);
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $exception;
        }
    }

    private function sendMail($email, $code, $ttl)
    {
        $from = trim((string) Env::get('MAIL_FROM', ''));
        $name = trim((string) Env::get('MAIL_FROM_NAME', 'AI Productivity Strategy'));
        if (!function_exists('mail') || !filter_var($from, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $name)) {
            throw new RuntimeException('Email delivery is not configured on this server.');
        }
        $subject = '=?UTF-8?B?' . base64_encode('کد ورود | AI Productivity Strategy') . '?=';
        $minutes = (int) ceil($ttl / 60);
        $plainText = "AI PRODUCTIVITY STRATEGY\r\n\r\nکد ورود شما\r\n" . $code . "\r\n\r\nاین کد تا " . $minutes . " دقیقه معتبر است.\r\nاگر شما درخواست ورود نداده‌اید، این پیام را نادیده بگیرید.";
        $html = $this->buildEmailHtml($code, $minutes);
        $boundary = '=_aps_' . bin2hex(random_bytes(16));
        $encodedName = '=?UTF-8?B?' . base64_encode($name) . '?=';
        $headers = 'From: ' . $encodedName . ' <' . $from . ">\r\nMIME-Version: 1.0\r\nContent-Type: multipart/alternative; boundary=\"" . $boundary . "\"";
        $body = '--' . $boundary . "\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($plainText), 76, "\r\n")
            . '--' . $boundary . "\r\n"
            . "Content-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($html), 76, "\r\n")
            . '--' . $boundary . "--\r\n";
        if (!mail($email, $subject, $body, $headers)) throw new RuntimeException('Email OTP delivery failed.');
    }

    private function buildEmailHtml($code, $minutes)
    {
        $safeCode = htmlspecialchars((string) $code, ENT_QUOTES, 'UTF-8');
        $safeMinutes = (int) $minutes;

        return '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="x-apple-disable-message-reformatting"><title>کد ورود</title></head>'
            . '<body style="margin:0;padding:0;background-color:#f3f6f3;font-family:Tahoma,Arial,sans-serif;color:#183239;-webkit-text-size-adjust:100%;-ms-text-size-adjust:100%;">'
            . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f3f6f3;width:100%;"><tr><td align="center" style="padding:32px 14px;">'
            . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:560px;background-color:#ffffff;border:1px solid #dce7e0;border-radius:18px;overflow:hidden;">'
            . '<tr><td style="height:6px;background-color:#147c72;font-size:0;line-height:0;">&nbsp;</td></tr>'
            . '<tr><td align="center" style="padding:30px 28px 12px;"><table role="presentation" cellspacing="0" cellpadding="0" border="0"><tr>'
            . '<td align="center" width="38" height="38" style="width:38px;height:38px;border:1px solid #147c72;border-radius:12px;color:#147c72;font-size:18px;font-weight:bold;">AI</td>'
            . '<td style="padding-right:10px;text-align:right;"><div style="font-family:Tahoma,Arial,sans-serif;font-size:13px;line-height:1.5;font-weight:bold;letter-spacing:.3px;color:#183239;">AI PRODUCTIVITY</div><div style="font-family:Tahoma,Arial,sans-serif;font-size:10px;line-height:1.5;letter-spacing:2px;color:#6c817c;">STRATEGY</div></td>'
            . '</tr></table></td></tr>'
            . '<tr><td align="center" style="padding:20px 28px 6px;"><div style="font-family:Tahoma,Arial,sans-serif;font-size:23px;line-height:1.7;font-weight:bold;color:#183239;">کد ورود شما</div><div style="font-family:Tahoma,Arial,sans-serif;font-size:14px;line-height:1.9;color:#71817d;">برای ورود امن به محیط کاربری</div></td></tr>'
            . '<tr><td align="center" style="padding:18px 28px 12px;"><table role="presentation" cellspacing="0" cellpadding="0" border="0" style="background-color:#eff6f1;border:1px solid #d9e9df;border-radius:13px;"><tr><td dir="ltr" style="padding:14px 30px;font-family:Tahoma,Arial,sans-serif;font-size:34px;line-height:1.4;font-weight:bold;letter-spacing:9px;color:#147c72;">' . $safeCode . '</td></tr></table></td></tr>'
            . '<tr><td align="center" style="padding:8px 28px 24px;font-family:Tahoma,Arial,sans-serif;font-size:13px;line-height:2;color:#667a75;">این کد تا <strong style="color:#183239;">' . $safeMinutes . ' دقیقه</strong> معتبر است.</td></tr>'
            . '<tr><td style="padding:0 28px;"><div style="height:1px;background-color:#e8eeea;font-size:0;line-height:0;">&nbsp;</div></td></tr>'
            . '<tr><td align="center" style="padding:20px 28px 28px;font-family:Tahoma,Arial,sans-serif;font-size:12px;line-height:2;color:#71817d;">اگر شما درخواست ورود نداده‌اید، این پیام را نادیده بگیرید.<br><span style="color:#147c72;font-weight:bold;">هوشمندتر کار کنید، هدفمندتر پیش بروید.</span></td></tr>'
            . '</table><div style="padding:16px 10px 0;font-family:Tahoma,Arial,sans-serif;font-size:10px;line-height:1.8;color:#82918d;">این پیام به‌صورت خودکار برای ورود به AI Productivity Strategy ارسال شده است.</div>'
            . '</td></tr></table></body></html>';
    }

    private function setting($key, $default, $maximum)
    {
        $value = (int) Env::get($key, (string) $default);
        return ($value < 1 || $value > $maximum) ? $default : $value;
    }
}
