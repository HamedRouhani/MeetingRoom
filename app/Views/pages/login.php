<?php
if (!defined('APP_ENTRY')) { http_response_code(404); exit; }
?>
<main id="main" class="auth-page">
  <section class="container auth-shell">
    <div class="auth-aside">
      <span class="auth-eyebrow">AI PRODUCTIVITY STRATEGY</span>
      <h1>ورود به مسیر<br><span>هوشمندتر کار کردن</span></h1>
      <p>با یک شمارهٔ موبایل وارد محیط کاربری شوید؛ جایی برای ابزارهایی که با هوش مصنوعی، بهره‌وری و استراتژی معنا پیدا می‌کنند.</p>
      <div class="auth-points"><span>✳</span><span>تمرکز بر کارهای ارزشمند</span><span>↗</span><span>تصمیم‌گیری هدفمند</span></div>
      <a class="auth-back-link" href="/">بازگشت به صفحهٔ اصلی <span aria-hidden="true">←</span></a>
    </div>
    <div class="auth-card">
      <div class="auth-card-mark" aria-hidden="true">✳</div>
      <span class="auth-card-kicker">محیط کاربری</span>
      <h2><?= $challengeId > 0 ? 'کد تأیید را وارد کنید' : 'ورود با شمارهٔ موبایل' ?></h2>
      <p class="auth-card-intro"><?= $challengeId > 0 ? 'کد پنج‌رقمی را وارد کنید تا شمارهٔ شما بررسی شود.' : 'برای ادامه، شمارهٔ موبایل خود را وارد کنید.' ?></p>
      <?php if ($flash): ?><div class="auth-alert auth-alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div><?php endif; ?>
      <?php if ($challengeId > 0): ?>
        <form method="post" action="/otp/verify" class="auth-form">
          <?php csrf_field(); ?>
          <label for="otp-code">کد پنج‌رقمی</label>
          <input id="otp-code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9۰-۹٠-٩]{5}" maxlength="5" placeholder="•••••" required>
          <p class="auth-mobile-hint">شمارهٔ ثبت‌شده: <b dir="ltr"><?= e($mobile) ?></b></p>
          <button class="button button-primary auth-submit" type="submit">بررسی کد <span aria-hidden="true">←</span></button>
        </form>
        <form method="post" action="/otp/send" class="auth-secondary-form">
          <?php csrf_field(); ?><input type="hidden" name="mobile" value="<?= e($mobile) ?>">
          <button type="submit" class="auth-text-button">درخواست دوبارهٔ کد</button>
        </form>
      <?php else: ?>
        <form method="post" action="/otp/send" class="auth-form">
          <?php csrf_field(); ?>
          <label for="mobile">شمارهٔ موبایل</label>
          <input id="mobile" name="mobile" type="tel" inputmode="tel" autocomplete="tel" dir="ltr" placeholder="09123456789" pattern="[0-9۰-۹٠-٩+()\s-]{10,16}" maxlength="16" required>
          <button class="button button-primary auth-submit" type="submit">ادامه و ارسال درخواست <span aria-hidden="true">←</span></button>
        </form>
      <?php endif; ?>
      <div class="otp-delivery-note"><span aria-hidden="true">i</span><p>کد تأیید از طریق پیامک برای شما ارسال می‌شود. آن را فقط در همین صفحه وارد کنید؛ کد در صفحه نمایش داده نمی‌شود.</p></div>
    </div>
  </section>
</main>
