<?php
namespace App\Modules\SmartMeetings\Controllers;

use App\Core\Controller;

if (!defined('APP_ENTRY')) {
    http_response_code(404);
    exit;
}

class SmartMeetingsController extends Controller
{
    public function overview()
    {
        $this->render('modules/smart_meetings', array(
            'pageTitle' => 'جلسه‌یار هوشمند | AI Productivity Strategy',
            'pageDescription' => 'از آماده‌سازی جلسه تا ثبت تصمیم‌ها و پیگیری اقدام‌ها؛ جلسه‌یار هوشمند در مسیر توسعه است.',
            'activeNav' => 'products',
        ));
    }

    public function begin($intent)
    {
        $destinations = array(
            'create' => 'ساخت جلسه',
            'join' => 'پیوستن به جلسه',
        );
        if (!isset($destinations[$intent])) {
            http_response_code(404);
            return;
        }

        if (empty($_SESSION['user_id'])) {
            $target = '/smart-meetings/start/' . $intent;
            $_SESSION['auth_return_to'] = $target;
            $_SESSION['auth_return_started_at'] = time();
            redirect_to('/login?next=' . rawurlencode($target));
        }

        $this->render('modules/smart_meeting_start', array(
            'pageTitle' => $destinations[$intent] . ' | جلسه‌یار هوشمند',
            'pageDescription' => 'مسیر ' . $destinations[$intent] . ' در جلسه‌یار هوشمند.',
            'intent' => $intent,
            'intentLabel' => $destinations[$intent],
            'activeNav' => 'products',
        ));
    }
}
