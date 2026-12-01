<?php
if (!defined('APP_ENTRY')) {
    http_response_code(404);
    exit;
}
?>
<!doctype html>
<html lang="fa" dir="rtl" data-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f7f7f2">
  <link rel="icon" type="image/svg+xml" href="/assets/images/brand-mark.svg">
  <meta name="description" content="<?= isset($pageDescription) ? htmlspecialchars($pageDescription, ENT_QUOTES, 'UTF-8') : 'AI Productivity Strategy؛ همراه شما برای پیوند هوش مصنوعی، بهره‌وری و استراتژی در کار روزمره.' ?>">
  <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') : 'AI Productivity Strategy | هوشمندتر کار کنید، هدفمندتر پیش بروید' ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/site.css">
  <script src="/assets/js/site.js" defer></script>
</head>
<body>
  <a class="skip-link" href="#main">رفتن به محتوای اصلی</a>
  <header class="site-header">
    <div class="container header-inner">
      <a class="brand" href="/" aria-label="AI Productivity Strategy، صفحهٔ اصلی">
        <img class="brand-mark" src="/assets/images/brand-mark.svg" alt="" width="42" height="42" aria-hidden="true">
        <span class="brand-name"><strong>AI</strong><span>PRODUCTIVITY</span><small>STRATEGY</small></span>
      </a>
      <button class="menu-toggle" type="button" aria-label="باز کردن منو" aria-expanded="false" aria-controls="primary-nav">
        <span></span><span></span>
      </button>
      <nav class="primary-nav" id="primary-nav" aria-label="منوی اصلی">
        <a href="/#approach">رویکرد ما</a>
        <a href="/#services">حوزه‌های کاری</a>
        <a href="/#platform">محیط نرم‌افزارها</a>
        <a href="/#about">دربارهٔ ما</a>
        <a href="/contact">تماس با ما</a>
        <a class="nav-cta" href="<?= !empty($_SESSION['user_id']) ? '/account' : '/login' ?>"><?php if (!empty($_SESSION['user_id'])): ?><?php $navIdentity = isset($_SESSION['user_identifier']) ? $_SESSION['user_identifier'] : (isset($_SESSION['user_mobile']) ? $_SESSION['user_mobile'] : ''); ?><b class="nav-user-mobile" dir="ltr" aria-label="شناسهٔ ورود: <?= e($navIdentity) ?>"><?= e($navIdentity) ?></b><?php else: ?>ورود کاربران<?php endif; ?> <span aria-hidden="true">←</span></a>
      </nav>
      <button class="theme-toggle" type="button" aria-label="فعال‌کردن حالت تاریک" title="تغییر حالت نمایش">
        <svg class="icon-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.2 15.1A8.4 8.4 0 0 1 8.9 3.8 8.5 8.5 0 1 0 20.2 15Z"/></svg>
        <svg class="icon-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/></svg>
      </button>
    </div>
  </header>

  <?php require $contentView; ?>

  <footer class="site-footer"><div class="container footer-main"><a class="brand footer-brand" href="/" aria-label="AI Productivity Strategy، بازگشت به بالا"><img class="brand-mark" src="/assets/images/brand-mark.svg" alt="" width="42" height="42" aria-hidden="true"><span class="brand-name"><strong>AI</strong><span>PRODUCTIVITY</span><small>STRATEGY</small></span></a><p>هوش مصنوعی، بهره‌وری و استراتژی<br>برای آیندهٔ بهترِ کار.</p><nav aria-label="پیوندهای پاورقی"><a href="/#approach">رویکرد ما</a><a href="/#services">حوزه‌های کاری</a><a href="/#platform">نرم‌افزارها</a><a href="/contact">تماس با ما</a></nav><a class="back-top" href="/#top">بازگشت به بالا ↑</a></div><div class="container footer-bottom"><span>© <span id="current-year">2026</span> AI Productivity Strategy</span><span>ساخته‌شده برای کارِ هدفمندتر</span></div></footer>
</body>
</html>
