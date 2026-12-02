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
      <?php else: ?>
        <p>ورود شما انجام شد. در مسیر پیوستن، دعوت‌نامه یا کد جلسه را بررسی می‌کنید و سپس وارد فضای همان جلسه می‌شوید.</p>
      <?php endif; ?>
      <div class="meeting-start-status"><span aria-hidden="true">◷</span><div><b>این بخش در حال آماده‌سازی است</b><small>محیط معرفی عمومی آماده است؛ فرایند اجرایی جلسه در گام بعدی توسعه می‌آید.</small></div></div>
      <a class="button button-primary" href="/products/smart-meetings">ادامهٔ آشنایی با محیط <span aria-hidden="true">←</span></a>
    </div>
  </section>
</main>
