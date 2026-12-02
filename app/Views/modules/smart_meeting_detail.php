<?php
if (!defined('APP_ENTRY')) { http_response_code(404); exit; }
?>
<main id="main" class="meeting-detail-page">
  <section class="container meeting-detail-shell">
    <a class="back-link" href="/smart-meetings"><span aria-hidden="true">→</span> بازگشت به جلسه‌های من</a>
    <?php if (!empty($flash)): ?><div class="auth-alert auth-alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div><?php endif; ?>
    <div class="meeting-detail-heading"><div><span class="meeting-status-pill">برنامه‌ریزی‌شده</span><span class="meeting-detail-type"><?= e($meeting['type_label']) ?></span><h1><?= e($meeting['title']) ?></h1><p><time datetime="<?= e($meeting['starts_at_iso']) ?>" data-jalali-datetime><?= e($meeting['starts_at_local']) ?></time> <span>·</span> ساعت تهران <span>·</span> <?= (int) $meeting['duration_minutes'] ?> دقیقه</p></div><a class="button button-outline" href="/smart-meetings">جلسات من</a></div>
    <?php if ($meeting['purpose'] !== ''): ?><section class="meeting-detail-purpose"><span class="workspace-overline">هدف مورد انتظار</span><p><?= nl2br(e($meeting['purpose'])) ?></p></section><?php endif; ?>
    <section class="meeting-agenda-card"><div class="meeting-agenda-heading"><div><span class="section-kicker"><span>آماده‌سازی جلسه</span><span class="kicker-line"></span></span><h2>دستور جلسهٔ پیشنهادی</h2></div><span class="workspace-readonly-badge">قابل ویرایش در گام بعد</span></div><p class="meeting-agenda-intro">این چارچوب بر اساس نوع و مدت جلسه آماده شده است؛ پیش از دعوت می‌توانید آن را با هدف خود هماهنگ کنید.</p><ol class="meeting-agenda-list"><?php foreach ($meeting['agenda'] as $index => $item): ?><li><span class="agenda-index"><?= sprintf('%02d', $index + 1) ?></span><b><?= e($item['title']) ?></b><span class="agenda-duration"><?= (int) $item['duration_minutes'] ?> دقیقه</span></li><?php endforeach; ?></ol></section>
    <aside class="meeting-provider-note"><span aria-hidden="true">i</span><div><b>این برنامه هنوز به تماس تصویری متصل نیست</b><p>جلسه و دستور جلسه ذخیره شده‌اند. ورود به تماس و دعوت شرکت‌کنندگان پس از تأیید دسترسی فنی ارائه‌دهندهٔ ویدئو به این صفحه اضافه می‌شود.</p></div></aside>
  </section>
</main>
