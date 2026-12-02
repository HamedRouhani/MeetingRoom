<?php
if (!defined('APP_ENTRY')) {
    http_response_code(404);
    exit;
}

return function ($router) {
    $router->get('/products/smart-meetings', function () {
        (new App\Modules\SmartMeetings\Controllers\SmartMeetingsController())->overview();
    });
};
