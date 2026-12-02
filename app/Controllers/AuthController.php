<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Models\User;
use App\Services\EmailOtpService;
use App\Services\GoogleOAuthService;
use App\Services\OtpService;
use DomainException;
use Throwable;

if (!defined('APP_ENTRY')) {
    http_response_code(404);
    exit;
}

class AuthController extends Controller
{
    public function login()
    {
        $this->rememberAuthReturnTarget();
        if (!empty($_SESSION['user_id'])) {
            $this->redirectAfterLogin();
        }

        $this->render('pages/login', array(
            'flash' => pull_flash_message(),
            'authContext' => $this->authContextLabel(),
            'challengeId' => isset($_SESSION['otp_challenge_id']) ? (int) $_SESSION['otp_challenge_id'] : 0,
            'mobile' => isset($_SESSION['otp_mobile']) ? $_SESSION['otp_mobile'] : '',
            'emailChallengeId' => isset($_SESSION['email_otp_challenge_id']) ? (int) $_SESSION['email_otp_challenge_id'] : 0,
            'email' => isset($_SESSION['email_otp_address']) ? $_SESSION['email_otp_address'] : '',
            'activeMethod' => (!empty($_SESSION['email_otp_challenge_id']) || (isset($_GET['method']) && $_GET['method'] === 'email')) ? 'email' : 'mobile',
        ));
    }

    public function sendCode()
    {
        $this->requireCsrf();
        $mobile = $this->normalizeMobile(isset($_POST['mobile']) ? $_POST['mobile'] : '');
        if ($mobile === null) {
            flash_message('error', 'شمارهٔ موبایل معتبر نیست. شماره را به شکل ۰۹۱۲۳۴۵۶۷۸۹ وارد کنید.');
            redirect_to('/login');
        }

        try {
            $result = (new OtpService())->requestCode($mobile);
            $_SESSION['otp_challenge_id'] = $result['challenge_id'];
            $_SESSION['otp_mobile'] = $mobile;
            flash_message('success', 'درخواست ارسال کد ثبت شد. چند لحظه منتظر بمانید و پیامک را بررسی کنید.');
        } catch (DomainException $exception) {
            flash_message('error', $exception->getMessage());
        } catch (Throwable $exception) {
            $errorCode = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $exception->getCode());
            error_log('OTP request failed (' . get_class($exception) . ', code=' . $errorCode . ').');
            flash_message('error', 'ارسال پیامک انجام نشد. تنظیمات SMS.ir یا اتصال سرور را بررسی کنید.');
        }

        redirect_to('/login');
    }

    public function verifyCode()
    {
        $this->requireCsrf();
        $challengeId = isset($_SESSION['otp_challenge_id']) ? (int) $_SESSION['otp_challenge_id'] : 0;
        $mobile = isset($_SESSION['otp_mobile']) ? $_SESSION['otp_mobile'] : '';
        $code = isset($_POST['code']) ? trim((string) $_POST['code']) : '';
        $code = $this->toEnglishDigits($code);

        if ($challengeId < 1 || !preg_match('/^[0-9]{5}$/', $code)) {
            flash_message('error', 'کد پنج‌رقمی معتبر را وارد کنید.');
            redirect_to('/login');
        }

        try {
            $user = (new OtpService())->verifyCode($challengeId, $mobile, $code);
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_mobile'] = $user['mobile'];
            $_SESSION['user_identifier'] = $user['mobile'];
            $_SESSION['login_success'] = true;
            unset($_SESSION['otp_challenge_id'], $_SESSION['otp_mobile']);
            $this->redirectAfterLogin();
        } catch (DomainException $exception) {
            flash_message('error', $exception->getMessage());
        } catch (Throwable $exception) {
            $errorCode = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $exception->getCode());
            error_log('OTP verification failed (' . get_class($exception) . ', code=' . $errorCode . ').');
            flash_message('error', 'بررسی کد انجام نشد. لطفاً دوباره تلاش کنید.');
        }

        redirect_to('/login');
    }

    public function sendEmailCode()
    {
        $this->requireCsrf();
        $email = strtolower(trim(isset($_POST['email']) ? (string) $_POST['email'] : ''));
        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash_message('error', 'نشانی ایمیل معتبر وارد کنید.');
            redirect_to('/login?method=email');
        }

        try {
            $result = (new EmailOtpService())->requestCode($email);
            $_SESSION['email_otp_challenge_id'] = $result['challenge_id'];
            $_SESSION['email_otp_address'] = $email;
            flash_message('success', 'کد ورود به ایمیل شما ارسال شد. پوشهٔ هرزنامه را هم بررسی کنید.');
        } catch (DomainException $exception) {
            flash_message('error', $exception->getMessage());
        } catch (Throwable $exception) {
            error_log('Email OTP request failed (' . get_class($exception) . ').');
            flash_message('error', 'ارسال ایمیل انجام نشد. پیکربندی ایمیل هاست را بررسی کنید.');
        }
        redirect_to('/login?method=email');
    }

    public function verifyEmailCode()
    {
        $this->requireCsrf();
        $challengeId = isset($_SESSION['email_otp_challenge_id']) ? (int) $_SESSION['email_otp_challenge_id'] : 0;
        $email = isset($_SESSION['email_otp_address']) ? $_SESSION['email_otp_address'] : '';
        $code = $this->toEnglishDigits(trim(isset($_POST['code']) ? (string) $_POST['code'] : ''));
        if ($challengeId < 1 || !preg_match('/^[0-9]{5}$/', $code)) {
            flash_message('error', 'کد پنج‌رقمی معتبر را وارد کنید.');
            redirect_to('/login?method=email');
        }

        try {
            $user = (new EmailOtpService())->verifyCode($challengeId, $email, $code);
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_identifier'] = $user['email'];
            $_SESSION['login_success'] = true;
            unset($_SESSION['email_otp_challenge_id'], $_SESSION['email_otp_address']);
            $this->redirectAfterLogin();
        } catch (DomainException $exception) {
            flash_message('error', $exception->getMessage());
        } catch (Throwable $exception) {
            error_log('Email OTP verification failed (' . get_class($exception) . ').');
            flash_message('error', 'بررسی کد ایمیل انجام نشد. لطفاً دوباره تلاش کنید.');
        }
        redirect_to('/login?method=email');
    }

    public function googleStart()
    {
        if (!empty($_SESSION['user_id'])) redirect_to('/account');
        try {
            $state = bin2hex(random_bytes(32));
            $_SESSION['google_oauth_state'] = $state;
            $_SESSION['google_oauth_started_at'] = time();
            $url = (new GoogleOAuthService())->authorizationUrl($state);
            header('Location: ' . $url, true, 302);
            exit;
        } catch (Throwable $exception) {
            unset($_SESSION['google_oauth_state'], $_SESSION['google_oauth_started_at']);
            error_log('Google OAuth start failed (' . get_class($exception) . ').');
            flash_message('error', 'ورود با گوگل هنوز پیکربندی نشده است. تنظیمات OAuth را بررسی کنید.');
            redirect_to('/login');
        }
    }

    public function googleCallback()
    {
        $expectedState = isset($_SESSION['google_oauth_state']) ? (string) $_SESSION['google_oauth_state'] : '';
        $startedAt = isset($_SESSION['google_oauth_started_at']) ? (int) $_SESSION['google_oauth_started_at'] : 0;
        $receivedState = isset($_GET['state']) ? (string) $_GET['state'] : '';
        unset($_SESSION['google_oauth_state'], $_SESSION['google_oauth_started_at']);

        if ($expectedState === '' || $receivedState === '' || !hash_equals($expectedState, $receivedState) || $startedAt < time() - 600 || $startedAt > time()) {
            flash_message('error', 'درخواست ورود گوگل معتبر یا به‌روز نیست؛ دوباره تلاش کنید.');
            redirect_to('/login');
        }
        if (!empty($_GET['error'])) {
            flash_message('error', 'ورود با گوگل لغو شد.');
            redirect_to('/login');
        }

        $code = isset($_GET['code']) ? (string) $_GET['code'] : '';
        if ($code === '' || strlen($code) > 4096) {
            flash_message('error', 'پاسخ ورود گوگل کامل نبود؛ دوباره تلاش کنید.');
            redirect_to('/login');
        }

        $callbackPhase = 'google_exchange';
        try {
            $identity = (new GoogleOAuthService())->verifiedIdentity($code);
            $callbackPhase = 'user_record';
            $userId = (new User(Database::connection()))->signInByGoogle($identity['subject'], $identity['email']);
            session_regenerate_id(true);
            $_SESSION['user_id'] = $userId;
            $_SESSION['user_email'] = $identity['email'];
            $_SESSION['user_identifier'] = $identity['email'];
            $_SESSION['login_success'] = true;
            unset($_SESSION['user_mobile'], $_SESSION['otp_challenge_id'], $_SESSION['otp_mobile'], $_SESSION['email_otp_challenge_id'], $_SESSION['email_otp_address']);
            $this->redirectAfterLogin();
        } catch (DomainException $exception) {
            flash_message('error', $exception->getMessage());
        } catch (Throwable $exception) {
            error_log('Google OAuth callback failed (phase=' . $callbackPhase . ', class=' . get_class($exception) . ', code=' . $exception->getCode() . ').');
            flash_message('error', 'تأیید حساب گوگل انجام نشد. لطفاً دوباره تلاش کنید.');
        }
        redirect_to('/login');
    }

    public function account()
    {
        if (empty($_SESSION['user_id'])) {
            flash_message('error', 'برای ورود به محیط کاربری ابتدا یکی از روش‌های ورود را تکمیل کنید.');
            redirect_to('/login');
        }

        $justLoggedIn = !empty($_SESSION['login_success']);
        unset($_SESSION['login_success']);

        $this->render('pages/account', array(
            'mobile' => isset($_SESSION['user_mobile']) ? $_SESSION['user_mobile'] : '',
            'identity' => isset($_SESSION['user_identifier']) ? $_SESSION['user_identifier'] : (isset($_SESSION['user_mobile']) ? $_SESSION['user_mobile'] : ''),
            'showLoginSuccess' => $justLoggedIn,
        ));
    }

    public function logout()
    {
        $this->requireCsrf();
        destroy_session();
        redirect_to('/');
    }

    private function requireCsrf()
    {
        $token = isset($_POST['_csrf']) ? $_POST['_csrf'] : null;
        if (!csrf_is_valid($token)) {
            http_response_code(419);
            $this->render('pages/error', array('message' => 'نشست شما معتبر نیست. صفحه را تازه کنید و دوباره تلاش کنید.'));
            exit;
        }
    }

    private function rememberAuthReturnTarget()
    {
        $allowed = array('/smart-meetings/start/create', '/smart-meetings/start/join', '/smart-meetings/create');
        $target = isset($_GET['next']) ? (string) $_GET['next'] : '';
        if (in_array($target, $allowed, true)) {
            $_SESSION['auth_return_to'] = $target;
            $_SESSION['auth_return_started_at'] = time();
        }
    }

    private function authContextLabel()
    {
        $target = $this->pendingAuthReturnTarget();
        if ($target === '') {
            return '';
        }
        return in_array($target, array('/smart-meetings/start/create', '/smart-meetings/create'), true)
            ? 'برای شروع ساخت جلسه وارد شوید.'
            : 'برای ادامهٔ پیوستن به جلسه وارد شوید.';
    }

    private function pendingAuthReturnTarget()
    {
        $allowed = array('/smart-meetings/start/create', '/smart-meetings/start/join', '/smart-meetings/create');
        $target = isset($_SESSION['auth_return_to']) ? (string) $_SESSION['auth_return_to'] : '';
        $startedAt = isset($_SESSION['auth_return_started_at']) ? (int) $_SESSION['auth_return_started_at'] : 0;
        if (!in_array($target, $allowed, true) || $startedAt < time() - 1800 || $startedAt > time()) {
            unset($_SESSION['auth_return_to'], $_SESSION['auth_return_started_at']);
            return '';
        }
        return $target;
    }

    private function redirectAfterLogin()
    {
        $target = $this->pendingAuthReturnTarget();
        unset($_SESSION['auth_return_to'], $_SESSION['auth_return_started_at']);
        if ($target !== '') {
            unset($_SESSION['login_success']);
            redirect_to($target);
        }
        redirect_to('/account');
    }

    private function normalizeMobile($value)
    {
        $mobile = preg_replace('/[\s\-()]+/u', '', $this->toEnglishDigits((string) $value));
        if (strpos($mobile, '+98') === 0) {
            $mobile = '0' . substr($mobile, 3);
        } elseif (strpos($mobile, '0098') === 0) {
            $mobile = '0' . substr($mobile, 4);
        } elseif (strpos($mobile, '98') === 0 && strlen($mobile) === 12) {
            $mobile = '0' . substr($mobile, 2);
        } elseif (preg_match('/^9[0-9]{9}$/', $mobile)) {
            $mobile = '0' . $mobile;
        }

        return preg_match('/^09[0-9]{9}$/', $mobile) ? $mobile : null;
    }

    private function toEnglishDigits($value)
    {
        return strtr($value, array(
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ));
    }
}
