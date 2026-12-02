<?php
if (!defined('APP_ENTRY')) {
    http_response_code(404);
    exit;
}

return function ($router) {
    $router->get('/smart-meetings', function () {
        (new App\Modules\SmartMeetings\Controllers\SmartMeetingsController())->dashboard();
    });
    $router->get('/smart-meetings/create', function () {
        (new App\Modules\SmartMeetings\Controllers\SmartMeetingsController())->createForm();
    });
    $router->post('/smart-meetings/create', function () {
        (new App\Modules\SmartMeetings\Controllers\SmartMeetingsController())->store();
    });
    $router->get('/smart-meetings/meeting', function () {
        (new App\Modules\SmartMeetings\Controllers\SmartMeetingsController())->meeting();
    });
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
