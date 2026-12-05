<?php
if (!defined('APP_ENTRY')) { http_response_code(404); exit; }
$oldInput = isset($oldInput) && is_array($oldInput) ? $oldInput : array();
$selectedType = isset($oldInput['meeting_type']) ? $oldInput['meeting_type'] : 'many_to_many';
$selectedDuration = isset($oldInput['duration_minutes']) ? $oldInput['duration_minutes'] : '45';
$selectedStart = isset($oldInput['starts_at']) ? $oldInput['starts_at'] : $defaultStart;
?>
<main id="main" class="meeting-create-page">
  <section class="container meeting-create-shell">
    <a class="back-link" href="/smart-meetings"><span aria-hidden="true">→</span> بازگشت به جلسات من</a>
    <div class="meeting-create-heading">
      <div><span class="section-kicker"><span>جلسه‌یار هوشمند</span><span class="kicker-line"></span><span>گام ۱ از ۲</span></span><h1>جلسه را با هدفی روشن شروع کنید</h1><p>اطلاعات پایه را ثبت کنید؛ یک دستور جلسهٔ قابل ویرایش بر اساس نوع و زمان جلسه آماده می‌کنیم.</p></div>
      <div class="create-step-indicator"><span class="is-current">۱</span><i></i><span>۲</span><small>مشخصات</small><small>دستور جلسه</small></div>
    </div>
    <?php if (!empty($flash)): ?><div class="auth-alert auth-alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div><?php endif; ?>
    <form method="post" action="/smart-meetings/create" class="meeting-create-form">
      <?php csrf_field(); ?>
      <section class="meeting-form-section">
        <div class="meeting-form-section-heading"><span>۰۱</span><div><h2>نوع جلسه</h2><p>قالب پیشنهادی دستور جلسه با این انتخاب هماهنگ می‌شود.</p></div></div>
        <div class="meeting-type-options">
          <?php foreach ($types as $key => $type): ?>
            <label class="meeting-type-option <?= $selectedType === $key ? 'is-selected' : '' ?>">
              <input type="radio" name="meeting_type" value="<?= e($key) ?>" <?= $selectedType === $key ? 'checked' : '' ?> required>
              <span class="meeting-type-radio" aria-hidden="true"></span>
              <span class="meeting-type-copy"><b><?= e($type['label']) ?></b><small><?= e($type['description']) ?></small></span>
              <span class="meeting-type-glyph" aria-hidden="true"><?= $key === 'one_to_one' ? '↔' : ($key === 'one_to_many' ? '⌁' : '◎') ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </section>
      <section class="meeting-form-section">
        <div class="meeting-form-section-heading"><span>۰۲</span><div><h2>هدف و زمان</h2><p>هدف کوتاه کمک می‌کند پیش از دعوت، نتیجهٔ مورد انتظار را دقیق کنید.</p></div></div>
        <div class="meeting-form-fields">
          <label class="meeting-field meeting-field-full" for="meeting-title"><b>عنوان جلسه</b><input id="meeting-title" name="title" type="text" maxlength="150" value="<?= e(isset($oldInput['title']) ? $oldInput['title'] : '') ?>" placeholder="مثلاً: برنامه‌ریزی فصل آینده" required><small>عنوانی کوتاه که شرکت‌کنندگان به‌آسانی تشخیص دهند.</small></label>
          <label class="meeting-field meeting-field-full" for="meeting-purpose"><b>هدف جلسه <span>اختیاری</span></b><textarea id="meeting-purpose" name="purpose" rows="3" maxlength="1500" placeholder="در پایان جلسه می‌خواهیم به چه نتیجه‌ای برسیم؟"><?= e(isset($oldInput['purpose']) ? $oldInput['purpose'] : '') ?></textarea><small>این متن برای آماده‌سازی جلسه استفاده می‌شود و در صفحهٔ جلسه قابل مرور خواهد بود.</small></label>
          <div class="meeting-field meeting-start-field">
            <b>زمان شروع</b>
            <input id="meeting-start" name="starts_at" type="datetime-local" value="<?= e($selectedStart) ?>" required data-native-start>
            <div class="jalali-picker" data-jalali-picker hidden>
              <div class="jalali-date-time-row">
                <div class="jalali-date-control"><label for="jalali-date-display">تاریخ شمسی</label><button id="jalali-date-display" class="jalali-date-trigger" type="button" aria-haspopup="dialog" aria-expanded="false" aria-controls="jalali-calendar"><span aria-hidden="true">▦</span><span data-jalali-date-label></span><span class="jalali-trigger-chevron" aria-hidden="true">⌄</span></button></div>
                <label class="jalali-time-control" for="meeting-time"><span>ساعت تهران</span><input id="meeting-time" type="time" value="16:30" required></label>
              </div>
              <input id="meeting-start-value" type="hidden">
              <div id="jalali-calendar" class="jalali-calendar" role="dialog" aria-label="انتخاب تاریخ شمسی" hidden>
                <div class="jalali-calendar-header"><button type="button" data-jalali-prev aria-label="ماه قبل">‹</button><div><b data-jalali-month></b><small>تقویم هجری شمسی</small></div><button type="button" data-jalali-next aria-label="ماه بعد">›</button></div>
                <div class="jalali-calendar-weekdays" aria-hidden="true"><span>ش</span><span>ی</span><span>د</span><span>س</span><span>چ</span><span>پ</span><span>ج</span></div>
                <div class="jalali-calendar-grid" data-jalali-days role="grid" aria-label="روزهای ماه"></div>
                <div class="jalali-calendar-footer"><span>هفته از شنبه آغاز می‌شود</span><button type="button" data-jalali-today>رفتن به امروز</button></div>
              </div>
            </div>
            <small>تاریخ با تقویم شمسی و ساعت تهران ثبت می‌شود.</small>
          </div>
          <label class="meeting-field" for="meeting-duration"><b>مدت جلسه</b><select id="meeting-duration" name="duration_minutes" required><?php foreach (array(15, 30, 45, 60, 90, 120) as $minutes): ?><option value="<?= $minutes ?>" <?= (string) $minutes === (string) $selectedDuration ? 'selected' : '' ?>><?= $minutes ?> دقیقه</option><?php endforeach; ?></select><small>زمان‌ها در دستور جلسه تقسیم می‌شوند.</small></label>
        </div>
      </section>
      <aside class="meeting-create-note"><span aria-hidden="true">i</span><p>پس از ثبت، برنامه و پیوند امن دعوت آماده می‌شود. مهمان می‌تواند بدون ساخت حساب وارد پیش‌ورود شود؛ تماس تصویری پس از اتصال سرویس ویدئو فعال خواهد شد.</p></aside>
      <div class="meeting-form-actions"><a class="text-link" href="/smart-meetings">جلسات من</a><button class="button button-primary" type="submit">ساخت جلسه <span aria-hidden="true">←</span></button></div>
    </form>
  </section>
</main>
