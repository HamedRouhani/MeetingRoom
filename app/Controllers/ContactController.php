<?php
namespace App\Controllers;

use App\Core\Controller;

if (!defined('APP_ENTRY')) {
    http_response_code(404);
    exit;
}

class ContactController extends Controller
{
    public function index()
    {
        $this->render('pages/contact', array(
            'pageTitle' => 'تماس با ما | AI Productivity Strategy',
            'pageDescription' => 'راه‌های تماس با AI Productivity Strategy؛ نشانی دفتر در تهران و شماره تماس.',
        ));
    }
}
