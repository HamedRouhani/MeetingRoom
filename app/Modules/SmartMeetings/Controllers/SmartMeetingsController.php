<?php
namespace App\Modules\SmartMeetings\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Env;
use App\Modules\SmartMeetings\Models\GoogleConnection;
use App\Modules\SmartMeetings\Models\Meeting;
use App\Modules\SmartMeetings\Services\GoogleMeetService;
use App\Modules\SmartMeetings\Services\MeetingPreparationService;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;
use Throwable;

if (!defined('APP_ENTRY')) {
    http_response_code(404);
    exit;
}

class SmartMeetingsController extends Controller
{
    public function dashboard()
    {
        if (empty($_SESSION['user_id'])) {
            redirect_to('/products/smart-meetings');
        }

        $meetings = (new Meeting(Database::connection()))->allForUser($_SESSION['user_id']);
        try {
            $openActions = (new Meeting(Database::connection()))->openActionsForUser($_SESSION['user_id']);
        } catch (Throwable $exception) {
            $openActions = array();
        }
        $preparation = new MeetingPreparationService();
        $localTimezone = new DateTimeZone('Asia/Tehran');
        $utcTimezone = new DateTimeZone('UTC');
        foreach ($meetings as &$meeting) {
            $meeting['type_label'] = $preparation->typeLabel($meeting['meeting_type']);
            $meetingDate = new DateTimeImmutable($meeting['starts_at'], $utcTimezone);
            $meeting['starts_at_local'] = $meetingDate->setTimezone($localTimezone)->format('Y-m-d H:i');
            $meeting['starts_at_iso'] = $meetingDate->format('Y-m-d\TH:i:s\Z');
        }
        unset($meeting);

        $this->render('modules/smart_meetings_dashboard', array(
            'pageTitle' => 'جلسات من | جلسه‌یار هوشمند',
            'pageDescription' => 'برنامه‌ریزی و پیگیری جلسه‌های شما در جلسه‌یار هوشمند.',
            'meetings' => $meetings,
            'openActions' => $openActions,
            'activeNav' => 'products',
        ));
    }

    public function createForm()
    {
        $this->requireUser('/smart-meetings/create');
        $oldInput = isset($_SESSION['smart_meeting_form_old']) ? $_SESSION['smart_meeting_form_old'] : array();
        unset($_SESSION['smart_meeting_form_old']);
        $defaultStart = (new DateTimeImmutable('+1 hour', new DateTimeZone('Asia/Tehran')))->format('Y-m-d\\TH:i');

        $this->render('modules/smart_meeting_create', array(
            'pageTitle' => 'برنامه‌ریزی جلسه | جلسه‌یار هوشمند',
            'pageDescription' => 'نوع، هدف و زمان جلسه را مشخص کنید و دستور جلسهٔ پیشنهادی بگیرید.',
            'types' => (new MeetingPreparationService())->types(),
            'oldInput' => $oldInput,
            'defaultStart' => $defaultStart,
            'flash' => pull_flash_message(),
            'activeNav' => 'products',
        ));
    }

    public function store()
    {
        $this->requireUser('/smart-meetings/create');
        $token = isset($_POST['_csrf']) ? $_POST['_csrf'] : null;
        if (!csrf_is_valid($token)) {
            http_response_code(419);
            $this->render('pages/error', array('message' => 'نشست شما معتبر نیست. صفحه را تازه کنید و دوباره تلاش کنید.'));
            return;
        }

        $input = array(
            'title' => trim(isset($_POST['title']) ? (string) $_POST['title'] : ''),
            'purpose' => trim(isset($_POST['purpose']) ? (string) $_POST['purpose'] : ''),
            'meeting_type' => isset($_POST['meeting_type']) ? (string) $_POST['meeting_type'] : '',
            'starts_at' => isset($_POST['starts_at']) ? (string) $_POST['starts_at'] : '',
            'duration_minutes' => isset($_POST['duration_minutes']) ? (string) $_POST['duration_minutes'] : '',
        );

        $preparation = new MeetingPreparationService();
        $meetingTypes = $preparation->types();
        $durations = array('15', '30', '45', '60', '90', '120');
        $titleLength = preg_match_all('/./us', $input['title'], $titleCharacters);
        if ($input['title'] === '' || $titleLength === false || $titleLength > 150) {
            $this->createError('عنوان جلسه را وارد کنید (حداکثر ۱۵۰ نویسه).', $input);
        }
        $purposeLength = preg_match_all('/./us', $input['purpose'], $purposeCharacters);
        if ($purposeLength === false || $purposeLength > 1500) {
            $this->createError('هدف جلسه باید حداکثر ۱۵۰۰ نویسه باشد.', $input);
        }
        if (!isset($meetingTypes[$input['meeting_type']])) {
            $this->createError('یکی از سه نوع جلسه را انتخاب کنید.', $input);
        }
        if (!in_array($input['duration_minutes'], $durations, true)) {
            $this->createError('مدت جلسه را از گزینه‌های موجود انتخاب کنید.', $input);
        }

        $timezone = new DateTimeZone('Asia/Tehran');
        if (!preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}$/', $input['starts_at'])) {
            $this->createError('تاریخ و ساعت جلسه معتبر نیست.', $input);
        }
        $start = DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i', $input['starts_at'], $timezone);
        $dateErrors = DateTimeImmutable::getLastErrors();
        if (!$start || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0)) || $start->format('Y-m-d\\TH:i') !== $input['starts_at']) {
            $this->createError('تاریخ و ساعت جلسه معتبر نیست.', $input);
        }
        if ($start->getTimestamp() < time() + 300) {
            $this->createError('زمان شروع را دست‌کم پنج دقیقه بعد از زمان فعلی انتخاب کنید.', $input);
        }

        $data = array(
            'title' => $input['title'],
            'purpose' => $input['purpose'],
            'meeting_type' => $input['meeting_type'],
            'starts_at_utc' => $start->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
            'duration_minutes' => (int) $input['duration_minutes'],
        );

        try {
            $agenda = $preparation->buildAgenda($data['meeting_type'], $data['duration_minutes']);
            $meetingId = (new Meeting(Database::connection()))->create($_SESSION['user_id'], $data, $agenda);
            $inviteReady = false;
            try {
                $inviteToken = (new Meeting(Database::connection()))->issueInviteForUser($meetingId, $_SESSION['user_id']);
                if ($inviteToken) {
                    if (!isset($_SESSION['smart_meeting_invite_plain']) || !is_array($_SESSION['smart_meeting_invite_plain'])) {
                        $_SESSION['smart_meeting_invite_plain'] = array();
                    }
                    $_SESSION['smart_meeting_invite_plain'][$meetingId] = $inviteToken;
                    $inviteReady = true;
                }
            } catch (Throwable $inviteException) {
                error_log('[SmartMeetings] automatic invite creation failed (' . get_class($inviteException) . ').');
            }
            flash_message('success', $inviteReady
                ? 'جلسه ساخته شد؛ دستور جلسه و پیوند دعوت آماده‌اند.'
                : 'جلسه ساخته شد و دستور جلسه آماده است. در صفحهٔ جلسه می‌توانید پیوند دعوت را بسازید.');
            redirect_to('/smart-meetings/meeting?id=' . $meetingId);
        } catch (Throwable $exception) {
            error_log('[SmartMeetings] meeting creation failed (' . get_class($exception) . ').');
            $this->createError('ثبت برنامهٔ جلسه انجام نشد. لطفاً اتصال دیتابیس را بررسی و دوباره تلاش کنید.', $input);
        }
    }

    public function meeting()
    {
        $this->requireUser('/smart-meetings');
        $meetingId = isset($_GET['id']) && ctype_digit((string) $_GET['id']) ? (int) $_GET['id'] : 0;
        $meeting = $meetingId > 0
            ? (new Meeting(Database::connection()))->findForUser($meetingId, $_SESSION['user_id'])
            : null;

        if (!$meeting) {
            http_response_code(404);
            $this->render('pages/error', array('message' => 'جلسه پیدا نشد یا به آن دسترسی ندارید.'));
            return;
        }

        try {
            $meeting['guests'] = (new Meeting(Database::connection()))->guestsForUser($meetingId, $_SESSION['user_id']);
        } catch (Throwable $exception) {
            error_log('[SmartMeetings] guest list lookup failed (' . get_class($exception) . ').');
            $meeting['guests'] = array();
        }
        try {
            $meeting['outcome'] = (new Meeting(Database::connection()))->outcomeForUser($meetingId, $_SESSION['user_id']);
        } catch (Throwable $exception) {
            error_log('[SmartMeetings] outcome lookup failed (' . get_class($exception) . ').');
            $meeting['outcome'] = array('summary' => '', 'decisions' => array(), 'actions' => array());
        }
        try {
            $googleConnection = (new GoogleConnection(Database::connection()))->findForUser($_SESSION['user_id']);
            $meeting['google_connection'] = $googleConnection ? array('google_email' => $googleConnection['google_email']) : null;
        } catch (Throwable $exception) {
            error_log('[SmartMeetings] Google connection lookup failed (' . get_class($exception) . ').');
            $meeting['google_connection'] = null;
        }

        $meeting['type_label'] = (new MeetingPreparationService())->typeLabel($meeting['meeting_type']);
        $meetingDate = new DateTimeImmutable($meeting['starts_at'], new DateTimeZone('UTC'));
        $meeting['starts_at_local'] = $meetingDate->setTimezone(new DateTimeZone('Asia/Tehran'))->format('Y-m-d H:i');
        $meeting['starts_at_iso'] = $meetingDate->format('Y-m-d\TH:i:s\Z');
        $meetingEnd = $meetingDate->modify('+' . (int) $meeting['duration_minutes'] . ' minutes');
        $canIssueInvite = $meeting['status'] === 'live'
            || ($meeting['status'] === 'planned' && $meetingEnd > new DateTimeImmutable('now', new DateTimeZone('UTC')));
        if (isset($_SESSION['smart_meeting_agenda_old'][$meetingId])) {
            $meeting['agenda'] = $_SESSION['smart_meeting_agenda_old'][$meetingId];
            unset($_SESSION['smart_meeting_agenda_old'][$meetingId]);
        }
        $inviteToken = isset($_SESSION['smart_meeting_invite_plain'][$meetingId]) ? $_SESSION['smart_meeting_invite_plain'][$meetingId] : null;
        $inviteUrl = null;
        if ($inviteToken) {
            try {
                $currentInvite = (new Meeting(Database::connection()))->findInvite($inviteToken);
                if ($currentInvite && (int) $currentInvite['id'] === $meetingId) {
                    $inviteUrl = rtrim((string) Env::get('APP_URL', ''), '/') . '/smart-meetings/invite?token=' . rawurlencode($inviteToken);
                } else {
                    unset($_SESSION['smart_meeting_invite_plain'][$meetingId]);
                }
            } catch (Throwable $exception) {
                error_log('[SmartMeetings] current invite check failed (' . get_class($exception) . ').');
            }
        }

        $this->render('modules/smart_meeting_detail', array(
            'pageTitle' => $meeting['title'] . ' | جلسه‌یار هوشمند',
            'pageDescription' => 'برنامه و دستور جلسهٔ پیشنهادی.',
            'meeting' => $meeting,
            'inviteUrl' => $inviteUrl,
            'canIssueInvite' => $canIssueInvite,
            'flash' => pull_flash_message(),
            'activeNav' => 'products',
        ));
    }

    public function updateAgenda()
    {
        $this->requireUser('/smart-meetings');
        $meetingId = isset($_POST['meeting_id']) && ctype_digit((string) $_POST['meeting_id']) ? (int) $_POST['meeting_id'] : 0;
        if (!csrf_is_valid(isset($_POST['_csrf']) ? $_POST['_csrf'] : null)) {
            http_response_code(419);
            $this->render('pages/error', array('message' => 'نشست شما معتبر نیست. صفحه را تازه کنید و دوباره تلاش کنید.'));
            return;
        }

        $titles = isset($_POST['agenda_title']) && is_array($_POST['agenda_title']) ? array_values($_POST['agenda_title']) : array();
        $minutes = isset($_POST['agenda_minutes']) && is_array($_POST['agenda_minutes']) ? array_values($_POST['agenda_minutes']) : array();
        $items = array();
        foreach ($titles as $index => $title) {
            $items[] = array(
                'title' => trim(is_scalar($title) ? (string) $title : ''),
                'duration_minutes' => isset($minutes[$index]) && is_scalar($minutes[$index]) ? (string) $minutes[$index] : '',
            );
        }
        if ($meetingId < 1 || count($items) < 1 || count($items) > 12 || count($titles) !== count($minutes)) {
            $this->agendaError($meetingId, $items, 'دستور جلسه باید بین ۱ تا ۱۲ بخش داشته باشد.');
        }

        $meeting = (new Meeting(Database::connection()))->findForUser($meetingId, $_SESSION['user_id']);
        if (!$meeting || $meeting['status'] !== 'planned') {
            flash_message('error', 'فقط دستور جلسهٔ برنامه‌ریزی‌شده قابل ویرایش است.');
            redirect_to('/smart-meetings');
        }

        $totalMinutes = 0;
        foreach ($items as $item) {
            $titleLength = preg_match_all('/./us', $item['title'], $titleCharacters);
            if ($item['title'] === '' || $titleLength === false || $titleLength > 160 || !preg_match('/^[0-9]{1,3}$/', $item['duration_minutes'])) {
                $this->agendaError($meetingId, $items, 'عنوان هر بخش را وارد کنید و مدت آن را به دقیقه بنویسید.');
            }
            $item['duration_minutes'] = (int) $item['duration_minutes'];
            if ($item['duration_minutes'] < 1 || $item['duration_minutes'] > 120) {
                $this->agendaError($meetingId, $items, 'مدت هر بخش باید بین ۱ تا ۱۲۰ دقیقه باشد.');
            }
            $totalMinutes += $item['duration_minutes'];
        }
        if ($totalMinutes !== (int) $meeting['duration_minutes']) {
            $this->agendaError($meetingId, $items, 'جمع زمان بخش‌ها باید دقیقاً برابر با مدت جلسه (' . (int) $meeting['duration_minutes'] . ' دقیقه) باشد.');
        }

        foreach ($items as &$item) {
            $item['duration_minutes'] = (int) $item['duration_minutes'];
        }
        unset($item);

        try {
            $updated = (new Meeting(Database::connection()))->updateAgendaForUser($meetingId, $_SESSION['user_id'], $items);
            if (!$updated) {
                flash_message('error', 'این جلسه دیگر قابل ویرایش نیست.');
            } else {
                flash_message('success', 'دستور جلسه ذخیره شد.');
            }
        } catch (Throwable $exception) {
            error_log('[SmartMeetings] agenda update failed (' . get_class($exception) . ').');
            flash_message('error', 'ذخیرهٔ دستور جلسه انجام نشد. دوباره تلاش کنید.');
        }
        redirect_to('/smart-meetings/meeting?id=' . $meetingId);
    }

    public function saveGoogleMeetUrl()
    {
        $this->requireUser('/smart-meetings');
        if (!csrf_is_valid(isset($_POST['_csrf']) ? $_POST['_csrf'] : null)) {
            http_response_code(419);
            $this->render('pages/error', array('message' => 'نشست شما معتبر نیست. صفحه را تازه کنید و دوباره تلاش کنید.'));
            return;
        }
        $meetingId = isset($_POST['meeting_id']) && is_scalar($_POST['meeting_id']) && ctype_digit((string) $_POST['meeting_id']) ? (int) $_POST['meeting_id'] : 0;
        $url = trim(isset($_POST['google_meet_url']) && is_scalar($_POST['google_meet_url']) ? (string) $_POST['google_meet_url'] : '');
        if ($url !== '' && !$this->isGoogleMeetUrl($url)) {
            flash_message('error', 'پیوند معتبر Google Meet را وارد کنید.');
            redirect_to($meetingId > 0 ? '/smart-meetings/meeting?id=' . $meetingId : '/smart-meetings');
        }
        try {
            $saved = (new Meeting(Database::connection()))->saveGoogleMeetUrlForUser($meetingId, $_SESSION['user_id'], $url === '' ? null : $url);
            flash_message($saved ? 'success' : 'error', $saved ? ($url === '' ? 'پیوند Google Meet از جلسه برداشته شد.' : 'پیوند Google Meet ذخیره شد؛ مهمانان تأییدشده آن را می‌بینند.') : 'جلسه پیدا نشد یا لغو شده است.');
        } catch (Throwable $exception) {
            error_log('[SmartMeetings] Google Meet link save failed (' . get_class($exception) . ').');
            flash_message('error', 'ذخیرهٔ پیوند انجام نشد. migration محلی Rev 3.1 را روی دیتابیس اجرا کنید.');
        }
        redirect_to($meetingId > 0 ? '/smart-meetings/meeting?id=' . $meetingId : '/smart-meetings');
    }

    public function connectGoogleMeet()
    {
        $this->requireUser('/smart-meetings');
        $meetingId = isset($_GET['meeting_id']) && is_scalar($_GET['meeting_id']) && ctype_digit((string) $_GET['meeting_id']) ? (int) $_GET['meeting_id'] : 0;
        if ($meetingId > 0) {
            $meeting = (new Meeting(Database::connection()))->findForUser($meetingId, $_SESSION['user_id']);
            if (!$meeting || $meeting['status'] !== 'planned') {
                flash_message('error', 'برای این جلسه امکان ساخت اتاق Google Meet وجود ندارد.');
                redirect_to('/smart-meetings');
            }
        }

        try {
            $state = bin2hex(random_bytes(32));
            $_SESSION['smart_meeting_google_state'] = $state;
            $_SESSION['smart_meeting_google_started_at'] = time();
            $_SESSION['smart_meeting_google_return_id'] = $meetingId;
            $url = (new GoogleMeetService())->authorizationUrl($state);
            header('Location: ' . $url, true, 302);
            exit;
        } catch (Throwable $exception) {
            unset($_SESSION['smart_meeting_google_state'], $_SESSION['smart_meeting_google_started_at'], $_SESSION['smart_meeting_google_return_id']);
            error_log('[Google Meet] OAuth start failed (' . get_class($exception) . ').');
            flash_message('error', 'اتصال Google Meet پیکربندی نشده است. تنظیمات OAuth و کلید رمزگذاری را بررسی کنید.');
            redirect_to($meetingId > 0 ? '/smart-meetings/meeting?id=' . $meetingId : '/smart-meetings');
        }
    }

    public function googleMeetCallback()
    {
        $this->requireUser('/login');
        $expectedState = isset($_SESSION['smart_meeting_google_state']) ? (string) $_SESSION['smart_meeting_google_state'] : '';
        $startedAt = isset($_SESSION['smart_meeting_google_started_at']) ? (int) $_SESSION['smart_meeting_google_started_at'] : 0;
        $meetingId = isset($_SESSION['smart_meeting_google_return_id']) ? (int) $_SESSION['smart_meeting_google_return_id'] : 0;
        $receivedState = isset($_GET['state']) && is_scalar($_GET['state']) ? (string) $_GET['state'] : '';
        unset($_SESSION['smart_meeting_google_state'], $_SESSION['smart_meeting_google_started_at'], $_SESSION['smart_meeting_google_return_id']);
        $returnPath = $meetingId > 0 ? '/smart-meetings/meeting?id=' . $meetingId : '/smart-meetings';

        if ($expectedState === '' || $receivedState === '' || !hash_equals($expectedState, $receivedState) || $startedAt < time() - 600 || $startedAt > time()) {
            flash_message('error', 'درخواست اتصال Google Meet معتبر یا به‌روز نیست؛ دوباره تلاش کنید.');
            redirect_to($returnPath);
        }
        if (!empty($_GET['error'])) {
            flash_message('error', 'اتصال Google Meet لغو شد. برای ساخت اتاق جلسه باید مجوز درخواستی را بپذیرید.');
            redirect_to($returnPath);
        }
        $code = isset($_GET['code']) && is_scalar($_GET['code']) ? (string) $_GET['code'] : '';
        if ($code === '' || strlen($code) > 4096) {
            flash_message('error', 'پاسخ اتصال Google Meet کامل نبود؛ دوباره تلاش کنید.');
            redirect_to($returnPath);
        }

        $phase = 'authorization_code_exchange';
        try {
            $service = new GoogleMeetService();
            $tokens = $service->exchangeAuthorizationCode($code);
            $phase = 'validate_granted_scope';
            if (!in_array(GoogleMeetService::MEET_SCOPE, $tokens['scope_list'], true)) {
                throw new RuntimeException('Google Meet creation scope was not granted.');
            }
            $phase = 'load_existing_connection';
            $connectionModel = new GoogleConnection(Database::connection());
            $previous = $connectionModel->findForUser($_SESSION['user_id']);
            $refreshToken = isset($tokens['refresh_token']) && is_string($tokens['refresh_token']) && $tokens['refresh_token'] !== ''
                ? $tokens['refresh_token']
                : null;
            if ($refreshToken === null && (!$previous || !hash_equals((string) $previous['google_sub'], (string) $tokens['identity']['subject']))) {
                throw new RuntimeException('Google did not return an offline refresh token.');
            }
            $phase = 'encrypt_refresh_token';
            $encryptedRefreshToken = $refreshToken !== null
                ? $service->encryptToken($refreshToken, $_SESSION['user_id'])
                : $previous['refresh_token_ciphertext'];
            $phase = 'save_connection';
            $connectionModel->saveForUser(
                $_SESSION['user_id'],
                $tokens['identity']['subject'],
                $tokens['identity']['email'],
                $encryptedRefreshToken,
                implode(' ', $tokens['scope_list'])
            );
            if ($meetingId > 0) {
                $phase = 'create_space';
                $this->createGoogleMeetSpaceForUser($meetingId, $_SESSION['user_id']);
            } else {
                flash_message('success', 'حساب Google Meet متصل شد؛ حالا از صفحهٔ جلسه اتاق را بسازید.');
            }
        } catch (Throwable $exception) {
            error_log('[Google Meet] callback failed (phase=' . $phase . ', class=' . get_class($exception) . ').');
            flash_message('error', $phase === 'create_space'
                ? 'حساب گوگل وصل شد، اما ساخت اتاق کامل نشد. دوباره از صفحهٔ جلسه تلاش کنید.'
                : 'اتصال Google Meet انجام نشد. تنظیمات OAuth، مجوز Meet و کلید رمزگذاری را بررسی کنید.');
        }
        redirect_to($returnPath);
    }

    public function createGoogleMeetRoom()
    {
        $this->requireUser('/smart-meetings');
        $meetingId = isset($_POST['meeting_id']) && is_scalar($_POST['meeting_id']) && ctype_digit((string) $_POST['meeting_id']) ? (int) $_POST['meeting_id'] : 0;
        if (!csrf_is_valid(isset($_POST['_csrf']) ? $_POST['_csrf'] : null)) {
            http_response_code(419);
            $this->render('pages/error', array('message' => 'نشست شما معتبر نیست. صفحه را تازه کنید و دوباره تلاش کنید.'));
            return;
        }
        try {
            $this->createGoogleMeetSpaceForUser($meetingId, $_SESSION['user_id']);
        } catch (Throwable $exception) {
            error_log('[Google Meet] space creation failed (' . get_class($exception) . ').');
            flash_message('error', 'ساخت اتاق Google Meet انجام نشد. اتصال گوگل، دسترسی Meet API و migration دیتابیس را بررسی کنید.');
        }
        redirect_to($meetingId > 0 ? '/smart-meetings/meeting?id=' . $meetingId : '/smart-meetings');
    }

    public function disconnectGoogleMeet()
    {
        $this->requireUser('/smart-meetings');
        $meetingId = isset($_POST['meeting_id']) && is_scalar($_POST['meeting_id']) && ctype_digit((string) $_POST['meeting_id']) ? (int) $_POST['meeting_id'] : 0;
        if (!csrf_is_valid(isset($_POST['_csrf']) ? $_POST['_csrf'] : null)) {
            http_response_code(419);
            $this->render('pages/error', array('message' => 'نشست شما معتبر نیست. صفحه را تازه کنید و دوباره تلاش کنید.'));
            return;
        }
        try {
            $connections = new GoogleConnection(Database::connection());
            $connection = $connections->findForUser($_SESSION['user_id']);
            if ($connection) {
                $service = new GoogleMeetService();
                $service->revokeRefreshToken($service->decryptToken($connection['refresh_token_ciphertext'], $_SESSION['user_id']));
                $connections->deleteForUser($_SESSION['user_id']);
            }
            flash_message('success', 'اتصال Google Meet لغو شد. لینک اتاق‌های ساخته‌شده در جلسه‌ها باقی می‌ماند.');
        } catch (Throwable $exception) {
            error_log('[Google Meet] disconnect failed (' . get_class($exception) . ').');
            flash_message('error', 'لغو اتصال Google کامل نشد؛ اتصال برای حفظ امکان استفاده باقی ماند.');
        }
        redirect_to($meetingId > 0 ? '/smart-meetings/meeting?id=' . $meetingId : '/smart-meetings');
    }

    private function createGoogleMeetSpaceForUser($meetingId, $ownerId)
    {
        $phase = 'load_meeting';
        try {
            $meetingModel = new Meeting(Database::connection());
            $meeting = $meetingModel->findForUser($meetingId, $ownerId);
            if (!$meeting || $meeting['status'] !== 'planned') {
                flash_message('error', 'اتاق فقط برای جلسهٔ برنامه‌ریزی‌شده و متعلق به شما ساخته می‌شود.');
                return false;
            }
            if (!empty($meeting['google_meet_url'])) {
                flash_message('success', 'پیوند جلسه از قبل آماده است.');
                return true;
            }
            $phase = 'load_google_connection';
            $connection = (new GoogleConnection(Database::connection()))->findForUser($ownerId);
            if (!$connection) {
                flash_message('error', 'ابتدا حساب Google Meet را متصل کنید.');
                return false;
            }
            $service = new GoogleMeetService();
            $phase = 'decrypt_refresh_token';
            $refreshToken = $service->decryptToken($connection['refresh_token_ciphertext'], $ownerId);
            $phase = 'create_google_space';
            $space = $service->createSpace($refreshToken);
            $phase = 'save_google_space';
            if (!$meetingModel->saveGoogleMeetSpaceForUser($meetingId, $ownerId, $space['name'], $space['url'])) {
                $latest = $meetingModel->findForUser($meetingId, $ownerId);
                if (!$latest || empty($latest['google_meet_url'])) {
                    throw new RuntimeException('Google Meet space could not be attached to the meeting.');
                }
            }
            flash_message('success', 'اتاق Google Meet ساخته شد؛ لینک آن برای مهمانان تأییدشده آماده است.');
            return true;
        } catch (Throwable $exception) {
            error_log('[Google Meet] room_flow_stage=' . $phase . '; exception=' . get_class($exception));
            throw $exception;
        }
    }

    public function saveOutcome()
    {
        $this->requireUser('/smart-meetings');
        if (!csrf_is_valid(isset($_POST['_csrf']) ? $_POST['_csrf'] : null)) {
            http_response_code(419);
            $this->render('pages/error', array('message' => 'نشست شما معتبر نیست. صفحه را تازه کنید و دوباره تلاش کنید.'));
            return;
        }
        $meetingId = isset($_POST['meeting_id']) && is_scalar($_POST['meeting_id']) && ctype_digit((string) $_POST['meeting_id']) ? (int) $_POST['meeting_id'] : 0;
        $summary = trim(isset($_POST['summary']) && is_scalar($_POST['summary']) ? (string) $_POST['summary'] : '');
        $decisionsInput = isset($_POST['decision']) && is_array($_POST['decision']) ? array_values($_POST['decision']) : array();
        $titles = isset($_POST['action_title']) && is_array($_POST['action_title']) ? array_values($_POST['action_title']) : array();
        $owners = isset($_POST['action_owner']) && is_array($_POST['action_owner']) ? array_values($_POST['action_owner']) : array();
        $decisions = array();
        $actions = array();
        $summaryLength = preg_match_all('/./us', $summary, $characters);
        if ($summaryLength === false || $summaryLength > 5000 || count($decisionsInput) > 20 || count($titles) > 20 || count($titles) !== count($owners)) {
            flash_message('error', 'متن جمع‌بندی یا تعداد تصمیم‌ها و اقدام‌ها از حد مجاز بیشتر است.');
            redirect_to($meetingId > 0 ? '/smart-meetings/meeting?id=' . $meetingId : '/smart-meetings');
        }
        foreach ($decisionsInput as $decision) {
            $decision = trim(is_scalar($decision) ? (string) $decision : '');
            $length = preg_match_all('/./us', $decision, $characters);
            if ($decision === '') continue;
            if ($length === false || $length > 500) {
                flash_message('error', 'هر تصمیم باید حداکثر ۵۰۰ نویسه باشد.');
                redirect_to('/smart-meetings/meeting?id=' . $meetingId);
            }
            $decisions[] = $decision;
        }
        foreach ($titles as $index => $title) {
            $title = trim(is_scalar($title) ? (string) $title : '');
            $owner = trim(is_scalar($owners[$index]) ? (string) $owners[$index] : '');
            if ($title === '' && $owner === '') continue;
            $titleLength = preg_match_all('/./us', $title, $characters);
            $ownerLength = preg_match_all('/./us', $owner, $characters);
            if ($titleLength === false || $titleLength < 2 || $titleLength > 255 || $ownerLength === false || $ownerLength < 2 || $ownerLength > 80) {
                flash_message('error', 'برای هر اقدام، عنوان ۲ تا ۲۵۵ نویسه و نام مسئول ۲ تا ۸۰ نویسه وارد کنید.');
                redirect_to('/smart-meetings/meeting?id=' . $meetingId);
            }
            $actions[] = array('title' => $title, 'owner_name' => $owner);
        }
        if ($summary === '' && !$decisions && !$actions) {
            flash_message('error', 'برای ذخیره، دست‌کم یک جمع‌بندی، تصمیم یا اقدام وارد کنید.');
            redirect_to($meetingId > 0 ? '/smart-meetings/meeting?id=' . $meetingId : '/smart-meetings');
        }
        try {
            $saved = (new Meeting(Database::connection()))->addOutcomeItemsForUser($meetingId, $_SESSION['user_id'], $summary, $decisions, $actions);
            flash_message($saved ? 'success' : 'error', $saved ? 'خروجی جلسه ذخیره شد؛ موارد مشابه دوباره ثبت نمی‌شوند.' : 'جلسه پیدا نشد یا لغو شده است.');
        } catch (Throwable $exception) {
            error_log('[SmartMeetings] outcome save failed (' . get_class($exception) . ').');
            flash_message('error', 'ذخیرهٔ خروجی انجام نشد. migration محلی Rev 3.0 را روی دیتابیس اجرا کنید.');
        }
        redirect_to($meetingId > 0 ? '/smart-meetings/meeting?id=' . $meetingId : '/smart-meetings');
    }

    public function updateActionStatus()
    {
        $this->requireUser('/smart-meetings');
        if (!csrf_is_valid(isset($_POST['_csrf']) ? $_POST['_csrf'] : null)) {
            http_response_code(419);
            $this->render('pages/error', array('message' => 'نشست شما معتبر نیست. صفحه را تازه کنید و دوباره تلاش کنید.'));
            return;
        }
        $actionId = isset($_POST['action_id']) && ctype_digit((string) $_POST['action_id']) ? (int) $_POST['action_id'] : 0;
        $meetingId = isset($_POST['meeting_id']) && ctype_digit((string) $_POST['meeting_id']) ? (int) $_POST['meeting_id'] : 0;
        if (!isset($_POST['status']) || !in_array($_POST['status'], array('done', 'open'), true)) {
            flash_message('error', 'وضعیت اقدام معتبر نیست.');
            redirect_to($meetingId > 0 ? '/smart-meetings/meeting?id=' . $meetingId : '/smart-meetings');
        }
        $status = $_POST['status'];
        try {
            $updated = (new Meeting(Database::connection()))->setActionStatusForUser($actionId, $_SESSION['user_id'], $status);
            flash_message($updated ? 'success' : 'error', $updated ? 'وضعیت اقدام به‌روز شد.' : 'این اقدام پیدا نشد یا دسترسی ندارید.');
        } catch (Throwable $exception) {
            error_log('[SmartMeetings] action status update failed (' . get_class($exception) . ').');
            flash_message('error', 'به‌روزرسانی وضعیت اقدام انجام نشد.');
        }
        redirect_to($meetingId > 0 ? '/smart-meetings/meeting?id=' . $meetingId : '/smart-meetings');
    }

    private function isGoogleMeetUrl($url)
    {
        if (strlen($url) > 512) return false;
        $parts = parse_url($url);
        if (!is_array($parts) || !isset($parts['scheme'], $parts['host'], $parts['path']) || strtolower($parts['scheme']) !== 'https' || strtolower($parts['host']) !== 'meet.google.com') return false;
        if (isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) return false;
        return preg_match('#^/(?:[A-Za-z0-9]{3}-[A-Za-z0-9]{4}-[A-Za-z0-9]{3}|lookup/[A-Za-z0-9_-]{5,128})$#', $parts['path']) === 1;
    }

    public function cancel()
    {
        $this->requireUser('/smart-meetings');
        $meetingId = isset($_POST['meeting_id']) && ctype_digit((string) $_POST['meeting_id']) ? (int) $_POST['meeting_id'] : 0;
        if (!csrf_is_valid(isset($_POST['_csrf']) ? $_POST['_csrf'] : null)) {
            http_response_code(419);
            $this->render('pages/error', array('message' => 'نشست شما معتبر نیست. صفحه را تازه کنید و دوباره تلاش کنید.'));
            return;
        }
        $cancelled = $meetingId > 0 && (new Meeting(Database::connection()))->cancelForUser($meetingId, $_SESSION['user_id']);
        flash_message($cancelled ? 'success' : 'error', $cancelled ? 'جلسه لغو شد.' : 'این جلسه قابل لغو نیست.');
        redirect_to($meetingId > 0 ? '/smart-meetings/meeting?id=' . $meetingId : '/smart-meetings');
    }

    public function startMeeting()
    {
        $this->changeMeetingStatus('live');
    }

    public function completeMeeting()
    {
        $this->changeMeetingStatus('completed');
    }

    private function changeMeetingStatus($targetStatus)
    {
        $this->requireUser('/smart-meetings');
        $meetingId = isset($_POST['meeting_id']) && ctype_digit((string) $_POST['meeting_id']) ? (int) $_POST['meeting_id'] : 0;
        if (!csrf_is_valid(isset($_POST['_csrf']) ? $_POST['_csrf'] : null)) {
            http_response_code(419);
            $this->render('pages/error', array('message' => 'نشست شما معتبر نیست. صفحه را تازه کنید و دوباره تلاش کنید.'));
            return;
        }

        try {
            $model = new Meeting(Database::connection());
            $changed = $meetingId > 0 && ($targetStatus === 'live'
                ? $model->startForUser($meetingId, $_SESSION['user_id'])
                : $model->completeForUser($meetingId, $_SESSION['user_id']));
            if ($changed) {
                flash_message('success', $targetStatus === 'live' ? 'جلسه در حال برگزاری ثبت شد.' : 'پایان جلسه ثبت شد؛ حالا می‌توانید جمع‌بندی و اقدام‌ها را نهایی کنید.');
            } else {
                flash_message('error', $targetStatus === 'live'
                    ? 'برای شروع، جلسه باید برنامه‌ریزی‌شده باشد و اتاق Google Meet داشته باشد.'
                    : 'این جلسه در وضعیت در حال برگزاری نیست.');
            }
        } catch (Throwable $exception) {
            error_log('[SmartMeetings] lifecycle update failed (' . get_class($exception) . ').');
            flash_message('error', 'به‌روزرسانی وضعیت جلسه انجام نشد.');
        }
        redirect_to($meetingId > 0 ? '/smart-meetings/meeting?id=' . $meetingId : '/smart-meetings');
    }

    public function delete()
    {
        $this->requireUser('/smart-meetings');
        $meetingId = isset($_POST['meeting_id']) && ctype_digit((string) $_POST['meeting_id']) ? (int) $_POST['meeting_id'] : 0;
        if (!csrf_is_valid(isset($_POST['_csrf']) ? $_POST['_csrf'] : null)) {
            http_response_code(419);
            $this->render('pages/error', array('message' => 'نشست شما معتبر نیست. صفحه را تازه کنید و دوباره تلاش کنید.'));
            return;
        }

        try {
            $deleted = $meetingId > 0 && (new Meeting(Database::connection()))->deleteForUser($meetingId, $_SESSION['user_id']);
            if ($deleted && isset($_SESSION['smart_meeting_invite_plain'][$meetingId])) {
                unset($_SESSION['smart_meeting_invite_plain'][$meetingId]);
            }
            flash_message($deleted ? 'success' : 'error', $deleted
                ? 'جلسه و اطلاعات وابستهٔ آن از جلسه‌یار حذف شد.'
                : 'جلسه پیدا نشد یا در حال برگزاری است و امکان حذف ندارد.');
        } catch (Throwable $exception) {
            error_log('[SmartMeetings] meeting deletion failed (' . get_class($exception) . ').');
            flash_message('error', 'حذف جلسه انجام نشد. ساختار دیتابیس یا وابستگی‌های جلسه را بررسی کنید.');
        }
        redirect_to('/smart-meetings');
    }

    public function issueInvite()
    {
        $this->requireUser('/smart-meetings');
        $meetingId = isset($_POST['meeting_id']) && ctype_digit((string) $_POST['meeting_id']) ? (int) $_POST['meeting_id'] : 0;
        if (!csrf_is_valid(isset($_POST['_csrf']) ? $_POST['_csrf'] : null)) {
            http_response_code(419);
            $this->render('pages/error', array('message' => 'نشست شما معتبر نیست. صفحه را تازه کنید و دوباره تلاش کنید.'));
            return;
        }

        try {
            $token = $meetingId > 0 ? (new Meeting(Database::connection()))->issueInviteForUser($meetingId, $_SESSION['user_id']) : null;
            if (!$token) {
                flash_message('error', 'پیوند دعوت برای جلسهٔ آینده یا جلسهٔ در حال برگزاریِ دارای لینک Google Meet قابل ساخت است.');
            } else {
                $_SESSION['smart_meeting_invite_plain'][$meetingId] = $token;
                flash_message('success', 'پیوند دعوت ساخته شد. ساخت پیوند تازه، پیوند قبلی را باطل می‌کند.');
            }
        } catch (Throwable $exception) {
            error_log('[SmartMeetings] invite creation failed (' . get_class($exception) . ').');
            flash_message('error', 'ساخت پیوند دعوت انجام نشد. ابتدا ساختار دیتابیس Rev 2.6 را اجرا کنید.');
        }
        redirect_to($meetingId > 0 ? '/smart-meetings/meeting?id=' . $meetingId : '/smart-meetings');
    }

    public function inviteGuest()
    {
        header('Referrer-Policy: no-referrer');
        header('Cache-Control: no-store, private');
        header('X-Robots-Tag: noindex, nofollow');
        $token = isset($_GET['token']) ? (string) $_GET['token'] : '';
        try {
            $model = new Meeting(Database::connection());
            $meeting = $model->findInvite($token);
        } catch (Throwable $exception) {
            error_log('[SmartMeetings] invite lookup failed (' . get_class($exception) . ').');
            http_response_code(503);
            $this->render('pages/error', array('message' => 'بررسی دعوت‌نامه ممکن نشد. ساختار دیتابیس Rev 2.6 را بررسی کنید.'));
            return;
        }
        if (!$meeting) {
            http_response_code(404);
            $this->render('modules/smart_meeting_invite', array('pageTitle' => 'دعوت‌نامه نامعتبر | جلسه‌یار هوشمند', 'pageDescription' => 'پیوند دعوت جلسه معتبر نیست.', 'meeting' => null, 'token' => '', 'guest' => null, 'flash' => null));
            return;
        }

        $guest = isset($_SESSION['smart_meeting_guest']) && isset($_SESSION['smart_meeting_guest']['invite_id'], $_SESSION['smart_meeting_guest']['token_hash']) && (int) $_SESSION['smart_meeting_guest']['invite_id'] === (int) $meeting['invite_id'] && hash_equals((string) $_SESSION['smart_meeting_guest']['token_hash'], (string) $meeting['token_hash'])
            ? $_SESSION['smart_meeting_guest']
            : null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_is_valid(isset($_POST['_csrf']) ? $_POST['_csrf'] : null)) {
                http_response_code(419);
                $this->render('pages/error', array('message' => 'نشست شما معتبر نیست. صفحه را تازه کنید و دوباره تلاش کنید.'));
                return;
            }
            $name = trim(isset($_POST['display_name']) && is_scalar($_POST['display_name']) ? (string) $_POST['display_name'] : '');
            $length = preg_match_all('/./us', $name, $characters);
            $consent = isset($_POST['privacy_acknowledged']) && $_POST['privacy_acknowledged'] === '1';
            if ($length === false || $length < 2 || $length > 80 || !$consent) {
                flash_message('error', 'نام نمایشی ۲ تا ۸۰ نویسه و تأیید اطلاعیهٔ حریم خصوصی لازم است.');
            } else {
                try {
                    $accepted = $model->registerGuest($token, $name, true);
                    if (!$accepted) {
                        http_response_code(404);
                        $this->render('modules/smart_meeting_invite', array('pageTitle' => 'دعوت‌نامه نامعتبر | جلسه‌یار هوشمند', 'pageDescription' => 'پیوند دعوت جلسه معتبر نیست.', 'meeting' => null, 'token' => '', 'guest' => null, 'flash' => null));
                        return;
                    }
                    session_regenerate_id(true);
                    $_SESSION['smart_meeting_guest'] = array('invite_id' => (int) $accepted['invite_id'], 'meeting_id' => (int) $accepted['id'], 'token_hash' => $accepted['token_hash'], 'display_name' => $name);
                    redirect_to('/smart-meetings/invite?token=' . rawurlencode($token));
                } catch (Throwable $exception) {
                    error_log('[SmartMeetings] guest registration failed (' . get_class($exception) . ').');
                    flash_message('error', 'ثبت ورود مهمان انجام نشد. میزبان را از وضعیت پیوند دعوت باخبر کنید.');
                }
            }
        }

        $this->render('modules/smart_meeting_invite', array(
            'pageTitle' => 'دعوت به جلسه | جلسه‌یار هوشمند',
            'pageDescription' => 'ورود مهمان به جلسه‌یار هوشمند.',
            'meeting' => $meeting,
            'token' => $token,
            'guest' => $guest,
            'flash' => pull_flash_message(),
            'activeNav' => 'products',
        ));
    }

    public function overview()
    {
        if (!empty($_SESSION['user_id']) && (!isset($_GET['view']) || $_GET['view'] !== 'info')) {
            $this->dashboard();
            return;
        }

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

        if ($intent === 'create' && empty($_SESSION['user_id'])) {
            $target = '/smart-meetings/start/' . $intent;
            $_SESSION['auth_return_to'] = $target;
            $_SESSION['auth_return_started_at'] = time();
            redirect_to('/login?next=' . rawurlencode($target));
        }

        if ($intent === 'create') {
            redirect_to('/smart-meetings/create');
        }

        $this->render('modules/smart_meeting_start', array(
            'pageTitle' => $destinations[$intent] . ' | جلسه‌یار هوشمند',
            'pageDescription' => 'مسیر ' . $destinations[$intent] . ' در جلسه‌یار هوشمند.',
            'intent' => $intent,
            'intentLabel' => $destinations[$intent],
            'flash' => pull_flash_message(),
            'activeNav' => 'products',
        ));
    }

    public function openInvite()
    {
        if (!csrf_is_valid(isset($_POST['_csrf']) ? $_POST['_csrf'] : null)) {
            http_response_code(419);
            $this->render('pages/error', array('message' => 'نشست شما معتبر نیست. صفحه را تازه کنید و دوباره تلاش کنید.'));
            return;
        }

        $input = trim(isset($_POST['invite_link']) && is_scalar($_POST['invite_link']) ? (string) $_POST['invite_link'] : '');
        $token = $input;
        if (preg_match('/^[a-f0-9]{64}$/', $input) !== 1) {
            $providedUrl = parse_url($input);
            $appUrl = parse_url((string) Env::get('APP_URL', ''));
            if (!$providedUrl || !$appUrl || empty($providedUrl['host']) || empty($appUrl['host']) || strtolower($providedUrl['host']) !== strtolower($appUrl['host']) || !isset($providedUrl['path']) || rtrim($providedUrl['path'], '/') !== '/smart-meetings/invite') {
                flash_message('error', 'پیوند یا کد دعوت معتبر نیست. نشانی کامل دعوت را وارد کنید.');
                redirect_to('/smart-meetings/start/join');
            }
            $query = array();
            parse_str(isset($providedUrl['query']) ? $providedUrl['query'] : '', $query);
            $token = isset($query['token']) ? (string) $query['token'] : '';
        }
        if (preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
            flash_message('error', 'کد دعوت معتبر نیست. پیوند کامل دعوت را وارد کنید.');
            redirect_to('/smart-meetings/start/join');
        }
        redirect_to('/smart-meetings/invite?token=' . rawurlencode($token));
    }

    private function requireUser($target)
    {
        if (!empty($_SESSION['user_id'])) {
            return;
        }

        $_SESSION['auth_return_to'] = $target;
        $_SESSION['auth_return_started_at'] = time();
        redirect_to('/login?next=' . rawurlencode($target));
    }

    private function createError($message, $input)
    {
        $_SESSION['smart_meeting_form_old'] = $input;
        flash_message('error', $message);
        redirect_to('/smart-meetings/create');
    }

    private function agendaError($meetingId, $items, $message)
    {
        if ($meetingId > 0) {
            $_SESSION['smart_meeting_agenda_old'][$meetingId] = array_slice($items, 0, 12);
        }
        flash_message('error', $message);
        redirect_to($meetingId > 0 ? '/smart-meetings/meeting?id=' . $meetingId : '/smart-meetings');
    }
}
