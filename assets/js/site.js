(function () {
  'use strict';

  var root = document.documentElement;
  var themeButton = document.querySelector('.theme-toggle');
  var menuButton = document.querySelector('.menu-toggle');
  var nav = document.querySelector('.primary-nav');

  function setTheme(theme) {
    root.setAttribute('data-theme', theme);
    if (themeButton) {
      var nextLabel = theme === 'dark' ? 'فعال‌کردن حالت روشن' : 'فعال‌کردن حالت تاریک';
      themeButton.setAttribute('aria-label', nextLabel);
      themeButton.setAttribute('title', nextLabel);
    }
    var themeColor = document.querySelector('meta[name="theme-color"]');
    if (themeColor) themeColor.setAttribute('content', theme === 'dark' ? '#111e21' : '#f7f7f2');
  }

  var savedTheme = null;
  try { savedTheme = window.localStorage.getItem('aps-theme'); } catch (error) { savedTheme = null; }
  var initialTheme = savedTheme || (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
  setTheme(initialTheme);

  if (themeButton) {
    themeButton.addEventListener('click', function () {
      var nextTheme = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      setTheme(nextTheme);
      try { window.localStorage.setItem('aps-theme', nextTheme); } catch (error) { /* Theme still works for this visit. */ }
    });
  }

  if (menuButton && nav) {
    menuButton.addEventListener('click', function () {
      var isOpen = menuButton.getAttribute('aria-expanded') === 'true';
      menuButton.setAttribute('aria-expanded', String(!isOpen));
      menuButton.setAttribute('aria-label', isOpen ? 'باز کردن منو' : 'بستن منو');
      nav.classList.toggle('is-open', !isOpen);
    });
    nav.querySelectorAll('a').forEach(function (link) {
      link.addEventListener('click', function () {
        menuButton.setAttribute('aria-expanded', 'false');
        menuButton.setAttribute('aria-label', 'باز کردن منو');
        nav.classList.remove('is-open');
      });
    });
    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') {
        menuButton.setAttribute('aria-expanded', 'false');
        menuButton.setAttribute('aria-label', 'باز کردن منو');
        nav.classList.remove('is-open');
      }
    });
  }

  var authTabs = document.querySelectorAll('[data-auth-tab]');
  var authPanels = document.querySelectorAll('[data-auth-panel]');
  if (authTabs.length && authPanels.length) {
    authTabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        var selectedMethod = tab.getAttribute('data-auth-tab');
        authTabs.forEach(function (item) {
          var selected = item === tab;
          item.classList.toggle('is-active', selected);
          item.setAttribute('aria-pressed', String(selected));
        });
        authPanels.forEach(function (panel) {
          panel.hidden = panel.getAttribute('data-auth-panel') !== selectedMethod;
        });
      });
    });
  }

  document.querySelectorAll('[data-otp-entry]').forEach(function (entry) {
    var boxes = Array.prototype.slice.call(entry.querySelectorAll('[data-otp-digit]'));
    var combined = entry.querySelector('[data-otp-combined]');
    var error = entry.querySelector('[data-otp-error]');
    var form = entry.closest('form');
    var attempted = false;
    var verificationStarted = false;
    if (boxes.length !== 5 || !combined || !form) return;

    entry.classList.add('is-enhanced');
    combined.type = 'hidden';
    combined.removeAttribute('required');
    boxes.forEach(function (box) {
      box.disabled = false;
      box.required = true;
    });

    function normalizeDigits(value) {
      return String(value).replace(/[۰-۹٠-٩]/g, function (digit) {
        var code = digit.charCodeAt(0);
        return String(code - (code >= 1776 ? 1776 : 1632));
      }).replace(/[^0-9]/g, '');
    }

    function syncValue() {
      combined.value = boxes.map(function (box) { return normalizeDigits(box.value).slice(-1); }).join('');
      var valid = combined.value.length === 5;
      if (attempted) boxes.forEach(function (box) { box.setAttribute('aria-invalid', box.value ? 'false' : 'true'); });
      if (error && valid) error.hidden = true;
      return valid;
    }

    function submitWhenComplete() {
      if (!syncValue() || verificationStarted) return;
      verificationStarted = true;
      if (typeof form.requestSubmit === 'function') form.requestSubmit();
      else form.submit();
    }

    boxes.forEach(function (box, index) {
      box.addEventListener('input', function () {
        var typed = normalizeDigits(box.value);
        if (typed.length > 1) {
          typed.slice(0, boxes.length - index).split('').forEach(function (digit, offset) {
            boxes[index + offset].value = digit;
          });
        } else {
          box.value = typed;
          if (typed && index < boxes.length - 1) boxes[index + 1].focus();
        }
        submitWhenComplete();
      });

      box.addEventListener('paste', function (event) {
        var clipboard = event.clipboardData || window.clipboardData;
        var pasted = clipboard ? normalizeDigits(clipboard.getData('text')) : '';
        if (!pasted) return;
        event.preventDefault();
        pasted.slice(0, boxes.length - index).split('').forEach(function (digit, offset) {
          boxes[index + offset].value = digit;
        });
        submitWhenComplete();
        boxes[Math.min(index + pasted.length, boxes.length - 1)].focus();
      });

      box.addEventListener('keydown', function (event) {
        if (event.key === 'Backspace' && !box.value && index > 0) {
          boxes[index - 1].value = '';
          syncValue();
          boxes[index - 1].focus();
        } else if (event.key === 'ArrowLeft' && index > 0) {
          event.preventDefault();
          boxes[index - 1].focus();
        } else if (event.key === 'ArrowRight' && index < boxes.length - 1) {
          event.preventDefault();
          boxes[index + 1].focus();
        }
      });
    });

    form.addEventListener('submit', function (event) {
      attempted = true;
      if (syncValue()) {
        verificationStarted = true;
        return;
      }
      event.preventDefault();
      if (error) error.hidden = false;
      var firstEmpty = boxes.find(function (box) { return !box.value; });
      (firstEmpty || boxes[0]).focus();
    });
  });

  document.querySelectorAll('[data-meeting-workflow]').forEach(function (workflow) {
    var panels = Array.prototype.slice.call(workflow.querySelectorAll('[data-workflow-panel]'));
    var steps = Array.prototype.slice.call(workflow.querySelectorAll('[data-workflow-step]'));
    var progress = workflow.querySelector('[data-workflow-progress]');
    var progressLabel = workflow.querySelector('[data-workflow-progress-label]');
    if (!panels.length || !steps.length) return;

    var meetingId = workflow.getAttribute('data-meeting-id') || 'unknown';
    var storageKey = 'meeting-yar-workflow-' + meetingId;
    var current = Number(workflow.getAttribute('data-initial-step')) || 0;
    try {
      var savedStep = window.sessionStorage.getItem(storageKey);
      if (savedStep !== null && Number.isInteger(Number(savedStep))) current = Number(savedStep);
    } catch (error) { /* Keep the server-selected step when storage is unavailable. */ }

    function showStep(index, moveFocus) {
      current = Math.max(0, Math.min(index, panels.length - 1));
      panels.forEach(function (panel, panelIndex) {
        panel.hidden = panelIndex !== current;
      });
      steps.forEach(function (step, stepIndex) {
        step.setAttribute('aria-current', stepIndex === current ? 'step' : 'false');
      });
      if (progress) progress.style.width = (((current + 1) / panels.length) * 100) + '%';
      if (progressLabel) progressLabel.textContent = 'گام ' + new Intl.NumberFormat('fa-IR').format(current + 1) + ' از ' + new Intl.NumberFormat('fa-IR').format(panels.length);
      try { window.sessionStorage.setItem(storageKey, String(current)); } catch (error) { /* The workflow still works without persistence. */ }
      if (moveFocus) {
        var heading = panels[current].querySelector('h2');
        if (heading) {
          heading.setAttribute('tabindex', '-1');
          heading.focus({ preventScroll: true });
        }
        workflow.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    }

    workflow.addEventListener('click', function (event) {
      var stepButton = event.target.closest('[data-workflow-step]');
      var nextButton = event.target.closest('[data-workflow-next]');
      var previousButton = event.target.closest('[data-workflow-prev]');
      if (stepButton) showStep(Number(stepButton.getAttribute('data-workflow-step')), true);
      else if (nextButton) showStep(current + 1, true);
      else if (previousButton) showStep(current - 1, true);
    });
    showStep(current, false);
  });

  var meetingTypeInputs = document.querySelectorAll('.meeting-type-option input[name="meeting_type"]');
  meetingTypeInputs.forEach(function (input) {
    input.addEventListener('change', function () {
      document.querySelectorAll('.meeting-type-option').forEach(function (option) {
        var selected = option.querySelector('input[name="meeting_type"]') === input;
        option.classList.toggle('is-selected', selected);
      });
    });
  });

  document.querySelectorAll('[data-agenda-editor]').forEach(function (editor) {
    var rows = editor.querySelector('[data-agenda-rows]');
    var template = editor.querySelector('[data-agenda-template]');
    var totalLabel = editor.querySelector('[data-agenda-total]');
    var totalAllowed = Number(editor.getAttribute('data-total-minutes')) || 0;
    var persianNumbers = window.Intl && Intl.NumberFormat ? new Intl.NumberFormat('fa-IR') : { format: String };

    function refreshAgendaEditor() {
      var rowItems = rows.querySelectorAll('[data-agenda-row]');
      var total = 0;
      rowItems.forEach(function (row, index) {
        var indexLabel = row.querySelector('[data-agenda-index]');
        var minuteInput = row.querySelector('input[name="agenda_minutes[]"]');
        if (indexLabel) indexLabel.textContent = persianNumbers.format(index + 1);
        if (minuteInput) total += Number(minuteInput.value) || 0;
      });
      totalLabel.textContent = 'جمع زمان: ' + persianNumbers.format(total) + ' از ' + persianNumbers.format(totalAllowed) + ' دقیقه';
      totalLabel.classList.toggle('is-balanced', total === totalAllowed);
      editor.querySelectorAll('[data-agenda-remove]').forEach(function (button) {
        button.disabled = rowItems.length <= 1;
      });
      var addButton = editor.querySelector('[data-agenda-add]');
      if (addButton) addButton.disabled = rowItems.length >= 12;
    }

    editor.addEventListener('input', function (event) {
      if (event.target.matches('input[name="agenda_minutes[]"]')) refreshAgendaEditor();
    });
    editor.addEventListener('click', function (event) {
      var removeButton = event.target.closest('[data-agenda-remove]');
      if (removeButton && rows.querySelectorAll('[data-agenda-row]').length > 1) {
        removeButton.closest('[data-agenda-row]').remove();
        refreshAgendaEditor();
        return;
      }
      if (event.target.closest('[data-agenda-add]')) {
        if (rows.querySelectorAll('[data-agenda-row]').length >= 12) return;
        var newRow = template.content.firstElementChild.cloneNode(true);
        rows.appendChild(newRow);
        refreshAgendaEditor();
        newRow.querySelector('input[name="agenda_title[]"]').focus();
      }
    });
    refreshAgendaEditor();
  });

  document.querySelectorAll('[data-repeatable-list]').forEach(function (list) {
    var rows = list.querySelector('[data-repeatable-rows]');
    var template = list.querySelector('[data-repeatable-template]');
    list.addEventListener('click', function (event) {
      var remove = event.target.closest('[data-row-remove]');
      var add = event.target.closest('[data-row-add]');
      if (remove && rows.querySelectorAll('[data-repeatable-row]').length > 1) {
        remove.closest('[data-repeatable-row]').remove();
      } else if (add && rows.querySelectorAll('[data-repeatable-row]').length < 20) {
        var row = template.content.firstElementChild.cloneNode(true);
        rows.appendChild(row);
        var firstField = row.querySelector('input');
        if (firstField) firstField.focus();
      }
      var count = rows.querySelectorAll('[data-repeatable-row]').length;
      list.querySelectorAll('[data-row-remove]').forEach(function (button) { button.disabled = count <= 1; });
      var addButton = list.querySelector('[data-row-add]');
      if (addButton) addButton.disabled = count >= 20;
    });
  });

  document.querySelectorAll('[data-confirm-google-disconnect]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!window.confirm('اتصال Google Meet و مجوز ذخیره‌شده لغو شود؟ ممکن است برای اتصال دوباره یا ورود بعدی گوگل، تأیید دسترسی را دوباره انجام دهید.')) event.preventDefault();
    });
  });

  document.querySelectorAll('[data-confirm-cancel]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!window.confirm('جلسه لغو شود؟ پس از لغو، دستور جلسه قابل ویرایش نخواهد بود.')) event.preventDefault();
    });
  });

  document.querySelectorAll('[data-confirm-delete]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!window.confirm('این کار جلسه و اطلاعات وابستهٔ آن، از جمله دعوت‌نامه، ثبت‌نام مهمانان، دستور جلسه و خروجی‌ها را برای همیشه از جلسه‌یار حذف می‌کند. اتاق Google Meet ممکن است همچنان فعال بماند. ادامه می‌دهید؟')) event.preventDefault();
    });
  });

  document.querySelectorAll('[data-confirm-meeting-end]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!window.confirm('پایان جلسه ثبت شود؟ پس از آن ثبت‌نام مهمان جدید با پیوند دعوت متوقف می‌شود.')) event.preventDefault();
    });
  });

  document.querySelectorAll('[data-copy-link]').forEach(function (button) {
    button.addEventListener('click', function () {
      var input = button.closest('.meeting-invite-link-row') && button.closest('.meeting-invite-link-row').querySelector('[data-copy-source]');
      var value = button.getAttribute('data-copy-value') || (input ? input.value : '');
      function copied() {
        var originalText = button.textContent;
        button.textContent = 'پیوند کپی شد';
        window.setTimeout(function () { button.textContent = originalText; }, 1800);
      }
      function legacyCopy() {
        if (!input) return;
        input.focus(); input.select();
        if (document.execCommand('copy')) copied();
      }
      if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(value).then(copied).catch(legacyCopy);
      else legacyCopy();
    });
  });

  var nativeStart = document.querySelector('[data-native-start]');
  var jalaliPicker = document.querySelector('[data-jalali-picker]');
  if (nativeStart && jalaliPicker && window.Intl && Intl.DateTimeFormat) {
    try {
      var jalaliPartsFormatter = new Intl.DateTimeFormat('en-US-u-ca-persian-nu-latn', {
        timeZone: 'UTC', year: 'numeric', month: 'numeric', day: 'numeric'
      });
      var tehranPartsFormatter = new Intl.DateTimeFormat('en-US-u-ca-persian-nu-latn', {
        timeZone: 'Asia/Tehran', year: 'numeric', month: 'numeric', day: 'numeric'
      });
      var jalaliMonthFormatter = new Intl.DateTimeFormat('fa-IR-u-ca-persian', {
        timeZone: 'UTC', year: 'numeric', month: 'long'
      });
      var jalaliDateFormatter = new Intl.DateTimeFormat('fa-IR-u-ca-persian', {
        timeZone: 'UTC', year: 'numeric', month: 'long', day: 'numeric'
      });
      var jalaliDayFormatter = new Intl.NumberFormat('fa-IR');
      if (jalaliPartsFormatter.resolvedOptions().calendar !== 'persian') throw new Error('Persian calendar unavailable');

      var dateTrigger = document.getElementById('jalali-date-display');
      var calendar = document.getElementById('jalali-calendar');
      var monthLabel = jalaliPicker.querySelector('[data-jalali-month]');
      var daysGrid = jalaliPicker.querySelector('[data-jalali-days]');
      var hiddenStart = document.getElementById('meeting-start-value');
      var timeInput = document.getElementById('meeting-time');
      var selectedDateLabel = jalaliPicker.querySelector('[data-jalali-date-label]');
      var selectedDate = null;
      var viewYear = 0;
      var viewMonth = 0;

      function dateParts(formatter, date) {
        var values = {};
        formatter.formatToParts(date).forEach(function (part) {
          if (part.type === 'year' || part.type === 'month' || part.type === 'day') values[part.type] = Number(part.value);
        });
        return values;
      }
      function gregorianDateKey(date) {
        return date.getUTCFullYear() + '-' + String(date.getUTCMonth() + 1).padStart(2, '0') + '-' + String(date.getUTCDate()).padStart(2, '0');
      }
      function jalaliToDate(year, month, day) {
        var daysBeforeMonth = month <= 6 ? (month - 1) * 31 : 186 + (month - 7) * 30;
        var firstDay = null;
        for (var gregYear = year + 621; gregYear <= year + 622 && !firstDay; gregYear += 1) {
          for (var marchDay = 18; marchDay <= 22; marchDay += 1) {
            var candidate = new Date(Date.UTC(gregYear, 2, marchDay));
            var candidateParts = dateParts(jalaliPartsFormatter, candidate);
            if (candidateParts.year === year && candidateParts.month === 1 && candidateParts.day === 1) {
              firstDay = candidate;
              break;
            }
          }
        }
        if (!firstDay) throw new Error('Unable to resolve Persian year');
        firstDay.setUTCDate(firstDay.getUTCDate() + daysBeforeMonth + day - 1);
        return firstDay;
      }
      function syncStartValue() {
        if (selectedDate && timeInput.value) hiddenStart.value = selectedDate + 'T' + timeInput.value;
      }
      function closeCalendar() {
        calendar.hidden = true;
        dateTrigger.setAttribute('aria-expanded', 'false');
      }
      function renderCalendar() {
        monthLabel.textContent = jalaliMonthFormatter.format(jalaliToDate(viewYear, viewMonth, 1));
        daysGrid.textContent = '';
        var firstDate = jalaliToDate(viewYear, viewMonth, 1);
        var startOffset = (firstDate.getUTCDay() + 1) % 7;
        var nextMonthYear = viewMonth === 12 ? viewYear + 1 : viewYear;
        var nextMonth = viewMonth === 12 ? 1 : viewMonth + 1;
        var monthLength = Math.round((jalaliToDate(nextMonthYear, nextMonth, 1) - firstDate) / 86400000);
        var todayParts = dateParts(tehranPartsFormatter, new Date());
        var todayKey = gregorianDateKey(jalaliToDate(todayParts.year, todayParts.month, todayParts.day));
        for (var blank = 0; blank < startOffset; blank += 1) {
          var spacer = document.createElement('span');
          spacer.className = 'jalali-calendar-spacer';
          spacer.setAttribute('aria-hidden', 'true');
          daysGrid.appendChild(spacer);
        }
        for (var day = 1; day <= monthLength; day += 1) {
          var dateKey = gregorianDateKey(jalaliToDate(viewYear, viewMonth, day));
          var dayButton = document.createElement('button');
          dayButton.type = 'button';
          dayButton.className = 'jalali-calendar-day';
          dayButton.textContent = jalaliDayFormatter.format(day);
          dayButton.setAttribute('role', 'gridcell');
          dayButton.setAttribute('aria-label', jalaliDateFormatter.format(jalaliToDate(viewYear, viewMonth, day)));
          if (dateKey < todayKey) dayButton.disabled = true;
          if (dateKey === todayKey) dayButton.classList.add('is-today');
          if (dateKey === selectedDate) {
            dayButton.classList.add('is-selected');
            dayButton.setAttribute('aria-pressed', 'true');
          }
          dayButton.addEventListener('click', function (event) {
            selectedDate = event.currentTarget.getAttribute('data-date');
            selectedDateLabel.textContent = jalaliDateFormatter.format(new Date(selectedDate + 'T00:00:00Z'));
            dateTrigger.setAttribute('aria-label', 'تاریخ انتخاب‌شده: ' + selectedDateLabel.textContent);
            syncStartValue();
            closeCalendar();
            renderCalendar();
          });
          dayButton.setAttribute('data-date', dateKey);
          daysGrid.appendChild(dayButton);
        }
      }

      var initialMatch = nativeStart.value.match(/^(\d{4})-(\d{2})-(\d{2})T(\d{2}:\d{2})$/);
      if (initialMatch) {
        selectedDate = initialMatch[1] + '-' + initialMatch[2] + '-' + initialMatch[3];
        timeInput.value = initialMatch[4];
      }
      if (!selectedDate) {
        var initialToday = dateParts(tehranPartsFormatter, new Date());
        selectedDate = gregorianDateKey(jalaliToDate(initialToday.year, initialToday.month, initialToday.day));
      }
      var selectedParts = dateParts(jalaliPartsFormatter, new Date(selectedDate + 'T00:00:00Z'));
      viewYear = selectedParts.year;
      viewMonth = selectedParts.month;
      selectedDateLabel.textContent = jalaliDateFormatter.format(new Date(selectedDate + 'T00:00:00Z'));
      dateTrigger.setAttribute('aria-label', 'تاریخ انتخاب‌شده: ' + selectedDateLabel.textContent);
      nativeStart.disabled = true;
      nativeStart.removeAttribute('name');
      nativeStart.hidden = true;
      hiddenStart.name = 'starts_at';
      jalaliPicker.hidden = false;
      syncStartValue();
      renderCalendar();

      dateTrigger.addEventListener('click', function () {
        calendar.hidden = !calendar.hidden;
        dateTrigger.setAttribute('aria-expanded', String(!calendar.hidden));
      });
      timeInput.addEventListener('input', syncStartValue);
      jalaliPicker.querySelector('[data-jalali-prev]').addEventListener('click', function () {
        viewMonth -= 1;
        if (viewMonth < 1) { viewMonth = 12; viewYear -= 1; }
        renderCalendar();
      });
      jalaliPicker.querySelector('[data-jalali-next]').addEventListener('click', function () {
        viewMonth += 1;
        if (viewMonth > 12) { viewMonth = 1; viewYear += 1; }
        renderCalendar();
      });
      jalaliPicker.querySelector('[data-jalali-today]').addEventListener('click', function () {
        var today = dateParts(tehranPartsFormatter, new Date());
        selectedDate = gregorianDateKey(jalaliToDate(today.year, today.month, today.day));
        viewYear = today.year;
        viewMonth = today.month;
        selectedDateLabel.textContent = jalaliDateFormatter.format(new Date(selectedDate + 'T00:00:00Z'));
        syncStartValue();
        closeCalendar();
        renderCalendar();
      });
      document.addEventListener('click', function (event) {
        if (!jalaliPicker.contains(event.target)) closeCalendar();
      });
      document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !calendar.hidden) { closeCalendar(); dateTrigger.focus(); }
      });
      nativeStart.form.addEventListener('submit', function (event) {
        syncStartValue();
        if (!selectedDate || !timeInput.value) {
          event.preventDefault();
          if (!selectedDate) dateTrigger.focus(); else timeInput.focus();
        }
      });
    } catch (calendarError) {
      jalaliPicker.hidden = true;
      var fallbackValue = document.getElementById('meeting-start-value');
      if (fallbackValue) fallbackValue.removeAttribute('name');
      nativeStart.disabled = false;
      nativeStart.name = 'starts_at';
      nativeStart.hidden = false;
    }
  }

  if (window.Intl && Intl.DateTimeFormat) {
    try {
      var meetingDateFormatter = new Intl.DateTimeFormat('fa-IR-u-ca-persian', {
        timeZone: 'Asia/Tehran', year: 'numeric', month: 'long', day: 'numeric',
        hour: '2-digit', minute: '2-digit'
      });
      if (meetingDateFormatter.resolvedOptions().calendar === 'persian') {
        document.querySelectorAll('[data-jalali-datetime][datetime]').forEach(function (dateElement) {
          var meetingDate = new Date(dateElement.getAttribute('datetime'));
          if (!Number.isNaN(meetingDate.getTime())) {
            var timeLabel = dateElement.querySelector('small');
            dateElement.firstChild.textContent = meetingDateFormatter.format(meetingDate);
            if (!timeLabel) dateElement.textContent = meetingDateFormatter.format(meetingDate);
          }
        });
      }
    } catch (meetingDateError) { /* Keep the server-rendered date if Persian formatting is unavailable. */ }
  }

  var year = document.getElementById('current-year');
  if (year) year.textContent = String(new Date().getFullYear());

  var loginSuccess = document.querySelector('[data-login-success]');
  if (loginSuccess) {
    var countdown = loginSuccess.querySelector('[data-login-countdown]');
    var secondsLeft = 3;
    var redirectTimer = window.setInterval(function () {
      secondsLeft -= 1;
      if (secondsLeft <= 0) {
        window.clearInterval(redirectTimer);
        window.location.assign('/');
        return;
      }
      if (countdown) countdown.textContent = String(secondsLeft).replace(/[0-9]/g, function (digit) {
        return '۰۱۲۳۴۵۶۷۸۹'[Number(digit)];
      });
    }, 1000);
  }
}());
