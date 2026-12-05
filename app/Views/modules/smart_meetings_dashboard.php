<?php
if (!defined('APP_ENTRY')) { http_response_code(404); exit; }
$statusLabels = array('planned' => 'برنامه‌ریزی‌شده', 'live' => 'در حال برگزاری', 'completed' => 'پایان‌یافته', 'cancelled' => 'لغوشده');
?>
<main id="main" class="meetings-dashboard-page">
  <section class="container meetings-dashboard-shell">
    <div class="meetings-dashboard-heading"><div><span class="section-kicker"><span>فضای جلسه‌یار</span><span class="kicker-line"></span></span><h1>جلسات من</h1><p>جلسه‌ها را اینجا ببینید؛ برای هر جلسه، جزئیات، دستور جلسه و دعوت مهمان در دسترس است.</p></div><a class="button button-primary" href="/smart-meetings/create">ساخت جلسه <span aria-hidden="true">＋</span></a></div>
    <div class="meetings-dashboard-tabs"><span class="is-active">همهٔ جلسه‌ها</span><a href="/products/smart-meetings?view=info">آشنایی با جلسه‌یار</a></div>
    <?php if (!empty($openActions)): ?><section class="meeting-open-actions"><div class="meeting-agenda-heading"><div><span class="section-kicker"><span>پیگیری کارها</span><span class="kicker-line"></span></span><h2>اقدام‌های باز</h2></div></div><div class="meeting-open-action-grid"><?php foreach ($openActions as $action): ?><a class="meeting-open-action" href="/smart-meetings/meeting?id=<?= (int) $action['meeting_id'] ?>"><b><?= e($action['title']) ?></b><span><?= e($action['meeting_title']) ?></span><small>مسئول: <?= e($action['owner_name']) ?></small></a><?php endforeach; ?></div></section><?php endif; ?>
    <?php if (empty($meetings)): ?>
      <section class="meetings-empty-card"><div class="meetings-empty-mark" aria-hidden="true">✳</div><span class="workspace-overline">اولین گام</span><h2>هنوز جلسه‌ای برنامه‌ریزی نشده</h2><p>با انتخاب نوع جلسه و نوشتن هدف، یک برنامهٔ پیشنهادی برای شروع آماده کنید.</p><a class="button button-primary" href="/smart-meetings/create">برنامه‌ریزی اولین جلسه <span aria-hidden="true">←</span></a></section>
    <?php else: ?>
      <div class="meetings-list">
        <?php foreach ($meetings as $meeting): ?>
          <a class="meeting-list-card" href="/smart-meetings/meeting?id=<?= (int) $meeting['id'] ?>" aria-label="جزئیات، دستور جلسه و پیوند دعوت: <?= e($meeting['title']) ?>">
            <span class="meeting-list-icon" aria-hidden="true">◷</span>
            <span class="meeting-list-main"><b><?= e($meeting['title']) ?></b><small><?= e($meeting['type_label']) ?> <i>·</i> <?= (int) $meeting['duration_minutes'] ?> دقیقه</small></span>
            <time class="meeting-list-date" datetime="<?= e($meeting['starts_at_iso']) ?>" data-jalali-datetime><?= e($meeting['starts_at_local']) ?><small>ساعت تهران</small></time>
            <span class="meeting-status-pill meeting-status-<?= e($meeting['status']) ?>"><?= e(isset($statusLabels[$meeting['status']]) ? $statusLabels[$meeting['status']] : 'جلسه') ?></span>
            <span class="meeting-list-arrow" aria-hidden="true">←</span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</main>
