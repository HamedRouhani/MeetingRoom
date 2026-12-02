<?php
namespace App\Modules\SmartMeetings\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Modules\SmartMeetings\Models\Meeting;
use App\Modules\SmartMeetings\Services\MeetingPreparationService;
use DateTimeImmutable;
use DateTimeZone;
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
            flash_message('success', 'برنامهٔ جلسه ساخته شد و دستور جلسهٔ پیشنهادی آماده است.');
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

        $meeting['type_label'] = (new MeetingPreparationService())->typeLabel($meeting['meeting_type']);
        $meetingDate = new DateTimeImmutable($meeting['starts_at'], new DateTimeZone('UTC'));
        $meeting['starts_at_local'] = $meetingDate->setTimezone(new DateTimeZone('Asia/Tehran'))->format('Y-m-d H:i');
        $meeting['starts_at_iso'] = $meetingDate->format('Y-m-d\TH:i:s\Z');
        if (isset($_SESSION['smart_meeting_agenda_old'][$meetingId])) {
            $meeting['agenda'] = $_SESSION['smart_meeting_agenda_old'][$meetingId];
            unset($_SESSION['smart_meeting_agenda_old'][$meetingId]);
        }

        $this->render('modules/smart_meeting_detail', array(
            'pageTitle' => $meeting['title'] . ' | جلسه‌یار هوشمند',
            'pageDescription' => 'برنامه و دستور جلسهٔ پیشنهادی.',
            'meeting' => $meeting,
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

    public function overview()
    {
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

        if (empty($_SESSION['user_id'])) {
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
            'activeNav' => 'products',
        ));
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
