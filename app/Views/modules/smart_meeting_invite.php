<?php
if (!defined('APP_ENTRY')) { http_response_code(404); exit; }
$isGuestRegistered = !empty($meeting) && !empty($guest) && (int) $guest['invite_id'] === (int) $meeting['invite_id'];
?>
<main id="main" class="meeting-invite-page">
  <section class="container meeting-invite-shell">
    <?php if (empty($meeting)): ?>
      <div class="meeting-invite-public-card"><span class="meeting-start-icon" aria-hidden="true">!</span><span class="section-kicker"><span>پیوند دعوت</span><span class="kicker-line"></span></span><h1>این دعوت‌نامه معتبر نیست</h1><p>ممکن است پیوند منقضی، لغو یا با پیوند تازه جایگزین شده باشد. از میزبان جلسه پیوند جدید بگیرید.</p><a class="button button-primary" href="/products/smart-meetings">آشنایی با جلسه‌یار <span aria-hidden="true">←</span></a></div>
    <?php else: ?>
      <div class="meeting-invite-public-card">
        <span class="meeting-start-icon" aria-hidden="true">✳</span>
        <span class="section-kicker"><span>دعوت به جلسه</span><span class="kicker-line"></span></span>
        <h1><?= e($meeting['title']) ?></h1>
        <p>برای آماده‌سازی ورود، نامی برای نمایش به میزبان انتخاب کنید.</p>
        <div class="meeting-invite-meta"><span><?= e((new \App\Modules\SmartMeetings\Services\MeetingPreparationService())->typeLabel($meeting['meeting_type'])) ?></span><span><?= (int) $meeting['duration_minutes'] ?> دقیقه</span><span>زمان تهران: <?= e((new DateTimeImmutable($meeting['starts_at'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Asia/Tehran'))->format('Y-m-d H:i')) ?></span></div>
        <?php if (!empty($flash)): ?><div class="auth-alert auth-alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div><?php endif; ?>
        <?php if ($isGuestRegistered): ?>
          <div class="meeting-guest-waiting"><span aria-hidden="true">✓</span><div><b>آماده‌سازی ورود انجام شد، <?= e($guest['display_name']) ?></b><p>ثبت نام نمایشی و تأیید اطلاعیه انجام شد. برای ورود به تماس تصویری از دکمهٔ زیر استفاده کنید.</p></div></div>
          <?php if (!empty($meeting['google_meet_url'])): ?><a class="button button-primary meeting-guest-join" href="<?= e($meeting['google_meet_url']) ?>" target="_blank" rel="noopener noreferrer">پیوستن به Google Meet <span aria-hidden="true">↗</span></a><?php else: ?><div class="meeting-guest-waiting"><span aria-hidden="true">◷</span><div><b>لینک تماس هنوز آماده نیست</b><p>به‌محض اینکه میزبان اتاق Google Meet را بسازد، دکمهٔ پیوستن در همین صفحه نمایش داده می‌شود.</p></div></div><?php endif; ?>
        <?php else: ?>
          <form method="post" action="/smart-meetings/invite?token=<?= e(rawurlencode($token)) ?>" class="meeting-guest-form">
            <?php csrf_field(); ?>
            <label for="guest-display-name">نام نمایشی</label>
            <input id="guest-display-name" type="text" name="display_name" minlength="2" maxlength="80" autocomplete="name" required>
            <label class="meeting-guest-consent"><input type="checkbox" name="privacy_acknowledged" value="1" required><span>اطلاع دارم نام نمایشی و زمان تأیید من برای مدیریت دعوت جلسه ذخیره می‌شود. ضبط یا پردازش محتوای جلسه در این مرحله فعال نیست.</span></label>
            <button class="button button-primary" type="submit">ادامه و ثبت ورود <span aria-hidden="true">←</span></button>
          </form>
        <?php endif; ?>
        <aside class="meeting-provider-note"><span aria-hidden="true">i</span><div><b>تماس از طریق Google Meet</b><p>با پیوند دعوت فقط اطلاعات ورود به جلسه ثبت می‌شود. ضبط، رونویسی و پردازش هوش مصنوعی محتوای تماس در این نسخه فعال نیست.</p></div></aside>
      </div>
    <?php endif; ?>
  </section>
</main>
