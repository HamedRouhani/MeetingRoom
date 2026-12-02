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
}
