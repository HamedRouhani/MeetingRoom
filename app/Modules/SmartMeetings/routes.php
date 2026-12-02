<?php
if (!defined('APP_ENTRY')) {
    http_response_code(404);
    exit;
}

return function ($router) {
    $router->get('/products/smart-meetings', function () {
        (new App\Modules\SmartMeetings\Controllers\SmartMeetingsController())->overview();
    });
    $router->get('/smart-meetings/start/create', function () {
        (new App\Modules\SmartMeetings\Controllers\SmartMeetingsController())->begin('create');
    });
    $router->get('/smart-meetings/start/join', function () {
        (new App\Modules\SmartMeetings\Controllers\SmartMeetingsController())->begin('join');
    });
};
