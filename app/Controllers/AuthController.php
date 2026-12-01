<?php
namespace App\Controllers;

use App\Core\Controller;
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
        if (!empty($_SESSION['user_id'])) {
            redirect_to('/account');
        }

        $this->render('pages/login', array(
            'flash' => pull_flash_message(),
            'challengeId' => isset($_SESSION['otp_challenge_id']) ? (int) $_SESSION['otp_challenge_id'] : 0,
            'mobile' => isset($_SESSION['otp_mobile']) ? $_SESSION['otp_mobile'] : '',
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
            $_SESSION['login_success'] = true;
            unset($_SESSION['otp_challenge_id'], $_SESSION['otp_mobile']);
            redirect_to('/account');
        } catch (DomainException $exception) {
            flash_message('error', $exception->getMessage());
        } catch (Throwable $exception) {
            $errorCode = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $exception->getCode());
            error_log('OTP verification failed (' . get_class($exception) . ', code=' . $errorCode . ').');
            flash_message('error', 'بررسی کد انجام نشد. لطفاً دوباره تلاش کنید.');
        }

        redirect_to('/login');
    }

    public function account()
    {
        if (empty($_SESSION['user_id'])) {
            flash_message('error', 'برای ورود به محیط کاربری ابتدا شمارهٔ موبایل خود را تأیید کنید.');
            redirect_to('/login');
        }

        $justLoggedIn = !empty($_SESSION['login_success']);
        unset($_SESSION['login_success']);

        $this->render('pages/account', array(
            'mobile' => isset($_SESSION['user_mobile']) ? $_SESSION['user_mobile'] : '',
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
