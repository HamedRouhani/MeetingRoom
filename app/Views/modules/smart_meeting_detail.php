<?php
if (!defined('APP_ENTRY')) { http_response_code(404); exit; }
$statusLabels = array('planned' => 'برنامه‌ریزی‌شده', 'live' => 'در حال برگزاری', 'completed' => 'پایان‌یافته', 'cancelled' => 'لغوشده');
$isEditable = isset($meeting['status']) && $meeting['status'] === 'planned';
?>
<main id="main" class="meeting-detail-page">
  <section class="container meeting-detail-shell">
    <a class="back-link" href="/smart-meetings"><span aria-hidden="true">→</span> بازگشت به جلسه‌های من</a>
    <?php if (!empty($flash)): ?><div class="auth-alert auth-alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div><?php endif; ?>
    <div class="meeting-detail-heading">
      <div>
        <span class="meeting-status-pill meeting-status-<?= e($meeting['status']) ?>"><?= e(isset($statusLabels[$meeting['status']]) ? $statusLabels[$meeting['status']] : 'جلسه') ?></span>
        <span class="meeting-detail-type"><?= e($meeting['type_label']) ?></span>
        <h1><?= e($meeting['title']) ?></h1>
        <p><time datetime="<?= e($meeting['starts_at_iso']) ?>" data-jalali-datetime><?= e($meeting['starts_at_local']) ?></time> <span>·</span> ساعت تهران <span>·</span> <?= (int) $meeting['duration_minutes'] ?> دقیقه</p>
      </div>
      <?php if ($isEditable): ?>
        <form method="post" action="/smart-meetings/cancel" data-confirm-cancel>
          <?php csrf_field(); ?><input type="hidden" name="meeting_id" value="<?= (int) $meeting['id'] ?>">
          <button class="button button-outline meeting-cancel-button" type="submit">لغو جلسه</button>
        </form>
      <?php endif; ?>
    </div>
    <?php if ($meeting['purpose'] !== ''): ?><section class="meeting-detail-purpose"><span class="workspace-overline">هدف مورد انتظار</span><p><?= nl2br(e($meeting['purpose'])) ?></p></section><?php endif; ?>
    <?php if ($isEditable): ?>
      <section class="meeting-invite-card meeting-invite-card-primary">
        <div class="meeting-invite-copy"><span class="section-kicker"><span>قدم بعدی</span><span class="kicker-line"></span></span><h2>دعوت از همراهان</h2><p>پیوند دعوت برای این جلسه آماده می‌شود. آن را کپی کنید و برای شرکت‌کنندگان بفرستید؛ مهمان فقط نام نمایشی و تأیید اطلاعیه را وارد می‌کند.</p></div>
        <?php if (!empty($inviteUrl)): ?><div class="meeting-invite-link-row"><input type="url" readonly dir="ltr" value="<?= e($inviteUrl) ?>" data-copy-source aria-label="پیوند دعوت جلسه"><button class="button button-primary" type="button" data-copy-link>کپی پیوند</button></div><?php endif; ?>
        <?php if (!empty($canIssueInvite)): ?><form method="post" action="/smart-meetings/invite/create" class="meeting-invite-create-form"><?php csrf_field(); ?><input type="hidden" name="meeting_id" value="<?= (int) $meeting['id'] ?>"><button class="button button-outline" type="submit"><?= !empty($inviteUrl) ? 'ساخت پیوند تازه و باطل‌کردن قبلی' : 'ساخت پیوند دعوت' ?></button></form><?php elseif (empty($inviteUrl)): ?><p class="meeting-invite-expired-note">زمان این جلسه گذشته است. برای دعوت، جلسه‌ای با زمان آینده بسازید.</p><?php endif; ?>
      </section>
    <?php endif; ?>
    <section class="meeting-agenda-card">
      <div class="meeting-agenda-heading">
        <div><span class="section-kicker"><span>آماده‌سازی جلسه</span><span class="kicker-line"></span></span><h2>دستور جلسهٔ پیشنهادی</h2></div>
        <?php if ($isEditable): ?><span class="workspace-readonly-badge">قابل ویرایش</span><?php endif; ?>
      </div>
      <p class="meeting-agenda-intro">زمان بخش‌ها را تنظیم کنید و عنوان‌ها را با هدف جلسه هماهنگ کنید. جمع زمان‌ها باید <?= (int) $meeting['duration_minutes'] ?> دقیقه باشد.</p>
      <?php if ($isEditable): ?>
        <form method="post" action="/smart-meetings/agenda" class="meeting-agenda-editor" data-agenda-editor data-total-minutes="<?= (int) $meeting['duration_minutes'] ?>">
          <?php csrf_field(); ?><input type="hidden" name="meeting_id" value="<?= (int) $meeting['id'] ?>">
          <div class="meeting-agenda-edit-list" data-agenda-rows>
            <?php foreach ($meeting['agenda'] as $index => $item): ?>
              <div class="agenda-edit-row" data-agenda-row>
                <span class="agenda-index" data-agenda-index><?= e(persian_digits($index + 1)) ?></span>
                <label><span>عنوان بخش</span><input type="text" name="agenda_title[]" maxlength="160" value="<?= e($item['title']) ?>" required></label>
                <label class="agenda-edit-minutes"><span>مدت</span><span class="agenda-minute-input"><input type="number" name="agenda_minutes[]" min="1" max="120" value="<?= (int) $item['duration_minutes'] ?>" required><small>دقیقه</small></span></label>
                <button class="agenda-remove-button" type="button" data-agenda-remove aria-label="حذف بخش <?= e(persian_digits($index + 1)) ?>">×</button>
              </div>
            <?php endforeach; ?>
          </div>
          <template data-agenda-template>
            <div class="agenda-edit-row" data-agenda-row>
              <span class="agenda-index" data-agenda-index></span>
              <label><span>عنوان بخش</span><input type="text" name="agenda_title[]" maxlength="160" required></label>
              <label class="agenda-edit-minutes"><span>مدت</span><span class="agenda-minute-input"><input type="number" name="agenda_minutes[]" min="1" max="120" value="5" required><small>دقیقه</small></span></label>
              <button class="agenda-remove-button" type="button" data-agenda-remove aria-label="حذف این بخش">×</button>
            </div>
          </template>
          <div class="agenda-editor-footer">
            <button class="agenda-add-button" type="button" data-agenda-add><span aria-hidden="true">＋</span> افزودن بخش</button>
            <span class="agenda-total-indicator" data-agenda-total role="status" aria-live="polite"></span>
            <button class="button button-primary" type="submit">ذخیرهٔ دستور جلسه <span aria-hidden="true">←</span></button>
          </div>
        </form>
      <?php else: ?>
        <ol class="meeting-agenda-list"><?php foreach ($meeting['agenda'] as $index => $item): ?><li><span class="agenda-index"><?= e(persian_digits($index + 1)) ?></span><b><?= e($item['title']) ?></b><span class="agenda-duration"><?= (int) $item['duration_minutes'] ?> دقیقه</span></li><?php endforeach; ?></ol>
      <?php endif; ?>
    </section>
    <?php if (!empty($meeting['guests'])): ?><section class="meeting-invite-card meeting-guest-roster"><div class="meeting-invite-copy"><span class="section-kicker"><span>حاضران آماده‌شده</span><span class="kicker-line"></span></span><h2>ثبت‌نام مهمانان</h2></div><ul><?php foreach ($meeting['guests'] as $guestItem): ?><li><span><?= e($guestItem['display_name']) ?></span><time><?= e((new DateTimeImmutable($guestItem['created_at'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Asia/Tehran'))->format('Y-m-d H:i')) ?></time></li><?php endforeach; ?></ul></section><?php endif; ?>
    <aside class="meeting-provider-note"><span aria-hidden="true">i</span><div><b>ورود مهمان آماده است؛ اتاق تصویری در انتظار اتصال ارائه‌دهنده</b><p>پیوند مهمان نام نمایشی و تأیید اطلاعیه را ثبت می‌کند. برای شروع تماس زنده هنوز دسترسی API و تنظیمات ارائه‌دهندهٔ ویدئو لازم است.</p></div></aside>
  </section>
</main>
