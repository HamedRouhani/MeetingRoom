<?php
if (!defined('APP_ENTRY')) { http_response_code(404); exit; }
$statusLabels = array('planned' => 'برنامه‌ریزی‌شده', 'live' => 'در حال برگزاری', 'completed' => 'پایان‌یافته', 'cancelled' => 'لغوشده');
$isEditable = isset($meeting['status']) && $meeting['status'] === 'planned';
$outcome = isset($meeting['outcome']) && is_array($meeting['outcome']) ? $meeting['outcome'] : array('summary' => '', 'decisions' => array(), 'actions' => array());
$stepDone = array(
    !empty($inviteUrl),
    !empty($meeting['agenda']),
    !empty($meeting['google_meet_url']),
    !empty($meeting['guests']),
    !empty($outcome['summary']) || !empty($outcome['decisions']) || !empty($outcome['actions'])
);
$initialStep = 0;
foreach ($stepDone as $stepIndex => $done) {
    if (!$done) { $initialStep = $stepIndex; break; }
    $initialStep = min($stepIndex + 1, 4);
}
$workflowSteps = array('دعوت از همراهان', 'دستور جلسه', 'اتاق Google Meet', 'ثبت‌نام مهمانان', 'جمع‌بندی و پیگیری');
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
      <div class="meeting-detail-actions">
        <?php if ($isEditable): ?>
          <form method="post" action="/smart-meetings/cancel" data-confirm-cancel>
            <?php csrf_field(); ?><input type="hidden" name="meeting_id" value="<?= (int) $meeting['id'] ?>">
            <button class="button button-outline meeting-cancel-button" type="submit">لغو جلسه</button>
          </form>
        <?php endif; ?>
        <?php if ($meeting['status'] !== 'live'): ?>
          <form method="post" action="/smart-meetings/delete" data-confirm-delete>
            <?php csrf_field(); ?><input type="hidden" name="meeting_id" value="<?= (int) $meeting['id'] ?>">
            <button class="button button-delete-outline" type="submit">حذف جلسه</button>
          </form>
        <?php else: ?>
          <span class="meeting-delete-unavailable">تا پایان جلسه امکان حذف نیست</span>
        <?php endif; ?>
      </div>
    </div>
    <?php if ($meeting['purpose'] !== ''): ?><section class="meeting-detail-purpose"><span class="workspace-overline">هدف مورد انتظار</span><p><?= nl2br(e($meeting['purpose'])) ?></p></section><?php endif; ?>

    <section class="meeting-yar-value" aria-labelledby="meeting-yar-value-title">
      <div class="meeting-yar-value-mark" aria-hidden="true">✳</div>
      <div>
        <span class="section-kicker"><span>ارزش جلسه‌یار</span><span class="kicker-line"></span></span>
        <h2 id="meeting-yar-value-title">Google Meet تماس را برگزار می‌کند؛ جلسه‌یار کمک می‌کند جلسه نتیجه داشته باشد.</h2>
        <div class="meeting-yar-value-points">
          <span><b>پیش از جلسه</b> هدف و دستور زمان‌بندی‌شده</span>
          <span><b>برای حضور</b> دعوت و آمادگی مهمانان</span>
          <span><b>پس از جلسه</b> تصمیم، مسئول و اقدام‌های باز</span>
        </div>
        <p>تماس تصویری در Google Meet انجام می‌شود. جلسه‌یار برنامه‌ریزی و پیگیری را یک‌جا نگه می‌دارد؛ ضبط، رونویسی و تحلیل خودکار محتوای تماس در این نسخه فعال نیست.</p>
      </div>
    </section>

    <section class="meeting-workflow" data-meeting-workflow data-meeting-id="<?= (int) $meeting['id'] ?>" data-initial-step="<?= (int) $initialStep ?>">
      <div class="meeting-workflow-heading">
        <div><span class="section-kicker"><span>مسیر آماده‌سازی</span><span class="kicker-line"></span></span><h2>جلسه را گام‌به‌گام پیش ببرید</h2></div>
        <span class="meeting-workflow-progress-label" data-workflow-progress-label>گام <?= e(persian_digits($initialStep + 1)) ?> از <?= e(persian_digits(count($workflowSteps))) ?></span>
      </div>
      <div class="meeting-workflow-progress" aria-hidden="true"><span data-workflow-progress></span></div>
      <nav class="meeting-stepper" aria-label="گام‌های جلسه">
        <?php foreach ($workflowSteps as $stepIndex => $stepTitle): ?>
          <button type="button" class="meeting-stepper-item" data-workflow-step="<?= (int) $stepIndex ?>" aria-current="<?= $stepIndex === $initialStep ? 'step' : 'false' ?>">
            <span class="meeting-stepper-number"><?= e(persian_digits($stepIndex + 1)) ?></span>
            <span class="meeting-stepper-copy"><b><?= e($stepTitle) ?></b><small data-workflow-step-status><?= $stepDone[$stepIndex] ? 'آماده' : 'در انتظار' ?></small></span>
          </button>
        <?php endforeach; ?>
      </nav>
      <p class="meeting-workflow-hint">هر زمان خواستید می‌توانید گام‌ها را از همین نوار عوض کنید. وضعیت انجام‌شده‌ها در همین صفحه مشخص است.</p>

      <div class="meeting-workflow-panels">
        <section class="meeting-workflow-panel" data-workflow-panel="0" aria-labelledby="meeting-step-invite">
          <div class="meeting-workflow-panel-heading">
            <span class="meeting-step-large-number">۰۱</span>
            <div><span class="section-kicker"><span>پیش از جلسه</span><span class="kicker-line"></span></span><h2 id="meeting-step-invite">دعوت از همراهان</h2><p>یک پیوند بسازید و خودتان برای شرکت‌کنندگان بفرستید. مهمان برای اعلام حضور فقط نام نمایشی وارد می‌کند و حساب کاربری نمی‌سازد.</p></div>
          </div>
          <?php if (!empty($inviteUrl)): ?>
            <div class="meeting-invite-link-row"><input type="url" readonly dir="ltr" value="<?= e($inviteUrl) ?>" data-copy-source aria-label="پیوند دعوت جلسه"><button class="button button-primary" type="button" data-copy-link>کپی پیوند دعوت</button></div>
          <?php elseif (!empty($canIssueInvite)): ?>
            <div class="meeting-step-action">
              <div><b>پیوند دعوت هنوز ساخته نشده</b><span>با ساخت پیوند، مهمانان می‌توانند نامشان را ثبت کنند و وضعیت آمادگی‌شان را ببینید.</span></div>
              <form method="post" action="/smart-meetings/invite/create" class="meeting-invite-create-form"><?php csrf_field(); ?><input type="hidden" name="meeting_id" value="<?= (int) $meeting['id'] ?>"><button class="button button-primary" type="submit">ساخت پیوند دعوت</button></form>
            </div>
          <?php else: ?>
            <p class="meeting-invite-expired-note">زمان این جلسه گذشته است. برای دعوت، جلسه‌ای با زمان آینده بسازید.</p>
          <?php endif; ?>
          <?php if (!empty($inviteUrl) && !empty($canIssueInvite)): ?><details class="meeting-regenerate-invite"><summary>ساخت پیوند تازه</summary><p>پیوند قبلی باطل می‌شود و مهمانان باید از پیوند جدید استفاده کنند.</p><form method="post" action="/smart-meetings/invite/create"><?php csrf_field(); ?><input type="hidden" name="meeting_id" value="<?= (int) $meeting['id'] ?>"><button class="button button-outline" type="submit">ساخت پیوند تازه و باطل‌کردن قبلی</button></form></details><?php endif; ?>
          <div class="meeting-workflow-nav"><span></span><button class="button button-primary" type="button" data-workflow-next>ادامه به دستور جلسه <span aria-hidden="true">←</span></button></div>
        </section>

        <section class="meeting-workflow-panel" data-workflow-panel="1" aria-labelledby="meeting-step-agenda">
          <div class="meeting-workflow-panel-heading">
            <span class="meeting-step-large-number">۰۲</span>
            <div><span class="section-kicker"><span>آماده‌سازی هدفمند</span><span class="kicker-line"></span></span><h2 id="meeting-step-agenda">دستور جلسهٔ پیشنهادی</h2><p>برای جلسه زمان‌بندی مشخص کنید تا گفت‌وگو روی هدف بماند. پیشنهاد اولیه براساس نوع و مدت جلسه ساخته شده و قابل ویرایش است.</p></div>
          </div>
          <p class="meeting-agenda-intro">مجموع زمان بخش‌ها باید <?= (int) $meeting['duration_minutes'] ?> دقیقه باشد.</p>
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
              <template data-agenda-template><div class="agenda-edit-row" data-agenda-row><span class="agenda-index" data-agenda-index></span><label><span>عنوان بخش</span><input type="text" name="agenda_title[]" maxlength="160" required></label><label class="agenda-edit-minutes"><span>مدت</span><span class="agenda-minute-input"><input type="number" name="agenda_minutes[]" min="1" max="120" value="5" required><small>دقیقه</small></span></label><button class="agenda-remove-button" type="button" data-agenda-remove aria-label="حذف این بخش">×</button></div></template>
              <div class="agenda-editor-footer">
                <button class="agenda-add-button" type="button" data-agenda-add><span aria-hidden="true">＋</span> افزودن بخش</button>
                <span class="agenda-total-indicator" data-agenda-total role="status" aria-live="polite"></span>
                <button class="button button-outline" type="submit">ذخیرهٔ دستور جلسه</button>
              </div>
            </form>
          <?php else: ?>
            <ol class="meeting-agenda-list"><?php foreach ($meeting['agenda'] as $index => $item): ?><li><span class="agenda-index"><?= e(persian_digits($index + 1)) ?></span><b><?= e($item['title']) ?></b><span class="agenda-duration"><?= (int) $item['duration_minutes'] ?> دقیقه</span></li><?php endforeach; ?></ol>
          <?php endif; ?>
          <div class="meeting-workflow-nav"><button class="button button-outline" type="button" data-workflow-prev>بازگشت</button><button class="button button-primary" type="button" data-workflow-next>ادامه به اتاق جلسه <span aria-hidden="true">←</span></button></div>
        </section>

        <section class="meeting-workflow-panel" data-workflow-panel="2" aria-labelledby="meeting-step-room">
          <div class="meeting-workflow-panel-heading">
            <span class="meeting-step-large-number">۰۳</span>
            <div><span class="section-kicker"><span>تماس تصویری</span><span class="kicker-line"></span></span><h2 id="meeting-step-room">اتاق جلسه در Google Meet</h2><p>اتاق را از اینجا بسازید؛ پیوند برای میزبان و مهمانان ثبت‌نام‌شده در همین جلسه مدیریت می‌شود.</p></div>
          </div>
          <?php if (!empty($meeting['google_meet_url'])): ?>
            <div class="meeting-provider-actions"><a class="button button-primary" href="<?= e($meeting['google_meet_url']) ?>" target="_blank" rel="noopener noreferrer">ورود میزبان به تماس <span aria-hidden="true">↗</span></a><button class="button button-outline" type="button" data-copy-link data-copy-value="<?= e($meeting['google_meet_url']) ?>">کپی لینک Meet</button></div>
            <?php if ($meeting['status'] === 'planned'): ?><form method="post" action="/smart-meetings/start" class="meeting-lifecycle-form"><?php csrf_field(); ?><input type="hidden" name="meeting_id" value="<?= (int) $meeting['id'] ?>"><button class="button button-outline" type="submit">ثبت شروع جلسه</button><small>پس از ورود به تماس، شروع جلسه را ثبت کنید.</small></form><?php elseif ($meeting['status'] === 'live'): ?><form method="post" action="/smart-meetings/complete" class="meeting-lifecycle-form" data-confirm-meeting-end><?php csrf_field(); ?><input type="hidden" name="meeting_id" value="<?= (int) $meeting['id'] ?>"><button class="button button-outline" type="submit">ثبت پایان جلسه</button><small>با ثبت پایان، ثبت‌نام مهمان جدید متوقف می‌شود.</small></form><?php endif; ?>
            <?php if ($isEditable && !empty($meeting['google_connection'])): ?><div class="meeting-google-connected"><span aria-hidden="true">✓</span><span>حساب متصل: <?= e($meeting['google_connection']['google_email']) ?></span><a href="/smart-meetings/google/connect?meeting_id=<?= (int) $meeting['id'] ?>">اتصال دوباره</a><form method="post" action="/smart-meetings/google/disconnect" data-confirm-google-disconnect><?php csrf_field(); ?><input type="hidden" name="meeting_id" value="<?= (int) $meeting['id'] ?>"><button type="submit">لغو اتصال</button></form></div><?php endif; ?>
          <?php elseif ($isEditable && !empty($meeting['google_connection'])): ?>
            <div class="meeting-google-connected"><span aria-hidden="true">✓</span><span>حساب متصل: <?= e($meeting['google_connection']['google_email']) ?></span><a href="/smart-meetings/google/connect?meeting_id=<?= (int) $meeting['id'] ?>">اتصال دوباره</a><form method="post" action="/smart-meetings/google/disconnect" data-confirm-google-disconnect><?php csrf_field(); ?><input type="hidden" name="meeting_id" value="<?= (int) $meeting['id'] ?>"><button type="submit">لغو اتصال</button></form></div>
            <form method="post" action="/smart-meetings/meet/create" class="meeting-create-room-form"><?php csrf_field(); ?><input type="hidden" name="meeting_id" value="<?= (int) $meeting['id'] ?>"><button class="button button-primary" type="submit">ساخت اتاق و لینک جلسه <span aria-hidden="true">＋</span></button></form>
          <?php elseif ($isEditable): ?>
            <a class="button button-primary" href="/smart-meetings/google/connect?meeting_id=<?= (int) $meeting['id'] ?>">اتصال Google و ساخت اتاق <span aria-hidden="true">↗</span></a>
          <?php else: ?>
            <p class="meeting-provider-disclaimer">برای این جلسه هنوز اتاق Google Meet ساخته نشده است.</p>
          <?php endif; ?>
          <?php if ($isEditable): ?><details class="meeting-manual-link"><summary>ثبت دستی لینک جایگزین</summary><form method="post" action="/smart-meetings/meet-link" class="meeting-link-form"><?php csrf_field(); ?><input type="hidden" name="meeting_id" value="<?= (int) $meeting['id'] ?>"><label for="google-meet-url">پیوند Google Meet</label><div class="meeting-invite-link-row"><input id="google-meet-url" type="url" name="google_meet_url" maxlength="512" placeholder="https://meet.google.com/abc-defg-hij" dir="ltr"><button class="button button-outline" type="submit">ذخیرهٔ لینک</button></div></form></details><?php endif; ?>
          <p class="meeting-provider-disclaimer">تماس در Google Meet برگزار می‌شود؛ جلسه‌یار برنامه‌ریزی، دعوت، وضعیت برگزاری و پیگیری را مدیریت می‌کند. ضبط و رونویسی تماس در این نسخه فعال نیست.</p>
          <div class="meeting-workflow-nav"><button class="button button-outline" type="button" data-workflow-prev>بازگشت</button><button class="button button-primary" type="button" data-workflow-next>ادامه به ثبت‌نام مهمانان <span aria-hidden="true">←</span></button></div>
        </section>

        <section class="meeting-workflow-panel" data-workflow-panel="3" aria-labelledby="meeting-step-guests">
          <div class="meeting-workflow-panel-heading">
            <span class="meeting-step-large-number">۰۴</span>
            <div><span class="section-kicker"><span>آمادگی شرکت‌کنندگان</span><span class="kicker-line"></span></span><h2 id="meeting-step-guests">ثبت‌نام مهمانان</h2><p>مهمانان با پیوند دعوت، بدون ساخت حساب، نام نمایشی خود را ثبت می‌کنند. پس از ثبت‌نام، لینک Meet برایشان قابل دسترس است.</p></div>
          </div>
          <?php if (!empty($meeting['guests'])): ?>
            <div class="meeting-guest-roster-summary"><b><?= e(persian_digits(count($meeting['guests']))) ?> نفر ثبت‌نام کرده‌اند</b><span>فهرست فقط برای میزبان این جلسه نمایش داده می‌شود.</span></div>
            <ul class="meeting-guest-roster-list"><?php foreach ($meeting['guests'] as $guestItem): $guestDate = (new DateTimeImmutable($guestItem['created_at'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Asia/Tehran')); ?><li><span class="meeting-guest-avatar" aria-hidden="true">✓</span><b><?= e($guestItem['display_name']) ?></b><time datetime="<?= e($guestDate->format('Y-m-d\TH:i:sP')) ?>" data-jalali-datetime><?= e($guestDate->format('Y-m-d H:i')) ?></time></li><?php endforeach; ?></ul>
          <?php else: ?>
            <div class="meeting-empty-step"><span aria-hidden="true">◎</span><div><b>هنوز مهمانی ثبت‌نام نکرده است</b><p>پیوند گام اول را برای همراهانتان بفرستید؛ به‌محض ثبت‌نام، نامشان اینجا نمایش داده می‌شود.</p></div></div>
          <?php endif; ?>
          <?php if (!empty($inviteUrl)): ?><div class="meeting-invite-link-row"><input type="url" readonly dir="ltr" value="<?= e($inviteUrl) ?>" data-copy-source aria-label="پیوند دعوت جلسه"><button class="button button-outline" type="button" data-copy-link>کپی پیوند دعوت</button></div><?php endif; ?>
          <div class="meeting-workflow-nav"><button class="button button-outline" type="button" data-workflow-prev>بازگشت</button><button class="button button-primary" type="button" data-workflow-next>ادامه به جمع‌بندی <span aria-hidden="true">←</span></button></div>
        </section>

        <section class="meeting-workflow-panel" data-workflow-panel="4" aria-labelledby="meeting-step-outcome">
          <div class="meeting-workflow-panel-heading">
            <span class="meeting-step-large-number">۰۵</span>
            <div><span class="section-kicker"><span>از گفت‌وگو تا اقدام</span><span class="kicker-line"></span></span><h2 id="meeting-step-outcome">جمع‌بندی و پیگیری</h2><p>پس از تماس، نتیجه و تصمیم‌ها را نگه دارید و اقدام‌ها را به مسئول مشخص بسپارید. این خروجی را میزبان ثبت می‌کند.</p></div>
          </div>
          <span class="workspace-readonly-badge">خصوصی برای میزبان</span>
          <?php if (!empty($outcome['summary'])): ?><div class="meeting-outcome-summary"><b>جمع‌بندی ثبت‌شده</b><p><?= nl2br(e($outcome['summary'])) ?></p></div><?php endif; ?>
          <?php if (!empty($outcome['decisions'])): ?><div class="meeting-outcome-list"><h3>تصمیم‌ها</h3><ol><?php foreach ($outcome['decisions'] as $decision): ?><li><?= e($decision['decision']) ?></li><?php endforeach; ?></ol></div><?php endif; ?>
          <?php if (!empty($outcome['actions'])): ?><div class="meeting-outcome-list"><h3>اقدام‌ها</h3><ul class="meeting-action-list"><?php foreach ($outcome['actions'] as $action): ?><li><div><b><?= e($action['title']) ?></b><small>مسئول: <?= e($action['owner_name']) ?> · <?= $action['status'] === 'done' ? 'انجام‌شده' : 'باز' ?></small></div><form method="post" action="/smart-meetings/action/status"><?php csrf_field(); ?><input type="hidden" name="meeting_id" value="<?= (int) $meeting['id'] ?>"><input type="hidden" name="action_id" value="<?= (int) $action['id'] ?>"><input type="hidden" name="status" value="<?= $action['status'] === 'done' ? 'open' : 'done' ?>"><button class="button button-outline" type="submit"><?= $action['status'] === 'done' ? 'بازگشایی' : 'ثبت انجام' ?></button></form></li><?php endforeach; ?></ul></div><?php endif; ?>
          <form method="post" action="/smart-meetings/outcome" class="meeting-outcome-form">
            <?php csrf_field(); ?><input type="hidden" name="meeting_id" value="<?= (int) $meeting['id'] ?>">
            <label>جمع‌بندی جلسه<textarea name="summary" maxlength="5000" rows="4" placeholder="نکته‌های اصلی جلسه و نتیجهٔ نهایی را بنویسید."><?= e($outcome['summary']) ?></textarea></label>
            <div class="meeting-repeatable" data-repeatable-list><div class="meeting-repeatable-heading"><b>تصمیم‌ها</b><button type="button" class="button button-outline" data-row-add>افزودن تصمیم</button></div><div data-repeatable-rows><?php if (!empty($outcome['decisions'])): foreach ($outcome['decisions'] as $decision): ?><div class="meeting-repeatable-row" data-repeatable-row><input type="text" name="decision[]" maxlength="500" value="<?= e($decision['decision']) ?>" placeholder="تصمیم ثبت‌شده"><button type="button" data-row-remove aria-label="حذف تصمیم">×</button></div><?php endforeach; else: ?><div class="meeting-repeatable-row" data-repeatable-row><input type="text" name="decision[]" maxlength="500" placeholder="تصمیم ثبت‌شده"><button type="button" data-row-remove aria-label="حذف تصمیم">×</button></div><?php endif; ?></div><template data-repeatable-template><div class="meeting-repeatable-row" data-repeatable-row><input type="text" name="decision[]" maxlength="500" placeholder="تصمیم ثبت‌شده"><button type="button" data-row-remove aria-label="حذف تصمیم">×</button></div></template></div>
            <div class="meeting-repeatable" data-repeatable-list><div class="meeting-repeatable-heading"><b>اقدام‌ها و مسئول‌ها</b><button type="button" class="button button-outline" data-row-add>افزودن اقدام</button></div><div data-repeatable-rows><?php if (!empty($outcome['actions'])): foreach ($outcome['actions'] as $action): ?><div class="meeting-repeatable-row meeting-action-fields" data-repeatable-row><input type="text" name="action_title[]" maxlength="255" value="<?= e($action['title']) ?>" placeholder="عنوان اقدام"><input type="text" name="action_owner[]" maxlength="80" value="<?= e($action['owner_name']) ?>" placeholder="نام مسئول"><button type="button" data-row-remove aria-label="حذف اقدام">×</button></div><?php endforeach; else: ?><div class="meeting-repeatable-row meeting-action-fields" data-repeatable-row><input type="text" name="action_title[]" maxlength="255" placeholder="عنوان اقدام"><input type="text" name="action_owner[]" maxlength="80" placeholder="نام مسئول"><button type="button" data-row-remove aria-label="حذف اقدام">×</button></div><?php endif; ?></div><template data-repeatable-template><div class="meeting-repeatable-row meeting-action-fields" data-repeatable-row><input type="text" name="action_title[]" maxlength="255" placeholder="عنوان اقدام"><input type="text" name="action_owner[]" maxlength="80" placeholder="نام مسئول"><button type="button" data-row-remove aria-label="حذف اقدام">×</button></div></template></div>
            <button class="button button-primary" type="submit">ذخیرهٔ خروجی جلسه</button>
          </form>
          <div class="meeting-workflow-nav"><button class="button button-outline" type="button" data-workflow-prev>بازگشت</button><a class="button button-outline" href="/smart-meetings">بازگشت به جلسه‌های من</a></div>
        </section>
      </div>
    </section>

    <aside class="meeting-provider-note"><span aria-hidden="true">i</span><div><b>دسترسی و حریم خصوصی</b><p>لینک تماس فقط به میزبان این صفحه و مهمانی که ثبت ورود کرده باشد نمایش داده می‌شود. تماس خارج از سایت برگزار می‌شود و محتوای آن در این نسخه ذخیره یا پردازش نمی‌شود.</p></div></aside>
  </section>
</main>
