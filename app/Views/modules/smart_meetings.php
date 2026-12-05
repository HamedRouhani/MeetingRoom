<?php
if (!defined('APP_ENTRY')) {
    http_response_code(404);
    exit;
}
?>
<main id="main" class="smart-meetings-page">
  <section class="smart-meeting-hero section-pad">
    <div class="container smart-meeting-hero-grid">
      <div class="smart-meeting-copy">
        <a class="back-link" href="/products"><span aria-hidden="true">→</span> همهٔ محصولات</a>
        <span class="product-status"><i aria-hidden="true"></i> در حال طراحی و اعتبارسنجی فنی</span>
        <h1>جلسه‌یار هوشمند؛<br>از گفت‌وگو تا <span>اقدام.</span></h1>
        <p class="product-lead">جلسه‌ای بهتر فقط جلسه‌ای نیست که خلاصه شود؛ هدفش روشن است، تصمیم‌هایش ثبت می‌شوند و اقدام‌هایش پیگیری‌پذیرند.</p>
        <div class="hero-actions"><?php if (!empty($_SESSION['user_id'])): ?><a class="button button-outline" href="/smart-meetings">جلسات من</a><?php endif; ?><a class="button button-primary" href="/smart-meetings/start/create">ساخت جلسه <span aria-hidden="true">←</span></a><a class="button button-outline" href="/smart-meetings/start/join">پیوستن به جلسه</a></div>
        <p class="meeting-auth-hint"><span aria-hidden="true">◉</span> برای آشنایی با محیط ورود لازم نیست؛ ساخت جلسه ورود می‌خواهد و مهمان با پیوند دعوت وارد پیش‌ورود می‌شود.</p>
      </div>
      <div class="meeting-flow-art" aria-label="چرخهٔ جلسهٔ هدفمند"><div class="meeting-flow-ring"></div><div class="meeting-flow-center"><span>✳</span><b>جلسهٔ<br>هدفمند</b></div><div class="meeting-flow-node flow-node-one"><span>۱</span>آماده‌سازی</div><div class="meeting-flow-node flow-node-two"><span>۲</span>گفت‌وگو</div><div class="meeting-flow-node flow-node-three"><span>۳</span>اقدام</div></div>
    </div>
  </section>
  <section class="workspace-preview-section section-pad" id="workspace-preview">
    <div class="container">
      <div class="section-heading workspace-preview-heading"><div><div class="section-kicker"><span>نگاهی به محیط</span><span class="kicker-line"></span></div><h2>فضای جلسه‌یار،<br><span>پیش از ورود.</span></h2></div><p>مرور بخش‌ها و شناخت مسیر کاملاً آزاد است. وقتی بخواهید جلسه بسازید یا به جلسه‌ای بپیوندید، آن‌وقت وارد حساب می‌شوید.</p></div>
      <div class="workspace-preview-frame">
        <aside class="workspace-preview-sidebar" aria-label="بخش‌های جلسه‌یار">
          <a class="workspace-mini-brand" href="/products/smart-meetings"><span>✳</span><b>جلسه‌یار</b></a>
          <span class="workspace-nav-caption">فضای جلسه</span>
          <a class="workspace-nav-link is-active" href="#workspace-preview" aria-current="page"><span>⌂</span> نمای کلی</a>
          <a class="workspace-nav-link" href="/smart-meetings/start/create"><span>＋</span> ساخت جلسه <i>ورود</i></a>
          <a class="workspace-nav-link" href="/smart-meetings/start/join"><span>↗</span> پیوستن <i>دعوت</i></a>
          <span class="workspace-nav-caption workspace-nav-caption-lower">راهنما</span>
          <a class="workspace-nav-link" href="#experience"><span>☷</span> مسیر جلسه</a>
          <a class="workspace-nav-link" href="#types"><span>◫</span> انواع جلسه</a>
          <div class="workspace-sidebar-note"><span>✳</span><b>هدفمندتر برگزار کنید</b><small>از هدف روشن تا اقدام قابل پیگیری</small></div>
        </aside>
        <div class="workspace-preview-content">
          <div class="workspace-preview-topbar"><span>جلسه‌یار هوشمند <b>پیش‌نمایش محیط</b></span><a href="/products/smart-meetings">معرفی ماژول <span aria-hidden="true">←</span></a></div>
          <div class="workspace-welcome"><div><span class="workspace-overline">فضای کاری شما</span><h3>جلسه‌ای با نتیجهٔ روشن بسازید.</h3><p>هدف را مشخص کنید، افراد را دعوت کنید و خروجی جلسه را برای پیگیری آماده نگه دارید.</p></div><div class="workspace-actions"><a class="button button-primary" href="/smart-meetings/start/create">ساخت جلسه <span aria-hidden="true">＋</span></a><a class="workspace-join-link" href="/smart-meetings/start/join">پیوستن با دعوت‌نامه <span aria-hidden="true">←</span></a></div></div>
          <div class="workspace-feature-row"><a href="#types"><span>۰۳</span><b>قالب جلسه</b><small>انتخاب متناسب با جمع</small></a><a href="#experience"><span>۰۳</span><b>گام همراهی</b><small>پیش، حین و پس از جلسه</small></a><a href="#experience"><span>انتخابی</span><b>خروجی هوشمند</b><small>با تأیید میزبان</small></a></div>
          <div class="workspace-sessions-panel"><div class="workspace-panel-heading"><div><span class="workspace-overline">فضای شخصی شما</span><h4>جلسات و دعوت‌ها</h4></div><span class="workspace-readonly-badge">پیش‌نمایش</span></div><div class="workspace-empty-state"><span aria-hidden="true">◷</span><b>جلسه‌ها بعد از ورود میزبان اینجا نمایش داده می‌شوند</b><p>برای ساخت و مدیریت جلسه، ورود میزبان لازم است. مهمان می‌تواند با پیوند دعوت و بدون حساب وارد پیش‌ورود شود.</p><a href="/smart-meetings/start/create">شروع با ساخت جلسه <span aria-hidden="true">←</span></a></div></div>
        </div>
      </div>
    </div>
  </section>
  <section class="meeting-experience section-pad" id="experience">
    <div class="container">
      <div class="section-heading"><div><div class="section-kicker"><span>تجربه‌ای در سه گام</span><span class="kicker-line"></span></div><h2>جلسه از قبل آماده،<br><span>نتیجه‌اش ماندگار.</span></h2></div><p>از گفت‌وگوی دونفره تا جلسهٔ گروهی، قالب جلسه با هدف و تعداد افراد هماهنگ می‌شود.</p></div>
      <div class="meeting-stage-grid">
        <article><span>پیش از جلسه</span><b>با هدفی روشن شروع کنید</b><p>هدف و نتیجهٔ مورد انتظار را مشخص کنید؛ دستور جلسه، تقسیم زمان و پرسش‌های پیشنهادی مسیر را واضح‌تر می‌کنند.</p></article>
        <article><span>حین جلسه</span><b>گفت‌وگو را روی موضوع نگه دارید</b><p>میزبان می‌تواند زمان و موضوع‌ها را دنبال کند و برای مشارکت بهتر گروه، از پرسش یا دور گفت‌وگو کمک بگیرد.</p></article>
        <article><span>پس از جلسه</span><b>تصمیم را به اقدام وصل کنید</b><p>تصمیم‌ها، مسئول هر کار، موعد و پرسش‌های باز در خروجی جلسه کنار هم قرار می‌گیرند تا پیگیری آسان شود.</p></article>
      </div>
    </div>
  </section>
  <section class="meeting-types section-pad" id="types">
    <div class="container meeting-types-inner"><div><div class="section-kicker"><span>متناسب با جمع شما</span><span class="kicker-line"></span></div><h2>یک‌به‌یک، یک‌به‌چند<br>و چندبه‌چند</h2><p>تجربهٔ هر نوع جلسه با نقش‌ها و نیازهای همان جمع طراحی می‌شود؛ از گفت‌وگوی متمرکز تا رویداد و تصمیم‌گیری تیمی.</p></div><div class="meeting-type-list"><div><span>۰۱</span><b>یک‌به‌یک</b><small>تعهدهای روشن و گفت‌وگوی عمیق</small></div><div><span>۰۲</span><b>یک‌به‌چند</b><small>ارائه، پرسش‌وپاسخ و مشارکت</small></div><div><span>۰۳</span><b>چندبه‌چند</b><small>تصمیم مشترک و مسئولیت‌های مشخص</small></div></div></div>
  </section>
  <section class="meeting-readiness">
    <div class="container meeting-readiness-inner"><span class="readiness-mark" aria-hidden="true">i</span><div><b>ساخت مسئولانه، با وضعیت شفاف</b><p>اتصال تماس تصویری و هرگونه پردازش محتوای جلسه پس از تأیید فنی دسترسی‌ها و کنترل‌های حریم خصوصی انجام می‌شود. تا آن زمان، ضبط یا خلاصه‌سازی خودکار وعده داده نمی‌شود.</p></div><a class="button button-outline" href="/contact">تماس با ما <span aria-hidden="true">←</span></a></div>
  </section>
</main>
