<?php
if (!defined('APP_ENTRY')) { http_response_code(404); exit; }
$activeMethod = isset($activeMethod) ? $activeMethod : 'mobile';
?>
<main id="main" class="auth-page">
  <section class="container auth-shell">
    <div class="auth-aside">
      <span class="auth-eyebrow">AI PRODUCTIVITY STRATEGY</span>
      <h1>ورود به مسیر<br><span>هوشمندتر کار کردن</span></h1>
      <p>با روش دلخواهتان وارد محیط ابزارهای هوشمند شوید؛ فضایی برای پیوند هوش مصنوعی، بهره‌وری و استراتژی.</p>
      <div class="auth-points"><span>✳</span><span>تمرکز بر کارهای ارزشمند</span><span>↗</span><span>تصمیم‌گیری هدفمند</span></div>
      <a class="auth-back-link" href="/">بازگشت به صفحهٔ اصلی <span aria-hidden="true">←</span></a>
    </div>
    <div class="auth-card auth-card-methods">
      <div class="auth-card-mark" aria-hidden="true">✳</div>
      <span class="auth-card-kicker">محیط کاربری</span>
      <h2>به حساب خود وارد شوید</h2>
      <p class="auth-card-intro">روش ورود را انتخاب کنید تا ادامه دهید.</p>
      <?php if (!empty($authContext)): ?><div class="auth-intent-note" role="status"><span aria-hidden="true">✳</span><?= e($authContext) ?></div><?php endif; ?>
      <?php if ($flash): ?><div class="auth-alert auth-alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div><?php endif; ?>
      <div class="auth-method-switch" role="group" aria-label="روش ورود">
        <button type="button" class="auth-method-tab <?= $activeMethod === 'mobile' ? 'is-active' : '' ?>" aria-pressed="<?= $activeMethod === 'mobile' ? 'true' : 'false' ?>" aria-controls="login-panel-mobile" data-auth-tab="mobile">موبایل</button>
        <button type="button" class="auth-method-tab <?= $activeMethod === 'email' ? 'is-active' : '' ?>" aria-pressed="<?= $activeMethod === 'email' ? 'true' : 'false' ?>" aria-controls="login-panel-email" data-auth-tab="email">ایمیل</button>
        <a class="auth-method-google" href="/auth/google" aria-label="ورود با گوگل"><span class="google-g" aria-hidden="true">G</span><span>گوگل</span></a>
      </div>

      <section id="login-panel-mobile" class="auth-method-panel" aria-label="ورود با موبایل" data-auth-panel="mobile" <?= $activeMethod === 'mobile' ? '' : 'hidden' ?>>
        <?php if ($challengeId > 0): ?>
          <h3 class="auth-panel-title">کد پیامکی را وارد کنید</h3>
          <p class="auth-panel-intro">کد پنج‌رقمی ارسال‌شده به شمارهٔ شما را وارد کنید.</p>
          <form method="post" action="/otp/verify" class="auth-form">
            <?php csrf_field(); ?>
            <label id="otp-code-label" for="otp-code">کد پنج‌رقمی</label>
            <div class="otp-code-entry" data-otp-entry>
              <div class="otp-code-boxes" role="group" aria-labelledby="otp-code-label" dir="ltr">
                <input type="text" inputmode="numeric" pattern="[0-9]" maxlength="5" aria-label="رقم اول کد" autocomplete="one-time-code" data-otp-digit disabled>
                <input type="text" inputmode="numeric" pattern="[0-9]" maxlength="1" aria-label="رقم دوم کد" data-otp-digit disabled>
                <input type="text" inputmode="numeric" pattern="[0-9]" maxlength="1" aria-label="رقم سوم کد" data-otp-digit disabled>
                <input type="text" inputmode="numeric" pattern="[0-9]" maxlength="1" aria-label="رقم چهارم کد" data-otp-digit disabled>
                <input type="text" inputmode="numeric" pattern="[0-9]" maxlength="1" aria-label="رقم پنجم کد" data-otp-digit disabled>
              </div>
              <input id="otp-code" class="otp-code-single" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9۰-۹٠-٩]{5}" maxlength="5" placeholder="•••••" required data-otp-combined>
              <p class="otp-code-error" data-otp-error role="alert" hidden>هر پنج رقم کد را وارد کنید.</p>
            </div>
            <p class="auth-mobile-hint">شمارهٔ ثبت‌شده: <b dir="ltr"><?= e($mobile) ?></b></p>
            <button class="button button-primary auth-submit" type="submit">بررسی کد <span aria-hidden="true">←</span></button>
          </form>
          <form method="post" action="/otp/send" class="auth-secondary-form"><?php csrf_field(); ?><input type="hidden" name="mobile" value="<?= e($mobile) ?>"><button type="submit" class="auth-text-button">درخواست دوبارهٔ کد</button></form>
        <?php else: ?>
          <p class="auth-panel-intro">کد ورود به شمارهٔ شما پیامک می‌شود.</p>
          <form method="post" action="/otp/send" class="auth-form">
            <?php csrf_field(); ?>
            <label for="mobile">شمارهٔ موبایل</label>
            <input id="mobile" name="mobile" type="tel" inputmode="tel" autocomplete="tel" dir="ltr" placeholder="09123456789" pattern="[0-9۰-۹٠-٩+()\s-]{10,16}" maxlength="16" required>
            <button class="button button-primary auth-submit" type="submit">ادامه و ارسال کد <span aria-hidden="true">←</span></button>
          </form>
        <?php endif; ?>
        <div class="otp-delivery-note"><span aria-hidden="true">i</span><p>کد تأیید از طریق پیامک ارسال می‌شود؛ آن را فقط در همین صفحه وارد کنید.</p></div>
      </section>

      <section id="login-panel-email" class="auth-method-panel" aria-label="ورود با ایمیل" data-auth-panel="email" <?= $activeMethod === 'email' ? '' : 'hidden' ?>>
        <?php if ($emailChallengeId > 0): ?>
          <h3 class="auth-panel-title">کد ایمیل را وارد کنید</h3>
          <p class="auth-panel-intro">کد پنج‌رقمی ارسال‌شده به نشانی زیر را وارد کنید.</p>
          <form method="post" action="/email-otp/verify" class="auth-form">
            <?php csrf_field(); ?>
            <label id="email-otp-code-label" for="email-otp-code">کد پنج‌رقمی</label>
            <div class="otp-code-entry" data-otp-entry>
              <div class="otp-code-boxes" role="group" aria-labelledby="email-otp-code-label" dir="ltr">
                <input type="text" inputmode="numeric" pattern="[0-9]" maxlength="5" aria-label="رقم اول کد" autocomplete="one-time-code" data-otp-digit disabled>
                <input type="text" inputmode="numeric" pattern="[0-9]" maxlength="1" aria-label="رقم دوم کد" data-otp-digit disabled>
                <input type="text" inputmode="numeric" pattern="[0-9]" maxlength="1" aria-label="رقم سوم کد" data-otp-digit disabled>
                <input type="text" inputmode="numeric" pattern="[0-9]" maxlength="1" aria-label="رقم چهارم کد" data-otp-digit disabled>
                <input type="text" inputmode="numeric" pattern="[0-9]" maxlength="1" aria-label="رقم پنجم کد" autocomplete="off" data-otp-digit disabled>
              </div>
              <input id="email-otp-code" class="otp-code-single" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9۰-۹٠-٩]{5}" maxlength="5" placeholder="•••••" required data-otp-combined>
              <p class="otp-code-error" data-otp-error role="alert" hidden>هر پنج رقم کد را وارد کنید.</p>
            </div>
            <p class="auth-mobile-hint">ایمیل ثبت‌شده: <b dir="ltr"><?= e($email) ?></b></p>
            <button class="button button-primary auth-submit" type="submit">تأیید و ورود <span aria-hidden="true">←</span></button>
          </form>
          <form method="post" action="/email-otp/send" class="auth-secondary-form"><?php csrf_field(); ?><input type="hidden" name="email" value="<?= e($email) ?>"><button type="submit" class="auth-text-button">ارسال دوبارهٔ کد</button></form>
        <?php else: ?>
          <p class="auth-panel-intro">کد ورود به ایمیل شما فرستاده می‌شود.</p>
          <form method="post" action="/email-otp/send" class="auth-form">
            <?php csrf_field(); ?>
            <label for="email">نشانی ایمیل</label>
            <input id="email" name="email" type="email" inputmode="email" autocomplete="email" dir="ltr" placeholder="name@example.com" maxlength="254" required>
            <button class="button button-primary auth-submit" type="submit">ارسال کد ورود <span aria-hidden="true">←</span></button>
          </form>
        <?php endif; ?>
        <div class="otp-delivery-note"><span aria-hidden="true">i</span><p>کد یک‌بارمصرف برای ورود به حساب شما ارسال می‌شود و پس از چند دقیقه منقضی خواهد شد.</p></div>
      </section>
    </div>
  </section>
</main>
