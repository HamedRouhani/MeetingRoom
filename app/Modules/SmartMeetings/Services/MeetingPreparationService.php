<?php
namespace App\Modules\SmartMeetings\Services;

if (!defined('APP_ENTRY')) {
    http_response_code(404);
    exit;
}

class MeetingPreparationService
{
    private $types = array(
        'one_to_one' => array(
            'label' => 'یک‌به‌یک',
            'description' => 'گفت‌وگوی متمرکز، مرور تعهدها و توافق روشن برای قدم بعدی.',
            'agenda' => array(
                array('title' => 'هم‌راستا شدن روی هدف جلسه', 'weight' => 15),
                array('title' => 'بررسی موضوع‌ها و دیدگاه‌ها', 'weight' => 55),
                array('title' => 'ثبت تصمیم و تعهدهای دوطرف', 'weight' => 20),
                array('title' => 'جمع‌بندی و قدم بعدی', 'weight' => 10),
            ),
        ),
        'one_to_many' => array(
            'label' => 'یک‌به‌چند',
            'description' => 'ارائهٔ روشن، فرصت پرسش‌وپاسخ و جمع‌بندی برای همه.',
            'agenda' => array(
                array('title' => 'خوشامد و بیان هدف', 'weight' => 10),
                array('title' => 'ارائهٔ موضوع اصلی', 'weight' => 50),
                array('title' => 'پرسش‌وپاسخ و مشارکت', 'weight' => 30),
                array('title' => 'جمع‌بندی و پرسش‌های باز', 'weight' => 10),
            ),
        ),
        'many_to_many' => array(
            'label' => 'چندبه‌چند',
            'description' => 'گفت‌وگوی تیمی برای تصمیم مشترک و تعیین مسئول اقدام‌ها.',
            'agenda' => array(
                array('title' => 'تعریف مسئله و نتیجهٔ مطلوب', 'weight' => 15),
                array('title' => 'شنیدن دیدگاه‌ها و گزینه‌ها', 'weight' => 40),
                array('title' => 'تصمیم‌گیری و ثبت موارد حل‌نشده', 'weight' => 25),
                array('title' => 'تعیین مسئول، موعد و پیگیری', 'weight' => 20),
            ),
        ),
    );

    public function types()
    {
        return $this->types;
    }

    public function typeLabel($key)
    {
        return isset($this->types[$key]) ? $this->types[$key]['label'] : 'جلسه';
    }

    public function buildAgenda($type, $durationMinutes)
    {
        if (!isset($this->types[$type])) {
            throw new \InvalidArgumentException('نوع جلسه معتبر نیست.');
        }

        $durationMinutes = (int) $durationMinutes;
        $segments = $this->types[$type]['agenda'];
        $agenda = array();
        $allocated = 0;
        $lastIndex = count($segments) - 1;

        foreach ($segments as $index => $segment) {
            $minutes = $index === $lastIndex
                ? $durationMinutes - $allocated
                : (int) floor($durationMinutes * $segment['weight'] / 100);
            $minutes = max(1, $minutes);
            $allocated += $minutes;
            $agenda[] = array('title' => $segment['title'], 'duration_minutes' => $minutes);
        }

        if ($allocated !== $durationMinutes) {
            $agenda[$lastIndex]['duration_minutes'] += $durationMinutes - $allocated;
        }

        return $agenda;
    }
}
