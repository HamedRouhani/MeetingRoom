<?php
if (!defined('APP_ENTRY')) {
    http_response_code(404);
    exit;
}
?>
<main id="main" class="meeting-start-page">
  <section class="container meeting-start-shell">
    <div class="meeting-start-card">
      <a class="back-link" href="/products/smart-meetings"><span aria-hidden="true">→</span> بازگشت به جلسه‌یار</a>
      <div class="meeting-start-icon" aria-hidden="true"><?= $intent === 'create' ? '＋' : '↗' ?></div>
      <span class="section-kicker"><span>محیط جلسه‌یار</span><span class="kicker-line"></span></span>
      <h1><?= e($intentLabel) ?></h1>
      <?php if ($intent === 'create'): ?>
        <p>ورود شما انجام شد. گام بعدی ساخت جلسه، انتخاب نوع جلسه و ثبت عنوان، هدف و زمان است.</p>
        <div class="meeting-start-status"><span aria-hidden="true">◷</span><div><b>ساختار پیشنهادی بر اساس نوع جلسه</b><small>پس از ثبت برنامه، دستور جلسهٔ قابل ویرایش برایتان آماده می‌شود.</small></div></div>
        <a class="button button-primary" href="/smart-meetings/create">ادامه و برنامه‌ریزی <span aria-hidden="true">←</span></a>
      <?php else: ?>
        <p>برای ادامه، پیوند کامل دعوت‌نامه یا کد دعوت را وارد کنید. برای پیوستن به جلسه حساب کاربری لازم نیست.</p>
        <?php if (!empty($flash)): ?><div class="auth-alert auth-alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div><?php endif; ?>
        <form method="post" action="/smart-meetings/invite/open" class="meeting-guest-form">
          <?php csrf_field(); ?>
          <label for="meeting-invite-link">پیوند یا کد دعوت</label>
          <input id="meeting-invite-link" type="text" name="invite_link" maxlength="500" placeholder="https://…/smart-meetings/invite?token=…" dir="ltr" autocomplete="off" required>
          <button class="button button-primary" type="submit">بررسی دعوت‌نامه <span aria-hidden="true">←</span></button>
        </form>
      <?php endif; ?>
      <?php if ($intent === 'join'): ?><div class="meeting-start-status"><span aria-hidden="true">i</span><div><b>اتاق تماس تصویری هنوز فعال نشده است</b><small>پیش‌ورود و تأیید اطلاعیه آماده‌اند؛ حضور در تماس پس از اتصال ارائه‌دهندهٔ ویدئو فعال می‌شود.</small></div></div><?php endif; ?>
    </div>
  </section>
</main>
