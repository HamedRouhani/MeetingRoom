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
    <section class="meeting-provider-card">
      <div class="meeting-provider-card-heading"><span class="meeting-provider-icon" aria-hidden="true">G</span><div><span class="section-kicker"><span>تماس تصویری</span><span class="kicker-line"></span></span><h2>اتاق جلسه در Google Meet</h2><p>اتاق از داخل جلسه‌یار ساخته می‌شود؛ لینک برای میزبان و مهمانان ثبت‌نام‌شده در دسترس قرار می‌گیرد.</p></div></div>
      <?php if (!empty($meeting['google_meet_url'])): ?>
        <div class="meeting-provider-actions"><a class="button button-primary" href="<?= e($meeting['google_meet_url']) ?>" target="_blank" rel="noopener noreferrer">ورود میزبان به تماس <span aria-hidden="true">↗</span></a><button class="button button-outline" type="button" data-copy-link data-copy-value="<?= e($meeting['google_meet_url']) ?>">کپی لینک Meet</button></div>
        <?php if ($isEditable && empty($meeting['google_connection'])): ?><a class="meeting-google-connect-future" href="/smart-meetings/google/connect?meeting_id=<?= (int) $meeting['id'] ?>">اتصال Google برای ساخت اتاق جلسه‌های بعدی</a><?php endif; ?>
        <?php if ($isEditable && !empty($meeting['google_connection'])): ?><div class="meeting-google-connected"><span aria-hidden="true">✓</span><span>Google متصل: <?= e($meeting['google_connection']['google_email']) ?></span><a href="/smart-meetings/google/connect?meeting_id=<?= (int) $meeting['id'] ?>">اتصال دوباره</a><form method="post" action="/smart-meetings/google/disconnect" data-confirm-google-disconnect><?php csrf_field(); ?><input type="hidden" name="meeting_id" value="<?= (int) $meeting['id'] ?>"><button type="submit">لغو اتصال</button></form></div><?php endif; ?>
      <?php elseif ($isEditable && !empty($meeting['google_connection'])): ?>
        <div class="meeting-google-connected"><span aria-hidden="true">✓</span><span>Google متصل: <?= e($meeting['google_connection']['google_email']) ?></span><a href="/smart-meetings/google/connect?meeting_id=<?= (int) $meeting['id'] ?>">اتصال دوباره</a><form method="post" action="/smart-meetings/google/disconnect" data-confirm-google-disconnect><?php csrf_field(); ?><input type="hidden" name="meeting_id" value="<?= (int) $meeting['id'] ?>"><button type="submit">لغو اتصال</button></form></div>
        <form method="post" action="/smart-meetings/meet/create" class="meeting-create-room-form"><?php csrf_field(); ?><input type="hidden" name="meeting_id" value="<?= (int) $meeting['id'] ?>"><button class="button button-primary" type="submit">ساخت اتاق و لینک جلسه <span aria-hidden="true">＋</span></button></form>
      <?php elseif ($isEditable): ?>
        <a class="button button-primary" href="/smart-meetings/google/connect?meeting_id=<?= (int) $meeting['id'] ?>">اتصال Google و ساخت اتاق <span aria-hidden="true">↗</span></a>
      <?php else: ?>
        <p class="meeting-provider-disclaimer">برای این جلسه هنوز اتاق Google Meet ساخته نشده است.</p>
      <?php endif; ?>
      <?php if ($isEditable): ?><details class="meeting-manual-link"><summary>ثبت دستی لینک جایگزین</summary><form method="post" action="/smart-meetings/meet-link" class="meeting-link-form"><?php csrf_field(); ?><input type="hidden" name="meeting_id" value="<?= (int) $meeting['id'] ?>"><label for="google-meet-url">پیوند Google Meet</label><div class="meeting-invite-link-row"><input id="google-meet-url" type="url" name="google_meet_url" maxlength="512" placeholder="https://meet.google.com/abc-defg-hij" dir="ltr"><button class="button button-outline" type="submit">ذخیرهٔ لینک دستی</button></div></form></details><?php endif; ?>
      <p class="meeting-provider-disclaimer">تماس در Google Meet برگزار می‌شود. جلسه‌یار فقط اتاق را می‌سازد و لینک را مدیریت می‌کند؛ ضبط یا رونویسی تماس در این مرحله فعال نیست.</p>
    </section>
    <section class="meeting-outcome-card">
      <div class="meeting-agenda-heading"><div><span class="section-kicker"><span>از گفت‌وگو تا اقدام</span><span class="kicker-line"></span></span><h2>جمع‌بندی و پیگیری</h2></div><span class="workspace-readonly-badge">خصوصی برای میزبان</span></div>
      <?php $outcome = isset($meeting['outcome']) && is_array($meeting['outcome']) ? $meeting['outcome'] : array('summary' => '', 'decisions' => array(), 'actions' => array()); ?>
      <?php if (!empty($outcome['summary'])): ?><div class="meeting-outcome-summary"><b>جمع‌بندی</b><p><?= nl2br(e($outcome['summary'])) ?></p></div><?php endif; ?>
      <?php if (!empty($outcome['decisions'])): ?><div class="meeting-outcome-list"><h3>تصمیم‌ها</h3><ol><?php foreach ($outcome['decisions'] as $decision): ?><li><?= e($decision['decision']) ?></li><?php endforeach; ?></ol></div><?php endif; ?>
      <?php if (!empty($outcome['actions'])): ?><div class="meeting-outcome-list"><h3>اقدام‌ها</h3><ul class="meeting-action-list"><?php foreach ($outcome['actions'] as $action): ?><li><div><b><?= e($action['title']) ?></b><small>مسئول: <?= e($action['owner_name']) ?> · <?= $action['status'] === 'done' ? 'انجام‌شده' : 'باز' ?></small></div><form method="post" action="/smart-meetings/action/status"><?php csrf_field(); ?><input type="hidden" name="meeting_id" value="<?= (int) $meeting['id'] ?>"><input type="hidden" name="action_id" value="<?= (int) $action['id'] ?>"><input type="hidden" name="status" value="<?= $action['status'] === 'done' ? 'open' : 'done' ?>"><button class="button button-outline" type="submit"><?= $action['status'] === 'done' ? 'بازگشایی' : 'ثبت انجام' ?></button></form></li><?php endforeach; ?></ul></div><?php endif; ?>
      <form method="post" action="/smart-meetings/outcome" class="meeting-outcome-form">
        <?php csrf_field(); ?><input type="hidden" name="meeting_id" value="<?= (int) $meeting['id'] ?>">
        <label>جمع‌بندی جلسه<textarea name="summary" maxlength="5000" rows="4" placeholder="نکته‌های اصلی جلسه و نتیجهٔ نهایی را بنویسید."><?= e($outcome['summary']) ?></textarea></label>
        <div class="meeting-repeatable" data-repeatable-list><div class="meeting-repeatable-heading"><b>تصمیم‌ها</b><button type="button" class="button button-outline" data-row-add>افزودن تصمیم</button></div><div data-repeatable-rows><?php if (!empty($outcome['decisions'])): foreach ($outcome['decisions'] as $decision): ?><div class="meeting-repeatable-row" data-repeatable-row><input type="text" name="decision[]" maxlength="500" value="<?= e($decision['decision']) ?>" placeholder="تصمیم ثبت‌شده"><button type="button" data-row-remove aria-label="حذف تصمیم">×</button></div><?php endforeach; else: ?><div class="meeting-repeatable-row" data-repeatable-row><input type="text" name="decision[]" maxlength="500" placeholder="تصمیم ثبت‌شده"><button type="button" data-row-remove aria-label="حذف تصمیم">×</button></div><?php endif; ?></div><template data-repeatable-template><div class="meeting-repeatable-row" data-repeatable-row><input type="text" name="decision[]" maxlength="500" placeholder="تصمیم ثبت‌شده"><button type="button" data-row-remove aria-label="حذف تصمیم">×</button></div></template></div>
        <div class="meeting-repeatable" data-repeatable-list><div class="meeting-repeatable-heading"><b>اقدام‌ها و مسئول‌ها</b><button type="button" class="button button-outline" data-row-add>افزودن اقدام</button></div><div data-repeatable-rows><?php if (!empty($outcome['actions'])): foreach ($outcome['actions'] as $action): ?><div class="meeting-repeatable-row meeting-action-fields" data-repeatable-row><input type="text" name="action_title[]" maxlength="255" value="<?= e($action['title']) ?>" placeholder="عنوان اقدام"><input type="text" name="action_owner[]" maxlength="80" value="<?= e($action['owner_name']) ?>" placeholder="نام مسئول"><button type="button" data-row-remove aria-label="حذف اقدام">×</button></div><?php endforeach; else: ?><div class="meeting-repeatable-row meeting-action-fields" data-repeatable-row><input type="text" name="action_title[]" maxlength="255" placeholder="عنوان اقدام"><input type="text" name="action_owner[]" maxlength="80" placeholder="نام مسئول"><button type="button" data-row-remove aria-label="حذف اقدام">×</button></div><?php endif; ?></div><template data-repeatable-template><div class="meeting-repeatable-row meeting-action-fields" data-repeatable-row><input type="text" name="action_title[]" maxlength="255" placeholder="عنوان اقدام"><input type="text" name="action_owner[]" maxlength="80" placeholder="نام مسئول"><button type="button" data-row-remove aria-label="حذف اقدام">×</button></div></template></div>
        <button class="button button-primary" type="submit">ذخیرهٔ خروجی جلسه</button>
      </form>
    </section>
    <?php if (!empty($meeting['guests'])): ?><section class="meeting-invite-card meeting-guest-roster"><div class="meeting-invite-copy"><span class="section-kicker"><span>حاضران آماده‌شده</span><span class="kicker-line"></span></span><h2>ثبت‌نام مهمانان</h2></div><ul><?php foreach ($meeting['guests'] as $guestItem): ?><li><span><?= e($guestItem['display_name']) ?></span><time><?= e((new DateTimeImmutable($guestItem['created_at'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Asia/Tehran'))->format('Y-m-d H:i')) ?></time></li><?php endforeach; ?></ul></section><?php endif; ?>
    <aside class="meeting-provider-note"><span aria-hidden="true">i</span><div><b>دسترسی و حریم خصوصی</b><p>لینک تماس فقط به میزبان این صفحه و مهمانی که ثبت ورود کرده باشد نمایش داده می‌شود. جلسه خارج از سایت برگزار می‌شود و محتوای تماس در این نسخه ذخیره یا پردازش نمی‌شود.</p></div></aside>
  </section>
</main>
