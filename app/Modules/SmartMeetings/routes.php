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
    $router->post('/smart-meetings/agenda', function () {
        (new App\Modules\SmartMeetings\Controllers\SmartMeetingsController())->updateAgenda();
    });
    $router->post('/smart-meetings/meet-link', function () {
        (new App\Modules\SmartMeetings\Controllers\SmartMeetingsController())->saveGoogleMeetUrl();
    });
    $router->get('/smart-meetings/google/connect', function () {
        (new App\Modules\SmartMeetings\Controllers\SmartMeetingsController())->connectGoogleMeet();
    });
    $router->get('/smart-meetings/google/callback', function () {
        (new App\Modules\SmartMeetings\Controllers\SmartMeetingsController())->googleMeetCallback();
    });
    $router->post('/smart-meetings/meet/create', function () {
        (new App\Modules\SmartMeetings\Controllers\SmartMeetingsController())->createGoogleMeetRoom();
    });
    $router->post('/smart-meetings/google/disconnect', function () {
        (new App\Modules\SmartMeetings\Controllers\SmartMeetingsController())->disconnectGoogleMeet();
    });
    $router->post('/smart-meetings/outcome', function () {
        (new App\Modules\SmartMeetings\Controllers\SmartMeetingsController())->saveOutcome();
    });
    $router->post('/smart-meetings/action/status', function () {
        (new App\Modules\SmartMeetings\Controllers\SmartMeetingsController())->updateActionStatus();
    });
    $router->post('/smart-meetings/cancel', function () {
        (new App\Modules\SmartMeetings\Controllers\SmartMeetingsController())->cancel();
    });
    $router->post('/smart-meetings/start', function () {
        (new App\Modules\SmartMeetings\Controllers\SmartMeetingsController())->startMeeting();
    });
    $router->post('/smart-meetings/complete', function () {
        (new App\Modules\SmartMeetings\Controllers\SmartMeetingsController())->completeMeeting();
    });
    $router->post('/smart-meetings/delete', function () {
        (new App\Modules\SmartMeetings\Controllers\SmartMeetingsController())->delete();
    });
    $router->post('/smart-meetings/invite/create', function () {
        (new App\Modules\SmartMeetings\Controllers\SmartMeetingsController())->issueInvite();
    });
    $router->post('/smart-meetings/invite/open', function () {
        (new App\Modules\SmartMeetings\Controllers\SmartMeetingsController())->openInvite();
    });
    $router->get('/smart-meetings/invite', function () {
        (new App\Modules\SmartMeetings\Controllers\SmartMeetingsController())->inviteGuest();
    });
    $router->post('/smart-meetings/invite', function () {
        (new App\Modules\SmartMeetings\Controllers\SmartMeetingsController())->inviteGuest();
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
