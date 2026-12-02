<?php
namespace App\Controllers;

use App\Core\Controller;

if (!defined('APP_ENTRY')) {
    http_response_code(404);
    exit;
}

class ProductsController extends Controller
{
    public function index()
    {
        $this->render('pages/products', array(
            'pageTitle' => 'محصولات هوشمند | AI Productivity Strategy',
            'pageDescription' => 'راهکارهای هوشمند برای تبدیل گفت‌وگو، دانش و کار روزمره به تصمیم و اقدام.',
            'activeNav' => 'products',
        ));
    }
}
