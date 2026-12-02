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

  var meetingTypeInputs = document.querySelectorAll('.meeting-type-option input[name="meeting_type"]');
  meetingTypeInputs.forEach(function (input) {
    input.addEventListener('change', function () {
      document.querySelectorAll('.meeting-type-option').forEach(function (option) {
        var selected = option.querySelector('input[name="meeting_type"]') === input;
        option.classList.toggle('is-selected', selected);
      });
    });
  });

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
