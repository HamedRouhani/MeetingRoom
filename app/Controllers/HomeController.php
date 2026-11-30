<?php
namespace App\Controllers;

use App\Core\Controller;

if (!defined('APP_ENTRY')) {
    http_response_code(404);
    exit;
}

class HomeController extends Controller
{
    public function index()
    {
        $this->render('pages/home');
    }
}
