(function () {
  'use strict';

  // Off-Canvas Slide Drawer (Open, Close, Backdrop, Escape key)
  var drawer = document.getElementById('ap-offcanvas-drawer');
  var backdrop = document.getElementById('ap-drawer-backdrop');
  var openBtns = document.querySelectorAll('[data-ap-drawer-open]');
  var closeBtns = document.querySelectorAll('[data-ap-drawer-close]');
  var lastFocused = null;

  function openDrawer() {
    if (!drawer || !backdrop) return;
    lastFocused = document.activeElement;
    drawer.removeAttribute('hidden');
    backdrop.removeAttribute('hidden');
    requestAnimationFrame(function () {
      drawer.classList.add('is-open');
      backdrop.classList.add('is-open');
    });
    openBtns.forEach(function (b) { b.setAttribute('aria-expanded', 'true'); });
    var closeFirst = drawer.querySelector('[data-ap-drawer-close]');
    if (closeFirst) closeFirst.focus();
  }

  function closeDrawer() {
    if (!drawer || !backdrop) return;
    drawer.classList.remove('is-open');
    backdrop.classList.remove('is-open');
    openBtns.forEach(function (b) { b.setAttribute('aria-expanded', 'false'); });
    setTimeout(function () {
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
          searchToggle.setAttribute('aria-expanded', 'true');
          var input = searchBar.querySelector('input[type="search"]');
          if (input) input.focus();
        } else {
          searchBar.setAttribute('hidden', '');
          searchToggle.setAttribute('aria-expanded', 'false');
        }
      });
    });
  }

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      if (drawer && !drawer.hasAttribute('hidden')) closeDrawer();
      if (searchBar && !searchBar.hasAttribute('hidden')) {
        searchBar.setAttribute('hidden', '');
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
