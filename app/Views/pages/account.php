<?php
if (!defined('APP_ENTRY')) { http_response_code(404); exit; }
?>
<main id="main" class="account-page"><section class="container account-card"><span class="platform-badge"><span></span> محیط کاربری</span><h1>خوش آمدید</h1><p>ورود با شمارهٔ <b dir="ltr"><?= e($mobile) ?></b> انجام شده است. ابزارهای نرم‌افزاری این محیط به‌تدریج در دسترس قرار می‌گیرند.</p><div class="account-coming">✳ <span>به‌زودی؛ ابزارهای هوشمند برای کارِ هدفمندتر</span></div><form method="post" action="/logout"><?php csrf_field(); ?><button type="submit" class="button button-outline">خروج از حساب</button></form></section></main>
