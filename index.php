<?php
define('APP_ENTRY', true);

require_once __DIR__ . '/app/Core/Router.php';
require_once __DIR__ . '/app/Core/Controller.php';
require_once __DIR__ . '/app/Core/helpers.php';
require_once __DIR__ . '/app/Core/Env.php';
require_once __DIR__ . '/app/Core/Database.php';
require_once __DIR__ . '/app/Core/Session.php';
require_once __DIR__ . '/app/Models/OtpChallenge.php';
require_once __DIR__ . '/app/Models/EmailOtpChallenge.php';
require_once __DIR__ . '/app/Models/User.php';
require_once __DIR__ . '/app/Services/SmsIrClient.php';
require_once __DIR__ . '/app/Services/OtpService.php';
require_once __DIR__ . '/app/Services/EmailOtpService.php';
require_once __DIR__ . '/app/Services/GoogleOAuthService.php';
require_once __DIR__ . '/app/Controllers/HomeController.php';
require_once __DIR__ . '/app/Controllers/ContactController.php';
require_once __DIR__ . '/app/Controllers/ProductsController.php';
require_once __DIR__ . '/app/Controllers/AuthController.php';
require_once __DIR__ . '/app/Modules/SmartMeetings/Models/Meeting.php';
require_once __DIR__ . '/app/Modules/SmartMeetings/Models/GoogleConnection.php';
require_once __DIR__ . '/app/Modules/SmartMeetings/Services/MeetingPreparationService.php';
require_once __DIR__ . '/app/Modules/SmartMeetings/Services/GoogleMeetService.php';
require_once __DIR__ . '/app/Modules/SmartMeetings/Controllers/SmartMeetingsController.php';

App\Core\Session::start();

$router = new App\Core\Router();
$router->get('/', function () {
    $controller = new App\Controllers\HomeController();
    $controller->index();
});
$router->get('/contact', function () {
    (new App\Controllers\ContactController())->index();
});
$router->get('/products', function () {
    (new App\Controllers\ProductsController())->index();
});
$registerSmartMeetingRoutes = require __DIR__ . '/app/Modules/SmartMeetings/routes.php';
$registerSmartMeetingRoutes($router);
$router->get('/login', function () {
    (new App\Controllers\AuthController())->login();
});
$router->post('/otp/send', function () {
    (new App\Controllers\AuthController())->sendCode();
});
$router->post('/otp/verify', function () {
    (new App\Controllers\AuthController())->verifyCode();
});
$router->post('/email-otp/send', function () {
    (new App\Controllers\AuthController())->sendEmailCode();
});
$router->post('/email-otp/verify', function () {
    (new App\Controllers\AuthController())->verifyEmailCode();
});
$router->get('/auth/google', function () {
    (new App\Controllers\AuthController())->googleStart();
});
$router->get('/auth/google/callback', function () {
    (new App\Controllers\AuthController())->googleCallback();
});
$router->get('/account', function () {
    (new App\Controllers\AuthController())->account();
});
$router->post('/logout', function () {
    (new App\Controllers\AuthController())->logout();
});

$method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';
$uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/';
$router->dispatch($method, $uri);
