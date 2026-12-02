<?php
if (!defined('APP_ENTRY')) { http_response_code(404); exit; }
?>
<main id="main" class="account-page"><section class="container account-card"><span class="platform-badge"><span></span> محیط کاربری</span><h1>خوش آمدید</h1><p>ورود با شناسهٔ <b dir="ltr"><?= e(isset($identity) ? $identity : $mobile) ?></b> انجام شده است. ابزارهای نرم‌افزاری این محیط به‌تدریج در دسترس قرار می‌گیرند.</p><div class="account-coming">✳ <span>به‌زودی؛ ابزارهای هوشمند برای کارِ هدفمندتر</span></div><div class="account-actions"><a class="button button-primary" href="/smart-meetings">ورود به جلسه‌یار <span aria-hidden="true">←</span></a><form method="post" action="/logout"><?php csrf_field(); ?><button type="submit" class="button button-outline">خروج از حساب</button></form></div></section></main>
<?php if (!empty($showLoginSuccess)): ?>
<div class="login-success-overlay" data-login-success>
  <section class="login-success-modal" role="dialog" aria-modal="true" aria-labelledby="login-success-title" aria-describedby="login-success-description">
    <span class="login-success-icon" aria-hidden="true">✓</span>
    <p class="login-success-eyebrow">AI Productivity Strategy</p>
    <h2 id="login-success-title">ورود موفق بود</h2>
    <p id="login-success-description">شناسهٔ ورود شما <b dir="ltr"><?= e(isset($identity) ? $identity : $mobile) ?></b> است.</p>
    <p class="login-success-countdown">تا انتقال به صفحهٔ اصلی <strong data-login-countdown>۳</strong> ثانیه</p>
    <a class="button button-primary" href="/">رفتن به صفحهٔ اصلی</a>
  </section>
</div>
<?php endif; ?>
