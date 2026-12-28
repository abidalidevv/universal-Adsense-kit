(function () {
  'use strict';

  // Off-Canvas Slide Drawer (Open, Close, Backdrop, Escape key)
  var drawer = document.getElementById('ap-offcanvas-drawer');
  var backdrop = document.getElementById('ap-drawer-backdrop');
  var openBtns = document.querySelectorAll('[data-ap-drawer-open]');
  var closeBtns = document.querySelectorAll('[data-ap-drawer-close]');
  var lastFocused = null;
  var hideTimer = null;
  var openFrame = null;
  var searchOpener = null;

  function openDrawer() {
    if (!drawer || !backdrop) return;
    clearTimeout(hideTimer);
    lastFocused = document.activeElement;
    drawer.removeAttribute('hidden');
    backdrop.removeAttribute('hidden');
    openFrame = requestAnimationFrame(function () {
      drawer.classList.add('is-open');
      backdrop.classList.add('is-open');
    });
    openBtns.forEach(function (b) { b.setAttribute('aria-expanded', 'true'); });
    var closeFirst = drawer.querySelector('[data-ap-drawer-close]');
    if (closeFirst) closeFirst.focus();
  }

  function closeDrawer() {
    if (!drawer || !backdrop) return;
    cancelAnimationFrame(openFrame);
    drawer.classList.remove('is-open');
    backdrop.classList.remove('is-open');
    openBtns.forEach(function (b) { b.setAttribute('aria-expanded', 'false'); });
    hideTimer = setTimeout(function () {
      drawer.setAttribute('hidden', '');
      backdrop.setAttribute('hidden', '');
    }, 200);
    if (lastFocused && typeof lastFocused.focus === 'function') {
      lastFocused.focus();
    }
  }

  openBtns.forEach(function (btn) {
    btn.addEventListener('click', openDrawer);
  });
  closeBtns.forEach(function (btn) {
    btn.addEventListener('click', closeDrawer);
  });
  if (backdrop) {
    backdrop.addEventListener('click', closeDrawer);
  }

  // Expandable Search Bar
  var searchToggles = document.querySelectorAll('[data-ap-search-toggle]');
  var searchBar = document.getElementById('ap-search-bar');
  if (searchToggles.length && searchBar) {
    searchToggles.forEach(function (searchToggle) {
      searchToggle.addEventListener('click', function () {
        var isHidden = searchBar.hasAttribute('hidden');
        if (isHidden) {
          searchBar.removeAttribute('hidden');
          searchOpener = searchToggle;
          searchToggles.forEach(function (b) { b.setAttribute('aria-expanded', 'true'); });
          var input = searchBar.querySelector('input[type="search"]');
          if (input) input.focus();
        } else {
          searchBar.setAttribute('hidden', '');
          searchToggles.forEach(function (b) { b.setAttribute('aria-expanded', 'false'); });
        }
      });
    });
  }

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Tab' && drawer && drawer.classList.contains('is-open')) {
      var stops = Array.from(drawer.querySelectorAll('a[href],button:not(:disabled),input:not(:disabled),[tabindex="0"]'))
        .filter(function (el) { return el.getClientRects().length; });
      var first = stops[0], last = stops[stops.length - 1];
      if (first && ((!drawer.contains(document.activeElement)) ||
          (e.shiftKey ? document.activeElement === first : document.activeElement === last))) {
        e.preventDefault();
        (e.shiftKey ? last : first).focus();
      }
    }
    if (e.key === 'Escape') {
      if (drawer && drawer.classList.contains('is-open')) { closeDrawer(); return; }
      if (searchBar && !searchBar.hasAttribute('hidden')) {
        searchBar.setAttribute('hidden', '');
        if (searchOpener) searchOpener.focus();
        searchToggles.forEach(function (b) { b.setAttribute('aria-expanded', 'false'); });
      }
    }
  });

  // Optional Subtle Reader Dark/Light Contrast Switch (used in Newsfy Topbar header)
  var themeToggle = document.querySelector('[data-ap-theme-toggle]');
  if (themeToggle) {
    try {
      if (localStorage.getItem('ap_reader_dark') === '1') {
        document.documentElement.classList.add('ap-dark-mode');
      }
      themeToggle.addEventListener('click', function () {
        var on = document.documentElement.classList.toggle('ap-dark-mode');
        localStorage.setItem('ap_reader_dark', on ? '1' : '0');
      });
    } catch (e) {}
  }

  // Consent UI is handled strictly by Official Google AdSense CMP (Privacy & Messaging).
})();
