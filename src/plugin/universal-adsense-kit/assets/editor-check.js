(function () {
  'use strict';

  function updateMeter() {
    var wordsEl = document.getElementById('uask-qm-words');
    var headEl = document.getElementById('uask-qm-headings');
    var linkEl = document.getElementById('uask-qm-links');
    if (!wordsEl || !headEl) return;

    var html = '';
    if (window.wp && wp.data && wp.data.select('core/editor')) {
      try {
        html = wp.data.select('core/editor').getEditedPostContent() || '';
      } catch (e) {}
    }
    if (!html) {
      var classic = document.getElementById('content');
      if (classic) html = classic.value || '';
    }
    if (!html) return;

    var text = html.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();
    var words = text ? text.split(' ').length : 0;
    var hMatches = html.match(/<h[23]\b|^#{2,3}\s/gim) || [];
    var host = window.location.hostname.replace(/^www\./, '').replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    var linkRx = new RegExp('<a\\b[^>]+href=["\'](?:\\/(?!\\/)|https?:\\/\\/(?:www\\.)?' + host + ')', 'gi');
    var lMatches = html.match(linkRx) || [];

    wordsEl.innerHTML = 'Words: <strong style="color:' + (words >= 800 ? '#166534' : '#b45309') + ';">' + words + '</strong> / 800+ recommended';
    headEl.innerHTML = 'Subheadings (H2/H3): <strong style="color:' + (hMatches.length >= 3 ? '#166534' : '#b45309') + ';">' + hMatches.length + '</strong> / 3+';
    if (linkEl) {
      linkEl.innerHTML = 'Internal Links: <strong style="color:' + (lMatches.length >= 3 ? '#166534' : '#b45309') + ';">' + lMatches.length + '</strong> / 3+ recommended';
    }
  }

  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.uask-copy-int-link');
    if (!btn) return;
    var url = btn.getAttribute('data-url');
    if (url && navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(url);
      var old = btn.textContent;
      btn.textContent = 'Copied URL!';
      setTimeout(function () { btn.textContent = old; }, 1200);
    }
  });

  setInterval(updateMeter, 2500);
})();
