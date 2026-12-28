(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    if (typeof UASKAdmin === 'undefined') {
      return;
    }

    var form = document.getElementById('uask-wizard-form');
    if (!form) {
      return;
    }

    var cfg = UASKAdmin;
    var paletteColors = {
      'ocean-editorial': ['#1d4ed8', '#0f172a'],
      'emerald-trust': ['#047857', '#111827'],
      'burgundy-classic': ['#9f1239', '#1c1917'],
      'indigo-tech': ['#4338ca', '#0f172a'],
      'amber-warm': ['#b45309', '#18181b'],
      'teal-modern': ['#0f766e', '#0f172a'],
      'botanical-sage': ['#3f6212', '#1a2e05'],
      'terracotta-kitchen': ['#9a3412', '#1c1917'],
      'slate-devtools': ['#334155', '#0f172a'],
      'espresso-journal': ['#78350f', '#271e18'],
      'nordic-cobalt': ['#1e40af', '#111827'],
      'olive-garden': ['#4d7c0f', '#1e2918'],
      'plum-editorial': ['#6b21a8', '#1f162a'],
      'crimson-review': ['#b91c1c', '#18181b'],
      'pacific-travel': ['#0369a1', '#0c2233'],
      'charcoal-finance': ['#166534', '#111827']
    };

    var freqCostMap = null;
    var freqMaxLen = 18;
    var freqUnkBase = 8;

    function buildFreqCostMap() {
      if (freqCostMap) {
        return;
      }
      var fallbackList = [
        'the', 'and', 'for', 'with', 'home', 'life', 'food', 'tech', 'news', 'guide', 'guides',
        'health', 'money', 'best', 'smart', 'simple', 'simply', 'easy', 'quick', 'free', 'meal',
        'meals', 'recipe', 'recipes', 'cook', 'cooking', 'kitchen', 'ideas', 'idea', 'family',
        'journal', 'study', 'pathway', 'orbit', 'daily', 'hub', 'blog', 'world', 'care', 'wise',
        'budget', 'paws', 'paw', 'pet', 'pets', 'garden', 'gardening', 'verify', 'prep', 'urban',
        'marketing', 'auto', 'travel', 'craft', 'crafts', 'review', 'reviews', 'notes', 'tips'
      ].join(' ');
      var raw = String(cfg.domainFreqWords || fallbackList).trim();
      var words = raw ? raw.split(/\s+/) : [];
      var n = Math.max(2, words.length);
      var logN = Math.log(n);
      freqCostMap = {};
      freqMaxLen = 18;
      words.forEach(function (w, idx) {
        if (w.length >= 2 && typeof freqCostMap[w] === 'undefined') {
          freqCostMap[w] = Math.log((idx + 1) * logN);
          if (w.length > freqMaxLen) {
            freqMaxLen = w.length;
          }
        }
      });
      freqUnkBase = Math.log(n * 60);
    }

    function escapeHtml(s) {
      return String(s || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
    }

    function normalizePersonName(raw) {
      var clean = String(raw || '').replace(/\s+/g, ' ').trim();
      if (!clean || !/[A-Za-z]/.test(clean)) {
        return clean;
      }
      return clean.split(' ').map(function (part) {
        if (/^[a-z]+$/.test(part) || /^[A-Z]{2,}$/.test(part)) {
          return part.charAt(0).toUpperCase() + part.slice(1).toLowerCase();
        }
        if (/^[a-z]/.test(part)) {
          return part.charAt(0).toUpperCase() + part.slice(1);
        }
        return part;
      }).join(' ');
    }

    function segmentCompoundToken(token) {
      var clean = token.toLowerCase();
      var n = clean.length;
      if (n < 6 || !/^[a-z]+$/.test(clean)) {
        return clean;
      }
      buildFreqCostMap();
      var dp = new Array(n + 1).fill(null);
      var cost = new Array(n + 1).fill(1e9);
      dp[0] = [];
      cost[0] = 0;
      for (var i = 1; i <= n; i++) {
        var start = Math.max(0, i - freqMaxLen);
        for (var j = start; j < i; j++) {
          if (!dp[j]) {
            continue;
          }
          var sub = clean.slice(j, i);
          var subLen = i - j;
          var c = typeof freqCostMap[sub] === 'number'
            ? freqCostMap[sub]
            : (subLen >= 3 ? (freqUnkBase + subLen * 3.2) : (freqUnkBase * 2.5 + subLen * 8.0));
          var candCost = cost[j] + c;
          if (candCost < cost[i]) {
            cost[i] = candCost;
            dp[i] = dp[j].concat([sub]);
          }
        }
      }
      if (dp[n] && dp[n].length >= 2) {
        var knownHits = dp[n].filter(function (part) {
          return typeof freqCostMap[part] === 'number';
        }).length;
        if (knownHits >= 1) {
          return dp[n].join(' ');
        }
      }
      return clean;
    }

    function cleanHostInput(raw) {
      return String(raw || '')
        .trim()
        .replace(/^[a-z][a-z0-9+.-]*:\/\//i, '')
        .split(/[/?#]/)[0]
        .replace(/:\d+$/, '')
        .replace(/^www\./i, '')
        .replace(/[^a-z0-9.\-]/gi, '')
        .toLowerCase();
    }

    function suggestSiteNameFromHost(host) {
      var h = cleanHostInput(host)
        .replace(/\.(co\.uk|com\.pk|com\.au|co\.in|org\.uk|com|net|org|info|io|pk|in|uk|de|fr|es|it|blog|news|site|online|xyz|tech|club|store|shop|pro|me|co)$/, '');
      var main = h.split('.')[0] || 'Editorial Site';
      var words = main.replace(/[-_]+/g, ' ').trim().split(/\s+/);
      return words
        .map(segmentCompoundToken)
        .join(' ')
        .replace(/\b\w/g, function (c) {
          return c.toUpperCase();
        });
    }

    function getCheckedRadio(name) {
      var el = form.querySelector('input[name="' + name + '"]:checked');
      return el ? el.value : '';
    }

    function setCheckedRadio(name, val) {
      var radios = form.querySelectorAll('input[name="' + name + '"]');
      var matched = false;
      radios.forEach(function (r) {
        var isMatch = r.value === val;
        if (isMatch) {
          r.checked = true;
          matched = true;
        }
        var card = r.closest('.uask-wire-card, .uask-logo-style-card, .uask-swatch-card');
        if (card) {
          card.classList.toggle('is-selected', isMatch);
        }
      });
      return matched;
    }

    function syncRadioCards(name) {
      form.querySelectorAll('input[name="' + name + '"]').forEach(function (r) {
        var card = r.closest('.uask-wire-card, .uask-logo-style-card, .uask-swatch-card');
        if (card) {
          card.classList.toggle('is-selected', r.checked);
        }
      });
    }

    // 1. Full-Screen Step Navigation + Progress Fill
    var tabs = document.querySelectorAll('.uask-step-tab');
    var panels = document.querySelectorAll('.uask-step-panel');
    var progressFill = document.getElementById('uask-progress-fill');
    var staleBanner = document.getElementById('uask-step5-stale-banner');
    var staleRefreshBtn = document.getElementById('uask-stale-refresh-btn');
    var staleDismissBtn = document.getElementById('uask-stale-dismiss-btn');
    var loadedOfflineOnce = false;
    var lastStep5Snapshot = '';
    var pngRenderPending = false;
    var pngRenderToken = 0;

    function getStep5Snapshot() {
      var vals = [
        (document.getElementById('uask_site_language') || {}).value || '',
        cleanHostInput((document.getElementById('uask_domain') || {}).value || cfg.siteHost || ''),
        (document.getElementById('uask_site_name') || {}).value || '',
        (document.getElementById('uask_email') || {}).value || '',
        (document.getElementById('uask_author_name') || {}).value || '',
        (document.getElementById('uask_author_role') || {}).value || '',
        (document.getElementById('uask_niche') || {}).value || '',
        (document.getElementById('uask_sub_angle') || {}).value || '',
        (document.getElementById('uask_audience') || {}).value || '',
        (document.getElementById('uask_country') || {}).value || ''
      ];
      vals.push(JSON.stringify(Array.from(form.querySelectorAll('input[name="selected_cats[]"]:checked'), function (box) { return box.value; })));
      vals.push((document.getElementById('uask_custom_cats') || {}).value || '');
      vals.push((document.getElementById('uask_custom_niche') || {}).value || '');
      return vals.join('|');
    }

    function updateStep5StaleBanner() {
      if (!staleBanner) {
        return;
      }
      var show = loadedOfflineOnce && '' !== lastStep5Snapshot && getStep5Snapshot() !== lastStep5Snapshot;
      staleBanner.style.display = show ? 'flex' : 'none';
    }

    function topicKey(name) {
      return name.normalize('NFC').replace(/[\u200b\u200e\u200f\ufeff\u0640]/g, '').trim().replace(/\s+/g, ' ').toLowerCase();
    }

    function getSelectedCategoryCount() {
      var names = new Set();
      form.querySelectorAll('input[name="selected_cats[]"]:checked').forEach(function (cb) { names.add(topicKey(cb.value)); });
      ((document.getElementById('uask_custom_cats') || {}).value || '').split(/[,،]/).forEach(function (label) {
        if (topicKey(label)) names.add(topicKey(label));
      });
      return names.size;
    }

    function markInvalid(el, msg) {
      if (!el) return false;
      el.classList.add('is-invalid');
      var clearCls = function () {
        el.classList.remove('is-invalid');
        el.removeEventListener('input', clearCls);
        el.removeEventListener('change', clearCls);
      };
      el.addEventListener('input', clearCls);
      el.addEventListener('change', clearCls);
      if (msg) {
        el.setCustomValidity(msg);
      }
      el.reportValidity();
      if (msg) {
        el.setCustomValidity('');
      }
      el.focus();
      return false;
    }

    function validateStepFields(stepNum) {
      var s = Number(stepNum);
      if (1 === s) {
        var sEl = document.getElementById('uask_site_name');
        var eEl = document.getElementById('uask_email');
        var lEl = document.getElementById('uask_site_language');
        var n1El = document.getElementById('uask_niche');
        var cn1El = document.getElementById('uask_custom_niche');
        var aEl = document.getElementById('uask_author_name');
        var rEl = document.getElementById('uask_author_role');
        if (sEl && !sEl.value.trim()) {
          return markInvalid(sEl, 'Website Name is required before continuing.');
        }
        if (eEl) {
          var em = eEl.value.trim();
          if (!em || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(em)) {
            return markInvalid(eEl, 'Please enter a valid contact email address (e.g. support@yourdomain.com).');
          }
        }
        if (lEl && !lEl.value) {
          return markInvalid(lEl, 'Please select a Website Language before continuing.');
        }
        if (n1El && !n1El.value) {
          return markInvalid(n1El, 'Please choose a Primary Niche (or click Run Autopilot to auto-detect).');
        }
        if (n1El && 'custom' === n1El.value && cn1El && !cn1El.value.trim()) {
          return markInvalid(cn1El, 'Please enter your Custom Niche Name.');
        }
        if (aEl && !aEl.value.trim()) {
          aEl.value = (sEl && sEl.value.trim() ? sEl.value.trim() + ' Editorial Team' : 'Editorial Team');
        }
        if (rEl && !rEl.value.trim()) {
          return markInvalid(rEl, 'Editorial Role / Byline Title is required (e.g. Managing Editor).');
        }
      }
      if (3 === s) {
        var groups = ['design_skin', 'home_layout', 'palette', 'header_style', 'footer_style'];
        for (var gi = 0; gi < groups.length; gi++) {
          if (!getCheckedRadio(groups[gi])) {
            alert('Please complete all required visual design selections (*) in Step 3.');
            return false;
          }
        }
      }
      if (4 === s) {
        var nEl = document.getElementById('uask_niche');
        if (nEl && !nEl.value) {
          return markInvalid(nEl, 'Please select a Primary Niche for your website before continuing.');
        }
        var cnEl = document.getElementById('uask_custom_niche');
        if (nEl && 'custom' === nEl.value && cnEl && !cnEl.value.trim()) {
          return markInvalid(cnEl, 'Please enter your Custom Niche Name.');
        }
        var totalCats = getSelectedCategoryCount();
        if (totalCats < 4 || totalCats > 6) {
          var catMsg = document.getElementById('uask-cat-status');
          if (catMsg) {
            catMsg.textContent = 'Please keep between 4 and 6 categories selected (currently ' + totalCats + '). Check or uncheck categories below.';
            catMsg.style.color = '#b91c1c';
            catMsg.style.display = 'block';
          }
          var pool = document.getElementById('uask-cat-pool');
          if (pool) pool.scrollIntoView({ behavior: 'smooth', block: 'center' });
          return false;
        }
      }
      if (5 === s) {
        var tagEl = document.getElementById('uask_tagline');
        var abtEl = document.getElementById('uask_preview_about');
        var edtEl = document.getElementById('uask_preview_editorial');
        if (tagEl && !tagEl.value.trim()) {
          return markInvalid(tagEl, 'Site Tagline is required. Click "Load Offline" or "Generate via AI" if empty.');
        }
        if (abtEl && !abtEl.value.trim()) {
          return markInvalid(abtEl, 'About Us page content is required before continuing.');
        }
        if (edtEl && !edtEl.value.trim()) {
          return markInvalid(edtEl, 'Editorial Policy page content is required before continuing.');
        }
      }
      return true;
    }

    function goToStep(stepNum, skipScroll) {
      var n = Math.max(1, Math.min(6, Number(stepNum) || 1));
      var curActive = form.querySelector('.uask-step-panel.is-active');
      var curNum = curActive ? Number(curActive.getAttribute('data-step-panel')) : 1;
      if (!skipScroll && n > curNum) {
        for (var k = curNum; k < n; k++) {
          if (!validateStepFields(k)) {
            if (k !== curNum) {
              goToStep(k, true);
            }
            return;
          }
        }
      }

      var target = String(n);
      tabs.forEach(function (t) {
        var tNum = Number(t.getAttribute('data-step'));
        t.classList.toggle('is-active', tNum === n);
        t.classList.toggle('is-done', tNum < n);
      });
      panels.forEach(function (p) {
        p.classList.toggle('is-active', p.getAttribute('data-step-panel') === target);
      });
      if (progressFill) {
        progressFill.style.width = ((n / 6) * 100).toFixed(2) + '%';
      }
      if ('3' === target) {
        var extNote = document.getElementById('uask-step3-external-theme-note');
        var skipInputs = form.querySelectorAll('input[name="skip_theme_install"]');
        var isSkipChecked = false;
        skipInputs.forEach(function (inp) { if (inp.checked) isSkipChecked = true; });
        if (extNote) extNote.style.display = isSkipChecked ? 'block' : 'none';
      }
      if ('5' === target) {
        if (!loadedOfflineOnce) {
          loadedOfflineOnce = true;
          runPreviewAjax('offline');
        } else {
          updateStep5StaleBanner();
        }
      }
      if ('6' === target && typeof updatePreflightChecks === 'function') {
        updatePreflightChecks();
      }
      if (!skipScroll) {
        window.scrollTo({ top: 0, behavior: 'smooth' });
      }
    }

    if (staleRefreshBtn) {
      staleRefreshBtn.addEventListener('click', function () {
        runPreviewAjax('offline');
      });
    }
    if (staleDismissBtn) {
      staleDismissBtn.addEventListener('click', function () {
        lastStep5Snapshot = getStep5Snapshot();
        updateStep5StaleBanner();
      });
    }

    tabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        goToStep(tab.getAttribute('data-step'));
      });
    });

    document.querySelectorAll('[data-next-step], [data-prev-step]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var next = btn.getAttribute('data-next-step') || btn.getAttribute('data-prev-step');
        goToStep(next);
      });
    });

    form.addEventListener(
      'invalid',
      function (e) {
        var panel = e.target.closest('.uask-step-panel');
        if (panel && !panel.classList.contains('is-active')) {
          goToStep(panel.getAttribute('data-step-panel'), true);
          setTimeout(function () {
            if (typeof e.target.focus === 'function') {
              e.target.focus();
            }
          }, 50);
        }
      },
      true
    );

    // Step 1 AJAX Parent Theme & Child Theme Installer (Merlin/Astra Style)
    var themeMsgEl = document.getElementById('uask-theme-ajax-msg');
    function runThemeAjax(actionName, btnEl, extraData) {
      if (!btnEl) {
        return;
      }
      var origText = btnEl.textContent;
      btnEl.disabled = true;
      btnEl.textContent = 'Working...';
      if (themeMsgEl) {
        themeMsgEl.textContent = 'Installing & configuring theme files...';
        themeMsgEl.style.color = '#1d4ed8';
      }
      var fd = new FormData();
      fd.append('action', actionName);
      fd.append('nonce', cfg.nonce);
      if (extraData) {
        Object.keys(extraData).forEach(function (k) {
          fd.append(k, extraData[k]);
        });
      }
      fetch(cfg.ajaxUrl, {
        method: 'POST',
        credentials: 'same-origin',
        body: fd
      })
        .then(function (r) {
          return r.text().then(function (t) {
            try {
              return JSON.parse(t);
            } catch (e) {
              return { success: false, data: { message: 'Unexpected server response.' } };
            }
          });
        })
        .then(function (res) {
          btnEl.disabled = false;
          if (!res || !res.success) {
            btnEl.textContent = origText;
            if (themeMsgEl) {
              themeMsgEl.textContent = (res && res.data && res.data.message) ? res.data.message : 'Theme setup failed.';
              themeMsgEl.style.color = '#b91c1c';
            }
            return;
          }
          if (themeMsgEl) {
            themeMsgEl.textContent = res.data.message || 'Done!';
            themeMsgEl.style.color = '#15803d';
          }
          if (actionName === 'uask_install_theme_ajax') {
            var pBox = document.getElementById('uask-parent-theme-box');
            var pPill = document.getElementById('uask-parent-status-pill');
            if (pBox) pBox.classList.add('is-ready');
            if (pPill) {
              pPill.textContent = 'Active';
              pPill.className = 'uask-status-pill ok';
            }
            btnEl.textContent = 'Active ✓';
          } else if (actionName === 'uask_create_child_theme') {
            var cBox = document.getElementById('uask-child-theme-box');
            var cPill = document.getElementById('uask-child-status-pill');
            var pBox2 = document.getElementById('uask-parent-theme-box');
            var pPill2 = document.getElementById('uask-parent-status-pill');
            if (cBox) cBox.classList.add('is-ready');
            if (pBox2) pBox2.classList.add('is-ready');
            if (cPill) {
              cPill.textContent = 'Child Active';
              cPill.className = 'uask-status-pill ok';
            }
            if (pPill2) {
              pPill2.textContent = 'Active';
              pPill2.className = 'uask-status-pill ok';
            }
            var childCheck = document.querySelector('#uask-child-theme-box input[name="enable_child_theme"]');
            if (childCheck) {
              childCheck.checked = false;
              var childCheckLbl = childCheck.closest('label');
              if (childCheckLbl) childCheckLbl.style.display = 'none';
            }
            btnEl.textContent = 'Child Theme Active ✓';
          }
        })
        .catch(function (err) {
          btnEl.disabled = false;
          btnEl.textContent = origText;
          if (themeMsgEl) {
            themeMsgEl.textContent = 'Network error: ' + err.message;
            themeMsgEl.style.color = '#b91c1c';
          }
        });
    }

    var installThemeBtn = document.getElementById('uask-ajax-install-theme');
    var refreshThemeBtn = document.getElementById('uask-ajax-refresh-theme');
    var childThemeBtn = document.getElementById('uask-ajax-child-theme');
    if (installThemeBtn) {
      installThemeBtn.addEventListener('click', function () {
        runThemeAjax('uask_install_theme_ajax', installThemeBtn);
      });
    }
    if (refreshThemeBtn) {
      refreshThemeBtn.addEventListener('click', function () {
        if (!window.confirm('Overwrite existing AdVantage Press parent theme files with the bundled version? Any direct edits inside the parent theme folder will be replaced (use a Child Theme for custom edits).')) {
          return;
        }
        runThemeAjax('uask_install_theme_ajax', refreshThemeBtn, { force_reinstall: '1' });
      });
    }
    if (childThemeBtn) {
      childThemeBtn.addEventListener('click', function () {
        runThemeAjax('uask_create_child_theme', childThemeBtn);
      });
    }

    // 2. Identity, Domain Toggle, Email Pills & Random Author
    var domainInput = document.getElementById('uask_domain');
    var domainBadge = document.getElementById('uask-domain-badge');
    var toggleDomainBtn = document.getElementById('uask-toggle-domain');
    var domainEditBox = document.getElementById('uask-domain-edit-box');
    var siteInput = document.getElementById('uask_site_name');
    var emailInput = document.getElementById('uask_email');
    var authorInput = document.getElementById('uask_author_name');
    var langSel = document.getElementById('uask_site_language');
    var siteNameManuallyEdited = false;
    var domainDebounceTimer = null;

    if (toggleDomainBtn && domainEditBox) {
      toggleDomainBtn.addEventListener('click', function () {
        var open = domainEditBox.style.display === 'none';
        domainEditBox.style.display = open ? 'block' : 'none';
        toggleDomainBtn.textContent = open ? 'Done' : 'Change';
      });
    }

    if (domainInput) {
      domainInput.addEventListener('input', function () {
        var cleanHost = cleanHostInput(domainInput.value);
        if (domainBadge) {
          domainBadge.textContent = cleanHost || 'yourdomain.com';
        }
        clearTimeout(domainDebounceTimer);
        domainDebounceTimer = setTimeout(function () {
          if (siteInput && cleanHost && !siteNameManuallyEdited) {
            var newTitle = suggestSiteNameFromHost(cleanHost);
            siteInput.value = newTitle;
            if (authorInput && (!authorInput.value.trim() || /\bEditorial Team$/i.test(authorInput.value.trim()))) {
              authorInput.value = newTitle + ' Editorial Team';
            }
          }
          renderLiveBrandAssets();
          updateBriefSummaryBars();
        }, 250);
      });
    }

    document.querySelectorAll('.uask-email-pill').forEach(function (pill) {
      pill.addEventListener('click', function () {
        var prefix = pill.getAttribute('data-email-prefix') || 'support';
        var rawHost = cleanHostInput((domainInput && domainInput.value) ? domainInput.value : (cfg.siteHost || 'yourdomain.com'));
        if (emailInput) {
          emailInput.value = prefix + '@' + (rawHost || 'yourdomain.com');
        }
      });
    });

    var randomAuthorBtn = document.getElementById('uask-random-author-btn');
    if (authorInput) {
      authorInput.addEventListener('blur', function () {
        if (authorInput.value.trim()) {
          authorInput.value = normalizePersonName(authorInput.value);
        }
      });
    }
    if (randomAuthorBtn && authorInput) {
      randomAuthorBtn.addEventListener('click', function () {
        var lcode = langSel ? langSel.value : 'en';
        var pool = (cfg.authorPools && cfg.authorPools[lcode]) || (cfg.authorPools && cfg.authorPools.en) || ['Hamza Tariq', 'Ayesha Siddiqui', 'Usman Farooq', 'Sana Mirza'];
        var current = authorInput.value.trim();
        var candidates = pool.filter(function (n) {
          return n !== current;
        });
        var pickFrom = candidates.length ? candidates : pool;
        authorInput.value = pickFrom[Math.floor(Math.random() * pickFrom.length)];
        updateBriefSummaryBars();
      });
    }

    // 3. Niche & Multilingual Categories (Step 4)
    var nicheSel = document.getElementById('uask_niche');
    var customNicheRow = document.getElementById('uask_custom_niche_row');
    var customNicheInput = document.getElementById('uask_custom_niche');
    var catPoolEl = document.getElementById('uask-cat-pool');
    var catCountPill = document.getElementById('uask-cat-count-pill');
    var catStatusEl = document.getElementById('uask-cat-status');
    var customCatsEl = document.getElementById('uask_custom_cats');
    var subAngleEl = document.getElementById('uask_sub_angle');
    var audienceEl = document.getElementById('uask_audience');
    var countryEl = document.getElementById('uask_country');
    var authorRoleEl = document.getElementById('uask_author_role');
    var catDescJsonEl = document.getElementById('uask_cat_descriptions_json');
    var shuffleCatsBtn = document.getElementById('uask-shuffle-cats-btn');
    var audienceEdited = false;
    var countryEdited = false;

    if (audienceEl) {
      audienceEl.addEventListener('input', function () {
        audienceEdited = audienceEl.value.trim().length > 0;
      });
    }
    if (countryEl) {
      countryEl.addEventListener('input', function () {
        countryEdited = countryEl.value.trim().length > 0;
      });
    }

    function seedHash32(str) {
      var h = 2166136261;
      for (var i = 0; i < str.length; i++) {
        h ^= str.charCodeAt(i);
        h = Math.imul(h, 16777619);
      }
      return h >>> 0;
    }

    function seededShuffleArray(arr, seedStr) {
      var copy = arr.slice();
      var state = seedHash32(seedStr || 'default');
      function nextRand() {
        state = (state + 0x6D2B79F5) | 0;
        var t = Math.imul(state ^ (state >>> 15), 1 | state);
        t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
      }
      for (var i = copy.length - 1; i > 0; i--) {
        var j = Math.floor(nextRand() * (i + 1));
        var tmp = copy[i];
        copy[i] = copy[j];
        copy[j] = tmp;
      }
      return copy;
    }

    var langRegionDefaults = {
      en: 'Worldwide Top Countries (United States, United Kingdom, Canada, Australia)',
      it: 'Italy',
      de: 'Germany, Austria & Switzerland',
      fr: 'France, Canada & Francophone Readers',
      es: 'Spain & Latin America',
      pt: 'Brazil & Portugal',
      tr: 'Turkey',
      id: 'Indonesia',
      ar: 'Middle East & Arab Region',
      ur: 'Pakistan & Urdu Readers'
    };

    function updateAudienceCountryHint(nicheKey) {
      var lVal = langSel ? langSel.value : 'en';
      if (countryEl && !countryEdited) {
        countryEl.value = langRegionDefaults[lVal] || 'Worldwide Readers';
      }
      if (nicheKey) {
        var bp = (cfg.blueprints && cfg.blueprints[nicheKey]) || {};
        if (subAngleEl && bp.sub_example) {
          subAngleEl.placeholder = bp.sub_example;
        }
        if (audienceEl && !audienceEdited) {
          audienceEl.value = 'everyday readers seeking clear practical guidance';
        }
      }
    }

    function updateCategoryCounter() {
      if (!catCountPill) {
        return;
      }
      var count = getSelectedCategoryCount();
      catCountPill.textContent = count + ' selected (Pick 4–6)';
      catCountPill.className = 'uask-status-pill ' + ((count >= 4 && count <= 6) ? 'ok' : 'warn');
      if (catStatusEl && count >= 4 && count <= 6 && catStatusEl.style.color === 'rgb(185, 28, 28)') {
        catStatusEl.style.display = 'none';
      }
    }

    function formatLocalizedDescJS(lang, label, enDesc) {
      if ('en' === lang && enDesc) {
        return enDesc;
      }
      var tpl = (cfg.localizedCatDesc && cfg.localizedCatDesc[lang]) || 'Practical guides and helpful resources on %s.';
      return tpl.replace('%s', function () { return label; });
    }

    var topicDrafts = new Map();
    var activeTopics = '';
    var savedTopics = cfg.savedTopics || {};
    if (nicheSel && !nicheSel.value && savedTopics.niche && cfg.blueprints[savedTopics.niche]) {
      nicheSel.value = savedTopics.niche;
      if (customNicheInput && !customNicheInput.value) customNicheInput.value = savedTopics.topic || '';
    }

    function getCategoryMap(nicheKey) {
      var lang = langSel ? langSel.value : 'en';
      var bp = (cfg.blueprints && cfg.blueprints[nicheKey]) || {};
      var custom = nicheKey === 'custom';
      var topic = custom && customNicheInput ? customNicheInput.value.trim().replace(/\s+/g, ' ') : '';
      if (custom && !topic) return {};
      if (!custom && lang === 'en') return bp.categories || {};
      var local = (cfg.localizedCats || {})[lang] || {};
      var labels = lang === 'en' ? Object.keys(bp.categories || {}) : local[custom ? '_default' : nicheKey];
      var result = Object.create(null);
      (labels || []).forEach(function (name) {
        var label = custom ? topic + ' — ' + name : name;
        result[label] = formatLocalizedDescJS(lang, label, '');
      });
      return result;
    }

    function renderCategories(nicheKey, shuffleMode, warnText) {
      if (!catPoolEl) {
        return;
      }
      var lang = langSel ? langSel.value : 'en';
      var topic = nicheKey === 'custom' && customNicheInput ? customNicheInput.value.trim().replace(/\s+/g, ' ') : '';
      var current = JSON.stringify([lang, nicheKey, topic]);
      if (activeTopics) {
        topicDrafts.set(activeTopics, {
          names: Array.from(catPoolEl.querySelectorAll('input:checked'), function (box) { return box.value; }),
          descriptions: catDescJsonEl ? catDescJsonEl.value : '{}'
        });
      }
      activeTopics = current;
      var prior = topicDrafts.get(current);
      if (catDescJsonEl) catDescJsonEl.value = prior ? prior.descriptions : '{}';
      if (!nicheKey || !cfg.blueprints || !cfg.blueprints[nicheKey]) {
        if (customNicheRow) customNicheRow.style.display = 'none';
        catPoolEl.innerHTML = '<div class="uask-hint" style="grid-column:1 / -1;padding:12px;background:#f8fafc;border:1px dashed #cbd5e1;border-radius:8px;">Select your <strong>Primary Niche</strong> above to generate domain-unique categories and audience presets.</div>';
        updateCategoryCounter();
        return;
      }
      var bp = cfg.blueprints[nicheKey];
      if (customNicheRow) {
        customNicheRow.style.display = 'custom' === nicheKey ? 'block' : 'none';
      }
      if (subAngleEl && !subAngleEl.value && bp.sub_example) {
        subAngleEl.placeholder = bp.sub_example;
      }
      updateAudienceCountryHint(nicheKey);

      var cats = getCategoryMap(nicheKey);
      var names = Object.keys(cats);
      var pickedSet = new Set();
      var seedStr = cleanHostInput((domainInput && domainInput.value) ? domainInput.value : (cfg.siteHost || 'default')) + '|' + nicheKey + '|' + (langSel ? langSel.value : 'en');
      var shuffled = shuffleMode
        ? seededShuffleArray(names, seedStr + '|' + Math.random())
        : seededShuffleArray(names, seedStr);

      var initial = shuffled.slice(0, 5);
      if (!shuffleMode && prior) {
        initial = prior.names;
      } else if (!shuffleMode && savedTopics.language === lang && savedTopics.niche === nicheKey &&
                 (nicheKey !== 'custom' || savedTopics.topic === topic) && (savedTopics.names || []).length) {
        initial = savedTopics.names;
        if (customCatsEl && !customCatsEl.value) {
          customCatsEl.value = initial.filter(function (name) { return names.indexOf(name) < 0; }).join(', ');
        }
      }
      initial.forEach(function (n) { pickedSet.add(n); });
      if (!names.length) warnText = 'Setup incomplete. Enter a specific Custom topic and review the suggestions.';
      else if (!warnText && catStatusEl) catStatusEl.style.display = 'none';

      catPoolEl.innerHTML = '';
      names.forEach(function (cname) {
        var lbl = document.createElement('label');
        lbl.className = 'uask-cat-item';
        var cb = document.createElement('input');
        cb.type = 'checkbox';
        cb.name = 'selected_cats[]';
        cb.value = cname;
        cb.checked = pickedSet.has(cname);
        cb.addEventListener('change', function () { updateCategoryCounter(); updateStep5StaleBanner(); });
        var txt = document.createElement('div');
        txt.dir = 'auto';
        txt.innerHTML = '<strong>' + escapeHtml(cname) + '</strong><br><span style="font-size:12px;color:#475569;">' + escapeHtml(cats[cname] || '') + '</span>';
        lbl.appendChild(cb);
        lbl.appendChild(txt);
        catPoolEl.appendChild(lbl);
      });
      if (catStatusEl && warnText) {
        catStatusEl.textContent = warnText;
        catStatusEl.style.color = '#b45309';
        catStatusEl.style.display = 'block';
      }
      updateCategoryCounter();
      updateStep5StaleBanner();
    }

    if (customCatsEl) {
      customCatsEl.addEventListener('input', function () { updateCategoryCounter(); updateStep5StaleBanner(); });
    }
    if (customNicheInput) {
      var customNicheTimer = null;
      customNicheInput.addEventListener('input', function () {
        clearTimeout(customNicheTimer);
        customNicheTimer = setTimeout(function () {
          if (nicheSel && 'custom' === nicheSel.value) {
            audienceEdited = false;
            renderCategories('custom', false);
          }
        }, 250);
      });
    }

    function updateNicheRiskBadge() {
      var badgeEl = document.getElementById('uask-niche-risk-badge');
      if (!badgeEl) return;
      var txt = ((nicheSel ? nicheSel.value : '') + ' ' + (customNicheInput ? customNicheInput.value : '')).toLowerCase().trim();
      if (!txt) { badgeEl.style.display = 'none'; return; }
      badgeEl.style.display = 'block';
      if (/\b(health|medical|finance|loan|insurance|forex|crypto|apk|modded|crack|lyrics|casino|betting)\b/.test(txt)) {
        badgeEl.style.background = '#fef2f2';
        badgeEl.style.color = '#b91c1c';
        badgeEl.textContent = 'Tier 3 Risk Badge: Strict AdSense YMYL/Policy scrutiny — prohibited niches (mod APKs, cracks, gambling, lyrics) are not allowed; finance/health require verifiable expertise & disclaimers.';
      } else if (/\b(law|news|reviews|jobs|automotive|realestate|gaming|travel|business)\b/.test(txt)) {
        badgeEl.style.background = '#fffbeb';
        badgeEl.style.color = '#b45309';
        badgeEl.textContent = 'Tier 2 Badge: Standard competitive review — prioritize original first-hand tests, photos & clear disclaimers.';
      } else {
        badgeEl.style.background = '#f0fdf4';
        badgeEl.style.color = '#15803d';
        badgeEl.textContent = 'Tier 1 Badge: Strong evergreen AdSense suitability when guides show firsthand utility.';
      }
    }

    if (nicheSel) {
      nicheSel.addEventListener('change', function () {
        renderCategories(nicheSel.value, false, loadedOfflineOnce ? 'Niche changed: category list refreshed (Step 5 text was kept untouched).' : '');
        renderLiveBrandAssets();
        updateNicheRiskBadge();
      });
      if (customNicheInput) customNicheInput.addEventListener('input', updateNicheRiskBadge);
      renderCategories(nicheSel.value, false);
      updateNicheRiskBadge();
    }

    if (langSel) {
      langSel.addEventListener('change', function () {
        updateAudienceCountryHint(nicheSel ? nicheSel.value : '');
        if (nicheSel && nicheSel.value) {
          renderCategories(nicheSel.value, false, 'Language changed: categories updated (review 4–6 selections; Step 5 text was preserved).');
        }
        updateStep5StaleBanner();
      });
    }

    if (shuffleCatsBtn && nicheSel) {
      shuffleCatsBtn.addEventListener('click', function () {
        renderCategories(nicheSel.value, true);
      });
    }

    // 4. Modern Brand Studio (SVG + PNG + WP Media Upload)
    var logoIconSel = document.getElementById('uask_logo_icon');
    var logoPreviewEl = document.getElementById('uask-logo-preview');
    var paletteCustomEl = document.getElementById('uask_custom_accent');
    var useCustomAccentEl = document.getElementById('uask_use_custom_accent');
    var accentAaBadge = document.getElementById('uask-accent-aa-badge');
    var randomAaColorBtn = document.getElementById('uask-random-aa-color');
    var favB64El = document.getElementById('uask_favicon_png_b64');
    var wordB64El = document.getElementById('uask_logo_png_b64');
    var dlSvgBtn = document.getElementById('uask-dl-svg');
    var dlPngBtn = document.getElementById('uask-dl-png');
    var uploadLogoBtn = document.getElementById('uask-upload-logo-btn');
    var clearLogoBtn = document.getElementById('uask-clear-logo-btn');
    var customLogoIdEl = document.getElementById('uask_custom_logo_upload_id');
    var customLogoNote = document.getElementById('uask-custom-logo-preview');
    var currentSvgMarkup = '';

    function hexToRgb(hex) {
      var h = String(hex || '#1d4ed8').replace('#', '');
      if (3 === h.length) h = h[0] + h[0] + h[1] + h[1] + h[2] + h[2];
      if (6 !== h.length) return [29, 78, 216];
      return [parseInt(h.slice(0, 2), 16), parseInt(h.slice(2, 4), 16), parseInt(h.slice(4, 6), 16)];
    }

    function rgbToHex(r, g, b) {
      function toH(v) {
        return Math.max(0, Math.min(255, Math.round(v))).toString(16).padStart(2, '0');
      }
      return '#' + toH(r) + toH(g) + toH(b);
    }

    function contrastWhiteRatio(hex) {
      var rgb = hexToRgb(hex).map(function (v) {
        var c = v / 255;
        return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
      });
      var lum = 0.2126 * rgb[0] + 0.7152 * rgb[1] + 0.0722 * rgb[2];
      return 1.05 / (lum + 0.05);
    }

    function ensureAaAccentJS(hex) {
      var rgb = hexToRgb(hex);
      for (var i = 0; i < 32; i++) {
        var cand = rgbToHex(rgb[0], rgb[1], rgb[2]);
        if (contrastWhiteRatio(cand) >= 4.5) return cand;
        rgb[0] *= 0.9;
        rgb[1] *= 0.9;
        rgb[2] *= 0.9;
      }
      return '#1e293b';
    }

    function generateRandomAaHex() {
      var h = Math.floor(Math.random() * 360);
      var s = 64 + Math.floor(Math.random() * 22);
      var l = 28 + Math.floor(Math.random() * 12);
      var k = function (n) { return (n + h / 30) % 12; };
      var a = (s / 100) * Math.min(l / 100, 1 - l / 100);
      var f = function (n) {
        var c = (l / 100) - a * Math.max(-1, Math.min(k(n) - 3, Math.min(9 - k(n), 1)));
        return Math.round(255 * c);
      };
      return ensureAaAccentJS(rgbToHex(f(0), f(8), f(4)));
    }

    function updateStep3PreviewTheme(accentHex) {
      var step3 = form.querySelector('[data-step-panel="3"]');
      if (step3) {
        step3.style.setProperty('--uask-preview-accent', accentHex || '#1d4ed8');
        step3.classList.toggle('uask-preview-dark-skin', 'dark-newsroom' === getCheckedRadio('design_skin'));
      }
      if (!accentAaBadge) return;
      if (useCustomAccentEl && useCustomAccentEl.checked && paletteCustomEl) {
        var raw = paletteCustomEl.value;
        var ratio = contrastWhiteRatio(raw);
        var aaHex = ensureAaAccentJS(raw);
        if (ratio >= 4.5) {
          accentAaBadge.textContent = 'AA ' + ratio.toFixed(1) + ':1 ✓';
          accentAaBadge.style.color = '#15803d';
        } else {
          accentAaBadge.textContent = 'Auto-darkens to ' + aaHex + ' (AA 4.5:1)';
          accentAaBadge.style.color = '#b45309';
        }
      } else {
        accentAaBadge.textContent = 'Palette default active';
        accentAaBadge.style.color = '#64748b';
      }
    }

    function getActiveColors() {
      var pKey = getCheckedRadio('palette') || 'ocean-editorial';
      var pair = paletteColors[pKey] || ['#1d4ed8', '#0f172a'];
      var accent = (useCustomAccentEl && useCustomAccentEl.checked && paletteCustomEl && paletteCustomEl.value)
        ? ensureAaAccentJS(paletteCustomEl.value)
        : pair[0];
      updateStep3PreviewTheme(accent);
      return [accent, pair[1]];
    }

    function extractInitials(name) {
      var words = String(name || 'Site').trim().split(/[\s\-_]+/).filter(Boolean);
      if (words.length >= 2) {
        return (words[0][0] + words[1][0]).toUpperCase();
      }
      return String(name || 'SP').replace(/[^a-z0-9]/gi, '').slice(0, 2).toUpperCase() || 'SP';
    }

    function resolveIconKey(rawKey, nicheKey) {
      if (rawKey && rawKey !== 'auto') {
        return rawKey;
      }
      var nicheMap = {
        education: 'gradcap',
        technology: 'sparkles',
        health: 'heart',
        finance: 'chart',
        business: 'briefcase',
        travel: 'compass',
        lifestyle: 'home',
        gardening: 'leaf',
        news: 'news',
        food: 'utensils',
        automotive: 'car',
        'real-estate': 'home',
        gaming: 'gamepad',
        custom: 'award'
      };
      return nicheMap[nicheKey] || 'sparkles';
    }

    function buildSvgMarkup(siteTitle, styleKey, iconKey, accent, ink) {
      var gradId = 'uaskg';
      var fgColor = '#ffffff';
      var bg = '';

      if (styleKey === 'soft-duotone' || styleKey === 'modern-pill') {
        bg = '<circle cx="22" cy="22" r="20" fill="url(#' + gradId + ')"/><circle cx="22" cy="22" r="16" fill="none" stroke="#ffffff" stroke-opacity="0.24" stroke-width="1.2"/>';
      } else if (styleKey === 'editorial-frame' || styleKey === 'editorial-serif-mark') {
        bg = '<rect x="2" y="2" width="40" height="40" rx="8" fill="' + ink + '"/><rect x="5" y="5" width="34" height="34" rx="5" fill="none" stroke="' + accent + '" stroke-width="2"/>';
      } else if (styleKey === 'modern-split' || styleKey === 'geometric-split') {
        bg = '<rect x="2" y="2" width="40" height="40" rx="12" fill="' + accent + '"/><polygon points="2,30 42,12 42,42 2,42" fill="' + ink + '" opacity="0.28"/>';
      } else if (styleKey === 'shield-crest' || styleKey === 'monogram-shield') {
        bg = '<path d="M22 2L40 9v13c0 11-7.8 18.8-18 21C11.8 40.8 4 33 4 22V9L22 2z" fill="url(#' + gradId + ')"/>';
      } else if (styleKey === 'minimal-outline') {
        fgColor = accent;
        bg = '<rect x="2.5" y="2.5" width="39" height="39" rx="11" fill="#ffffff" stroke="' + accent + '" stroke-width="2.4"/>';
      } else {
        bg = '<rect x="2" y="2" width="40" height="40" rx="12" fill="url(#' + gradId + ')"/><circle cx="33" cy="11" r="6" fill="#ffffff" opacity="0.16"/>';
      }

      var iconPath = (cfg.logoIcons && cfg.logoIcons[iconKey] && cfg.logoIcons[iconKey].path) ? cfg.logoIcons[iconKey].path : '';
      var fg = '';
      if (iconPath) {
        fg = '<g transform="translate(10,10)" fill="none" stroke="' + fgColor + '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="' + iconPath + '"/></g>';
      } else {
        var font = styleKey === 'editorial-frame' ? 'Georgia,serif' : 'system-ui,sans-serif';
        fg = '<text x="22" y="27" text-anchor="middle" fill="' + fgColor + '" font-family="' + font + '" font-size="15" font-weight="800">' + escapeHtml(extractInitials(siteTitle)) + '</text>';
      }

      return '<svg xmlns="http://www.w3.org/2000/svg" width="44" height="44" viewBox="0 0 44 44" role="img" aria-hidden="true">'
        + '<defs><linearGradient id="' + gradId + '" x1="0%" y1="0%" x2="100%" y2="100%">'
        + '<stop offset="0%" stop-color="' + accent + '"/><stop offset="100%" stop-color="' + ink + '"/>'
        + '</linearGradient></defs>' + bg + fg + '</svg>';
    }

    function updateStyleCardPreviews(siteTitle, iconKey, accent, ink) {
      form.querySelectorAll('.uask-logo-style-card').forEach(function (card) {
        var radio = card.querySelector('input[type="radio"]');
        var slot = card.querySelector('.uask-mini-svg');
        if (radio && slot) {
          slot.innerHTML = buildSvgMarkup(siteTitle, radio.value, iconKey, accent, ink);
        }
      });
    }

    function renderPngExports(svgMarkup, siteTitle, ink, onDone) {
      pngRenderPending = true;
      var myToken = ++pngRenderToken;
      var img = new Image();
      var svgBlob = new Blob([svgMarkup], { type: 'image/svg+xml;charset=utf-8' });
      var url = URL.createObjectURL(svgBlob);
      img.onload = function () {
        if (myToken === pngRenderToken) {
          if (favB64El) {
            var fc = document.createElement('canvas');
            fc.width = 512;
            fc.height = 512;
            var fctx = fc.getContext('2d');
            fctx.drawImage(img, 0, 0, 512, 512);
            favB64El.value = fc.toDataURL('image/png');
          }
          if (wordB64El) {
            var lc = document.createElement('canvas');
            lc.width = 460;
            lc.height = 104;
            var lctx = lc.getContext('2d');
            var isRtl = /[\u0600-\u06FF\u0750-\u077F\u08A0-\u08FF]/.test(siteTitle);
            var fontStack = isRtl
              ? '"Noto Nastaliq Urdu","Cairo","Tahoma",system-ui,sans-serif'
              : 'system-ui,-apple-system,sans-serif';
            var fontSize = 34;
            var maxTxtWidth = 336;
            while (fontSize > 18) {
              lctx.font = 'bold ' + fontSize + 'px ' + fontStack;
              if (lctx.measureText(siteTitle).width <= maxTxtWidth) {
                break;
              }
              fontSize -= 2;
            }
            var drawTitle = siteTitle;
            while (lctx.measureText(drawTitle).width > maxTxtWidth && drawTitle.length > 8) {
              drawTitle = drawTitle.slice(0, -2) + '…';
            }
            lctx.fillStyle = ink;
            lctx.textBaseline = 'middle';
            if (isRtl) {
              lctx.drawImage(img, 368, 12, 80, 80);
              lctx.direction = 'rtl';
              lctx.textAlign = 'right';
              lctx.fillText(drawTitle, 352, 53);
            } else {
              lctx.drawImage(img, 12, 12, 80, 80);
              lctx.textAlign = 'left';
              lctx.fillText(drawTitle, 108, 53);
            }
            wordB64El.value = lc.toDataURL('image/png');
          }
          pngRenderPending = false;
        }
        URL.revokeObjectURL(url);
        if (typeof onDone === 'function') {
          onDone();
        }
      };
      img.onerror = function () {
        if (myToken === pngRenderToken) {
          pngRenderPending = false;
        }
        URL.revokeObjectURL(url);
        if (typeof onDone === 'function') {
          onDone();
        }
      };
      img.src = url;
    }

    function renderLiveBrandAssets(onDone) {
      var siteTitle = (siteInput && siteInput.value.trim()) ? siteInput.value.trim() : 'Editorial Site';
      var styleKey = getCheckedRadio('logo_style') || 'gradient-squircle';
      var iconKey = resolveIconKey(logoIconSel ? logoIconSel.value : 'auto', nicheSel ? nicheSel.value : 'technology');
      var colors = getActiveColors();
      var accent = colors[0];
      var ink = colors[1];

      currentSvgMarkup = buildSvgMarkup(siteTitle, styleKey, iconKey, accent, ink);
      var monoEl = document.getElementById('uask-icon-monogram-lbl');
      if (monoEl) {
        monoEl.textContent = extractInitials(siteTitle);
      }
      if (logoPreviewEl) {
        var rtlStyle = /[\u0600-\u06FF]/.test(siteTitle) ? 'direction:rtl;font-family:"Noto Nastaliq Urdu","Cairo","Tahoma",sans-serif;' : '';
        logoPreviewEl.innerHTML = currentSvgMarkup
          + '<span style="font-weight:800;font-size:19px;color:' + ink + ';letter-spacing:-0.02em;' + rtlStyle + '">' + escapeHtml(siteTitle) + '</span>';
      }
      updateStyleCardPreviews(siteTitle, iconKey, accent, ink);
      renderPngExports(currentSvgMarkup, siteTitle, ink, onDone);
    }

    form.querySelectorAll('input[name="logo_style"]').forEach(function (r) {
      r.addEventListener('change', function () {
        syncRadioCards('logo_style');
        renderLiveBrandAssets();
      });
    });

    if (siteInput) {
      siteInput.addEventListener('input', function () {
        siteNameManuallyEdited = siteInput.value.trim().length > 0;
        renderLiveBrandAssets();
      });
    }

    if (logoIconSel) {
      logoIconSel.addEventListener('change', function () {
        var curIcon = logoIconSel.value;
        document.querySelectorAll('.uask-icon-btn').forEach(function (btn) {
          btn.classList.toggle('is-selected', btn.getAttribute('data-icon') === curIcon);
        });
        renderLiveBrandAssets();
      });
    }

    document.querySelectorAll('.uask-icon-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var ikey = btn.getAttribute('data-icon') || 'auto';
        if (logoIconSel) {
          logoIconSel.value = ikey;
        }
        document.querySelectorAll('.uask-icon-btn').forEach(function (b) {
          b.classList.toggle('is-selected', b === btn);
        });
        renderLiveBrandAssets();
      });
    });

    if (dlSvgBtn) {
      dlSvgBtn.addEventListener('click', function () {
        var blob = new Blob([currentSvgMarkup], { type: 'image/svg+xml' });
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = 'site-logo-icon.svg';
        a.click();
      });
    }

    if (dlPngBtn) {
      dlPngBtn.addEventListener('click', function () {
        var src = (wordB64El && wordB64El.value) || (favB64El && favB64El.value);
        if (!src) {
          return;
        }
        var a = document.createElement('a');
        a.href = src;
        a.download = 'site-wordmark-hd.png';
        a.click();
      });
    }

    if (uploadLogoBtn) {
      uploadLogoBtn.addEventListener('click', function (e) {
        e.preventDefault();
        if (typeof wp === 'undefined' || !wp.media) {
          alert('WordPress Media Library script unavailable. Use SVG + PNG generator or Appearance -> Customize later.');
          return;
        }
        var frame = wp.media({
          title: 'Upload Custom / Canva Logo',
          button: { text: 'Use Uploaded Logo' },
          multiple: false,
          library: { type: 'image' }
        });
        frame.on('select', function () {
          var att = frame.state().get('selection').first().toJSON();
          if (customLogoIdEl && att && att.id) {
            customLogoIdEl.value = att.id;
            if (customLogoNote) {
              customLogoNote.innerHTML = '<strong>Custom Logo Ready:</strong> <img src="' + escapeHtml(att.url) + '" alt="" style="height:26px;vertical-align:middle;margin:0 8px;border-radius:4px;"> <span>' + escapeHtml(att.filename || 'logo') + '</span>';
              customLogoNote.style.display = 'block';
            }
            if (clearLogoBtn) {
              clearLogoBtn.style.display = 'inline';
            }
          }
        });
        frame.open();
      });
    }

    if (clearLogoBtn) {
      clearLogoBtn.addEventListener('click', function () {
        if (customLogoIdEl) {
          customLogoIdEl.value = '0';
        }
        if (customLogoNote) {
          customLogoNote.style.display = 'none';
          customLogoNote.innerHTML = '';
        }
        clearLogoBtn.style.display = 'none';
      });
    }

    // 5. Design Studio Wireframes & Randomizer
    ['design_skin', 'home_layout', 'header_style', 'footer_style', 'palette', 'starter_post_mode'].forEach(function (groupName) {
      form.querySelectorAll('input[name="' + groupName + '"]').forEach(function (radio) {
        radio.addEventListener('change', function () {
          syncRadioCards(groupName);
          if ('design_skin' === groupName) {
            updateStep3PreviewTheme(getActiveColors()[0]);
          }
          if ('palette' === groupName) {
            var pPair = paletteColors[radio.value];
            if (useCustomAccentEl) {
              useCustomAccentEl.checked = false;
            }
            if (pPair && paletteCustomEl) {
              paletteCustomEl.value = pPair[0];
            }
            renderLiveBrandAssets();
          }
        });
      });
    });

    if (useCustomAccentEl) {
      useCustomAccentEl.addEventListener('change', function () {
        renderLiveBrandAssets();
      });
    }

    if (paletteCustomEl) {
      var colorDebounceTimer = null;
      paletteCustomEl.addEventListener('input', function () {
        if (useCustomAccentEl) {
          useCustomAccentEl.checked = true;
        }
        updateStep3PreviewTheme(ensureAaAccentJS(paletteCustomEl.value));
        clearTimeout(colorDebounceTimer);
        colorDebounceTimer = setTimeout(function () {
          renderLiveBrandAssets();
        }, 180);
      });
    }

    if (randomAaColorBtn) {
      randomAaColorBtn.addEventListener('click', function () {
        var hex = generateRandomAaHex();
        if (useCustomAccentEl) useCustomAccentEl.checked = true;
        if (paletteCustomEl) paletteCustomEl.value = hex;
        renderLiveBrandAssets();
      });
    }

    var rndBtn = document.getElementById('uask-randomize-design');
    if (rndBtn) {
      rndBtn.addEventListener('click', function () {
        var skinList = ['clean-editorial', 'dark-newsroom', 'soft-minimal', 'broadsheet-print', 'modern-portal', 'compact-digest'];
        var layoutList = ['magazine', 'grid', 'list', 'hub'];
        var headerList = [
          'newsfy-topbar', 'newsfy-slim', 'saas-cta', 'coney-circle', 'broadsheet-masthead',
          'floating-pill', 'accent-strip', 'dark-nav', 'light-date', 'modern-ticker',
          'vivid-full', 'dark-masthead-bar', 'colored-band', 'insider-split', 'search-bar-split'
        ];
        var palList = Object.keys(paletteColors);
        var fontList = ['modern-sans', 'editorial-serif', 'clean-humanist', 'classic-book', 'literary-garamond', 'tech-mono-head', 'newsroom-condensed', 'calm-reading'];
        var cardList = ['elevated', 'bordered', 'minimal'];
        var ratioList = ['16 / 9', '4 / 3', '3 / 2'];
        var footList = [
          'kicker-dark', 'soledad-5col', 'split-contrast', 'editorial-white', 'warm-card',
          'dark-overlay', 'newsroom-3col', 'central-mega', 'navy-corporate', 'maktub-light',
          'charcoal-editorial', 'veen-dot-light'
        ];

        function pick(arr) {
          return arr[Math.floor(Math.random() * arr.length)];
        }

        setCheckedRadio('design_skin', pick(skinList));
        setCheckedRadio('home_layout', pick(layoutList));
        setCheckedRadio('header_style', pick(headerList));
        setCheckedRadio('footer_style', pick(footList));
        var chosenPal = pick(palList);
        setCheckedRadio('palette', chosenPal);
        var useUniqueHue = Math.random() >= 0.4;
        if (useCustomAccentEl) {
          useCustomAccentEl.checked = useUniqueHue;
        }
        if (paletteCustomEl) {
          paletteCustomEl.value = useUniqueHue ? generateRandomAaHex() : (paletteColors[chosenPal] ? paletteColors[chosenPal][0] : '#1d4ed8');
        }

        var fontEl = document.getElementById('uask_font_preset');
        var cardEl = document.getElementById('uask_card_style');
        var ratioEl = document.getElementById('uask_aspect_ratio');
        if (fontEl) fontEl.value = pick(fontList);
        if (cardEl) cardEl.value = pick(cardList);
        if (ratioEl) ratioEl.value = pick(ratioList);
        renderLiveBrandAssets();
      });
    }

    // 6. Step 5 Preview Tabs, Visual HTML Preview & Offline/AI Generation
    var toggleHtmlPreviewBtn = document.getElementById('uask-toggle-html-preview');
    var htmlVisualBox = document.getElementById('uask-html-visual-preview');
    var htmlLintMsg = document.getElementById('uask-html-lint-msg');
    var isVisualHtmlMode = false;

    function lintAndRenderActiveHtml() {
      var activeBox = form.querySelector('.uask-preview-area.is-active');
      if (!activeBox) return;
      var html = activeBox.value || '';
      var warnings = [];
      if (/<script\b|on[a-z]+\s*=/i.test(html)) {
        warnings.push('Unsafe script or inline event handler detected (will be stripped by wp_kses_post).');
      }
      var openP = (html.match(/<p[\s>]/gi) || []).length;
      var closeP = (html.match(/<\/p>/gi) || []).length;
      if (openP !== closeP) {
        warnings.push('Mismatched <p> / </p> tags (' + openP + ' opened vs ' + closeP + ' closed).');
      }
      if (htmlLintMsg) {
        htmlLintMsg.textContent = warnings.join(' ');
        htmlLintMsg.style.display = warnings.length ? 'block' : 'none';
      }
      if (htmlVisualBox && isVisualHtmlMode) {
        if (typeof DOMParser !== 'undefined') {
          var doc = new DOMParser().parseFromString(html, 'text/html');
          doc.querySelectorAll('script,iframe,object,embed,base,meta,link,style,svg,math,form').forEach(function (n) { n.remove(); });
          doc.querySelectorAll('*').forEach(function (el) {
            Array.from(el.attributes).forEach(function (attr) {
              if (/^(?:on|srcdoc|formaction)/i.test(attr.name) ||
                  (/^(?:href|src|action|xlink:href)$/i.test(attr.name) &&
                   /^(?:javascript|vbscript|data):/i.test(attr.value.replace(/[\x00-\x20]/g, '')))) {
                el.removeAttribute(attr.name);
              }
            });
          });
          htmlVisualBox.innerHTML = doc.body ? doc.body.innerHTML : '';
        } else {
          htmlVisualBox.textContent = html;
        }
      }
    }

    if (toggleHtmlPreviewBtn && htmlVisualBox) {
      toggleHtmlPreviewBtn.addEventListener('click', function () {
        isVisualHtmlMode = !isVisualHtmlMode;
        toggleHtmlPreviewBtn.textContent = isVisualHtmlMode ? 'Edit Raw HTML' : 'Visual Preview';
        htmlVisualBox.style.display = isVisualHtmlMode ? 'block' : 'none';
        form.querySelectorAll('.uask-preview-area').forEach(function (ta) {
          ta.style.display = isVisualHtmlMode ? 'none' : '';
        });
        lintAndRenderActiveHtml();
      });
    }

    form.querySelectorAll('.uask-preview-area').forEach(function (ta) {
      ta.addEventListener('input', lintAndRenderActiveHtml);
    });

    document.querySelectorAll('.uask-preview-tabs [data-preview-tab]').forEach(function (tab) {
      tab.addEventListener('click', function () {
        var key = tab.getAttribute('data-preview-tab');
        document.querySelectorAll('.uask-preview-tabs [data-preview-tab]').forEach(function (b) {
          b.classList.toggle('is-active', b === tab);
        });
        document.querySelectorAll('.uask-preview-area').forEach(function (box) {
          box.classList.toggle('is-active', box.getAttribute('data-preview-box') === key);
          box.style.display = isVisualHtmlMode ? 'none' : '';
        });
        lintAndRenderActiveHtml();
      });
    });

    var aiKeyInput = document.getElementById('uask_ai_key');
    var toggleKeyVis = document.getElementById('uask-toggle-key-vis');
    if (toggleKeyVis && aiKeyInput) {
      toggleKeyVis.addEventListener('click', function () {
        var isPass = aiKeyInput.type === 'password';
        aiKeyInput.type = isPass ? 'text' : 'password';
        toggleKeyVis.textContent = isPass ? 'Hide' : 'Show';
      });
    }

    var aiStatusEl = document.getElementById('uask-ai-status');

    function setAiStatus(text, colorHex) {
      if (!aiStatusEl) {
        return;
      }
      aiStatusEl.textContent = text;
      aiStatusEl.style.color = colorHex || '#334155';
    }

    function buildPreviewFormData(mode, selectedCats, aiKey, chunkName) {
      var fd = new FormData();
      fd.append('action', 'uask_generate_preview');
      fd.append('nonce', cfg.nonce);
      fd.append('mode', mode);
      if (chunkName) {
        fd.append('ai_chunk', chunkName);
      }
      fd.append('language', langSel ? langSel.value : 'en');
      fd.append('niche', (nicheSel && nicheSel.value) ? nicheSel.value : 'technology');
      fd.append('custom_niche', (document.getElementById('uask_custom_niche') || {}).value || '');
      fd.append('site_name', siteInput ? siteInput.value : '');
      fd.append('domain', domainInput ? domainInput.value : '');
      fd.append('email', emailInput ? emailInput.value : '');
      fd.append('sub_angle', subAngleEl ? subAngleEl.value : '');
      fd.append('audience', audienceEl ? audienceEl.value : '');
      fd.append('country', countryEl ? countryEl.value : '');
      fd.append('author_name', authorInput ? authorInput.value : '');
      fd.append('author_role', authorRoleEl ? authorRoleEl.value : 'Managing Editor');
      var entLocVal = (document.getElementById('uask_entity_location') || {}).value || '';
      fd.append('publisher_location', entLocVal);
      fd.append('entity_location', entLocVal);
      fd.append('affiliate_disclosure', (document.getElementById('uask_affiliate_disclosure') || {}).checked ? '1' : '');
      var formEl = document.getElementById('uask-wizard-form') || document;
      Array.prototype.forEach.call(formEl.querySelectorAll('[name^="trust_facts["]'), function (el) {
        if (el.type === 'checkbox' || el.type === 'radio') {
          if (el.checked) fd.append(el.name, el.value || '1');
        } else {
          fd.append(el.name, el.value || '');
        }
      });
      fd.append('research_method', (document.getElementById('uask_research_method') || document.getElementById('uask_ap_facts') || {}).value || '');
      fd.append('copy_variant', (document.getElementById('uask_copy_variant') || {}).value || '0');
      fd.append('categories_csv', selectedCats.join(','));
      fd.append('ai_provider', (document.getElementById('uask_ai_provider') || {}).value || 'groq');
      fd.append('ai_key', aiKey);
      fd.append('ai_model', (document.getElementById('uask_ai_model') || {}).value || '');
      return fd;
    }

    function applyPreviewFields(d) {
      var map = {
        uask_tagline: d.tagline,
        uask_hero_eyebrow: d.hero_eyebrow,
        uask_hero_heading: d.hero_heading,
        uask_hero_subtext: d.hero_subtext,
        uask_author_bio: d.author_bio,
        uask_preview_about: d.about_html,
        uask_preview_editorial: d.editorial_html,
        uask_preview_contact: d.contact_intro_html,
        uask_preview_disclaimer: d.disclaimer_html
      };
      Object.keys(map).forEach(function (id) {
        var el = document.getElementById(id);
        if (el && map[id]) {
          el.value = map[id];
        }
      });
      if (catDescJsonEl && d.category_descriptions && Object.keys(d.category_descriptions).length > 0) {
        catDescJsonEl.value = JSON.stringify(d.category_descriptions);
      }
      lastStep5Snapshot = getStep5Snapshot();
      updateStep5StaleBanner();
    }

    function postPreviewChunk(mode, selectedCats, aiKey, chunkName) {
      var fd = buildPreviewFormData(mode, selectedCats, aiKey, chunkName);
      return fetch(cfg.ajaxUrl, {
        method: 'POST',
        credentials: 'same-origin',
        body: fd
      }).then(function (resp) {
        return resp.text().then(function (txt) {
          try {
            return JSON.parse(txt);
          } catch (err) {
            return {
              success: false,
              data: { message: 'Server returned HTTP ' + resp.status + ' (non-JSON response). Please check host firewall/timeout.' }
            };
          }
        });
      });
    }

    function runPreviewAjax(mode) {
      var selectedCats = [];
      form.querySelectorAll('input[name="selected_cats[]"]:checked').forEach(function (cb) {
        selectedCats.push(cb.value);
      });
      if (customCatsEl && customCatsEl.value.trim()) {
        customCatsEl.value.split(/[,،]/).forEach(function (c) {
          if (c.trim()) {
            selectedCats.push(c.trim());
          }
        });
      }

      var aiProvEl = document.getElementById('uask_ai_provider');
      var s5Prov = aiProvEl ? aiProvEl.value : 'cerebras';
      var s5HasSaved = !!(cfg.savedProviders && cfg.savedProviders[s5Prov]);
      var aiKey = aiKeyInput ? aiKeyInput.value.trim() : '';
      if ('ai' === mode && !aiKey && !s5HasSaved) {
        setAiStatus('No saved API key found for ' + s5Prov + '. Paste an API key or save one in Universal Kit -> AI & Detector APIs.', '#b91c1c');
        return;
      }

      if ('offline' === mode) {
        setAiStatus('Loading structured offline blueprint variant...', '#1d4ed8');
        postPreviewChunk('offline', selectedCats, '', '').then(function (res) {
          if (!res || !res.success) {
            setAiStatus('Error: ' + ((res && res.data && res.data.message) ? res.data.message : 'Request failed.'), '#b91c1c');
            return;
          }
          applyPreviewFields(res.data || {});
          setAiStatus('Offline blueprint loaded cleanly! Review and customize below.', '#15803d');
        }).catch(function (err) {
          setAiStatus('Network error: ' + err.message, '#b91c1c');
        });
        return;
      }

      // AI mode runs in 4 tiny sequential chunks (<= 650 tokens each) to respect Groq OTPM free-tier limits.
      var chunks = [
        { key: 'meta', label: 'AI 1/4: Generating tagline, hero copy & author bio...' },
        { key: 'about', label: 'AI 2/4: Writing About Us page for your audience & region...' },
        { key: 'editorial', label: 'AI 3/4: Writing Editorial & Fact-Checking Policy...' },
        { key: 'contact_cats', label: 'AI 4/4: Writing Contact intro & category descriptions...' }
      ];
      var aiGenButton = document.getElementById('uask-ai-generate-btn');
      if (aiGenButton) aiGenButton.disabled = true;

      var pause = function (ms) {
        return new Promise(function (resolve) { setTimeout(resolve, ms); });
      };

      chunks.reduce(function (chain, ch, idx) {
        return chain.then(function () {
          setAiStatus(ch.label, '#1d4ed8');
          return postPreviewChunk('ai', selectedCats, aiKey, ch.key).then(function (res) {
            if (!res || !res.success) {
              throw new Error((res && res.data && res.data.message) ? res.data.message : ('Chunk ' + ch.key + ' failed'));
            }
            applyPreviewFields(res.data || {});
            if (idx < chunks.length - 1) {
              return pause(350);
            }
          });
        });
      }, Promise.resolve()).then(function () {
        if (aiGenButton) aiGenButton.disabled = false;
        setAiStatus('All 4 AI sections generated cleanly in small safe chunks! Review below before building.', '#15803d');
      }).catch(function (err) {
        if (aiGenButton) aiGenButton.disabled = false;
        setAiStatus('Error: ' + (err.message || 'AI request failed. Completed sections were kept; offline fallback remains safe.'), '#b91c1c');
      });
    }

    var offlineBtn = document.getElementById('uask-load-offline-btn');
    var aiGenBtn = document.getElementById('uask-ai-generate-btn');
    var s5ProvSel = document.getElementById('uask_ai_provider');
    var s5KeyBadge = document.getElementById('uask-s5-key-badge');
    function refreshS5KeyBadge() {
      var p = s5ProvSel ? s5ProvSel.value : 'cerebras';
      var has = !!(cfg.savedProviders && cfg.savedProviders[p]);
      if (s5KeyBadge) s5KeyBadge.style.display = has ? 'inline' : 'none';
      if (aiKeyInput) {
        aiKeyInput.placeholder = has ? ('Leave blank to use saved ' + p + ' key') : 'Paste API key OR save in AI & Detector APIs';
      }
    }
    if (s5ProvSel) {
      s5ProvSel.addEventListener('change', refreshS5KeyBadge);
      refreshS5KeyBadge();
    }
    if (offlineBtn) {
      offlineBtn.addEventListener('click', function () {
        runPreviewAjax('offline');
      });
    }
    if (aiGenBtn) {
      aiGenBtn.addEventListener('click', function () {
        runPreviewAjax('ai');
      });
    }

    // 7. Preset JSON Import
    var applyPresetBtn = document.getElementById('uask-apply-preset-btn');
    var presetBox = document.getElementById('uask_preset_import');
    if (applyPresetBtn && presetBox) {
      applyPresetBtn.addEventListener('click', function () {
        try {
          var parsed = JSON.parse(presetBox.value.trim());
          var d = parsed.design || parsed;
          var hdrLegacy = { 'left-inline': 'newsfy-topbar', 'centered': 'broadsheet-masthead', 'minimal': 'newsfy-slim' };
          var ftrLegacy = { 'three-col': 'kicker-dark', 'two-col': 'editorial-white', 'centered': 'veen-dot-light' };
          if (d.design_skin) setCheckedRadio('design_skin', d.design_skin);
          if (d.home_layout) setCheckedRadio('home_layout', d.home_layout);
          if (d.header_style) setCheckedRadio('header_style', hdrLegacy[d.header_style] || d.header_style);
          if (d.footer_style) setCheckedRadio('footer_style', ftrLegacy[d.footer_style] || d.footer_style);
          if (d.palette) setCheckedRadio('palette', d.palette);
          if (d.custom_accent) {
            if (useCustomAccentEl) useCustomAccentEl.checked = true;
            if (paletteCustomEl) paletteCustomEl.value = d.custom_accent;
          } else {
            if (useCustomAccentEl) useCustomAccentEl.checked = false;
            if (paletteCustomEl && d.palette && paletteColors[d.palette]) {
              paletteCustomEl.value = paletteColors[d.palette][0];
            }
          }
          if (d.font_preset && document.getElementById('uask_font_preset')) document.getElementById('uask_font_preset').value = d.font_preset;
          if (d.card_style && document.getElementById('uask_card_style')) document.getElementById('uask_card_style').value = d.card_style;
          if (d.aspect_ratio && document.getElementById('uask_aspect_ratio')) document.getElementById('uask_aspect_ratio').value = d.aspect_ratio;
          ['article_layout', 'archive_layout', 'reading_width', 'type_scale', 'card_shape', 'author_box_style', 'toc_style', 'related_style'].forEach(function (k) {
            var el = document.getElementById('uask_' + k);
            if (el && d[k]) el.value = d[k];
          });
          var stickyCb = form.querySelector('input[name="sticky_header"]');
          var taglineCb = form.querySelector('input[name="show_header_tagline"]');
          if (stickyCb && typeof d.sticky_header !== 'undefined') stickyCb.checked = !!d.sticky_header;
          if (taglineCb && typeof d.show_header_tagline !== 'undefined') taglineCb.checked = !!d.show_header_tagline;
          renderLiveBrandAssets();
          alert('Preset applied cleanly to Design Studio!');
        } catch (e) {
          alert('Invalid Preset JSON format. Please copy the full exported JSON block.');
        }
      });
    }

    // 8. Step 6 Preflight Checks + Double-Click Safe Chunked AJAX Launch
    var pubIdEl = document.getElementById('uask_adsense_pub');
    var useCf7El = document.getElementById('uask_use_cf7');
    var preflightListEl = document.getElementById('uask-preflight-list');
    var launchBoxEl = document.getElementById('uask-launch-progress-box');
    var launchBarEl = document.getElementById('uask-launch-bar');
    var launchTitleEl = document.getElementById('uask-launch-title');
    var launchStatusEl = document.getElementById('uask-launch-status');
    var launchActionsEl = document.getElementById('uask-launch-actions');
    var launchSubmitBtn = document.getElementById('uask-launch-submit-btn');
    var isLaunchRunning = false;

    function preflightChip(ok, label, note, isWarn) {
      var bg = ok ? '#f0fdf4' : (isWarn ? '#fffbeb' : '#fef2f2');
      var bd = ok ? '#bbf7d0' : (isWarn ? '#fde68a' : '#fecaca');
      var col = ok ? '#166534' : (isWarn ? '#92400e' : '#991b1b');
      var tag = ok ? 'PASS' : (isWarn ? 'CHECK' : 'FIX');
      return '<div style="padding:8px 10px;border-radius:8px;background:' + bg + ';border:1px solid ' + bd + ';color:' + col + ';">'
        + '<strong>[' + tag + '] ' + escapeHtml(label) + ':</strong> ' + escapeHtml(note) + '</div>';
    }

    function updatePreflightChecks() {
      if (!preflightListEl) return;
      var items = [];
      var skipCbChecked = false;
      form.querySelectorAll('input[name="skip_theme_install"]').forEach(function (inp) {
        if (inp.checked) skipCbChecked = true;
      });
      var themeActiveTxt = (document.getElementById('uask-parent-status-pill') || {}).textContent || '';
      var hasThemeReady = skipCbChecked || !!cfg.themeActive || /Active|Child Active/i.test(themeActiveTxt);
      var themeNote = skipCbChecked
        ? 'Custom active theme retained (External Mode)'
        : (hasThemeReady ? 'AdVantage Press ready' : 'Will install & activate in Launch Phase 1');
      items.push(preflightChip(hasThemeReady, 'Theme Engine', themeNote, true));

      var em = emailInput ? emailInput.value.trim() : '';
      var emOk = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(em) && em.indexOf('example.com') === -1;
      items.push(preflightChip(emOk, 'Public Contact Email', emOk ? em : 'Invalid contact email in Step 2', false));

      var hasNiche = !!(nicheSel && nicheSel.value);
      var catCount = getSelectedCategoryCount();
      var catsOk = hasNiche && catCount >= 4 && catCount <= 6;
      items.push(preflightChip(catsOk, 'Niche & Categories', catsOk ? (catCount + ' categories selected') : 'Select niche + 4-6 categories in Step 4', false));

      var privCb = form.querySelector('input[name="create_pages[]"][value="privacy-policy"]');
      var privOk = !!(privCb && privCb.checked);
      items.push(preflightChip(privOk, 'Privacy Policy', privOk ? 'Selected (Required for AdSense)' : 'Unticked in Step 5 — recommended to include', true));

      var rawPub = pubIdEl ? pubIdEl.value.trim() : '';
      var pubOk = '' === rawPub || /^(ca-)?pub-\d{16}$/i.test(rawPub);
      items.push(preflightChip(pubOk, 'AdSense Pub ID', '' === rawPub ? 'Blank for now (can add before applying)' : (pubOk ? 'Valid 16-digit ID' : 'Invalid: use pub- followed by 16 digits'), false));

      var cf7Checked = !!(useCf7El && useCf7El.checked);
      var cf7Ok = !cf7Checked || !!cfg.hasCf7;
      items.push(preflightChip(cf7Ok, 'Contact Form', cf7Checked ? (cfg.hasCf7 ? 'Contact Form 7 active' : 'CF7 plugin NOT installed/active!') : 'Built-in UASK form ready', false));

      var idxCb = form.querySelector('input[name="allow_search_indexing"]');
      var idxOn = !!(idxCb && idxCb.checked);
      items.push(preflightChip(
        idxOn,
        'Search Indexing',
        idxOn ? 'ON — search engines can index your pages' : 'OFF — turn ON at least 2 weeks before applying to AdSense',
        true
      ));

      preflightListEl.innerHTML = items.join('');
    }

    [pubIdEl, useCf7El, emailInput, nicheSel].forEach(function (el) {
      if (el) el.addEventListener('change', updatePreflightChecks);
    });
    if (pubIdEl) pubIdEl.addEventListener('input', updatePreflightChecks);
    form.querySelectorAll('input[name="create_pages[]"], input[name="skip_theme_install"], input[name="allow_search_indexing"]').forEach(function (cb) {
      cb.addEventListener('change', updatePreflightChecks);
    });

    function postLaunchPhase(baseFormData, phaseNum, extraFields) {
      var fd = new FormData();
      var brandOnly = {
        generated_logo_png_b64: true,
        generated_favicon_png_b64: true,
        logo_png_data: true,
        favicon_png_data: true,
        logo_svg_data: true
      };
      var pagesOnly = {
        preview_about_html: true,
        preview_editorial_html: true,
        preview_contact_html: true,
        preview_disclaimer_html: true,
        cat_descriptions_json: true
      };
      baseFormData.forEach(function (val, key) {
        if ('action' === key || '_wpnonce' === key) {
          return;
        }
        if (2 !== phaseNum && brandOnly[key]) {
          return;
        }
        if (3 !== phaseNum && pagesOnly[key]) {
          return;
        }
        fd.append(key, val);
      });
      if (extraFields && typeof extraFields === 'object') {
        Object.keys(extraFields).forEach(function (ek) {
          fd.append(ek, extraFields[ek]);
        });
      }
      fd.append('action', 'uask_launch_step');
      fd.append('nonce', cfg.nonce);
      fd.append('launch_phase', String(phaseNum));
      return fetch(cfg.ajaxUrl, {
        method: 'POST',
        credentials: 'same-origin',
        body: fd
      }).then(function (resp) {
        return resp.text().then(function (txt) {
          try {
            return JSON.parse(txt);
          } catch (err) {
            return { success: false, data: { message: 'Server returned HTTP ' + resp.status + ' while processing Phase ' + phaseNum + '.' } };
          }
        });
      });
    }

    function setLaunchProgress(pct, text, isErr) {
      if (launchBoxEl) launchBoxEl.style.display = 'block';
      if (launchBarEl) {
        launchBarEl.style.width = pct + '%';
        launchBarEl.style.background = isErr ? '#dc2626' : (pct >= 100 ? '#15803d' : '#1d4ed8');
      }
      if (launchStatusEl) {
        launchStatusEl.textContent = text;
        launchStatusEl.style.color = isErr ? '#991b1b' : (pct >= 100 ? '#166534' : '#1e3a8a');
      }
    }

    function executeChunkedLaunch() {
      var starterAiUse = document.getElementById('uask_starter_use_ai');
      var hProv = document.getElementById('uask_starter_ai_provider');
      var hKey = document.getElementById('uask_starter_ai_key');
      var hMod = document.getElementById('uask_starter_ai_model');
      if (starterAiUse && starterAiUse.checked) {
        if (hProv) hProv.value = (document.getElementById('uask_ai_provider') || {}).value || 'cerebras';
        if (hKey) hKey.value = aiKeyInput ? aiKeyInput.value.trim() : '';
        if (hMod) hMod.value = (document.getElementById('uask_ai_model') || {}).value || '';
      } else if (hKey) {
        hKey.value = '';
      }

      isLaunchRunning = true;
      var recBtnDuringLaunch = document.getElementById('uask-install-rec-plugins-btn');
      if (recBtnDuringLaunch) recBtnDuringLaunch.disabled = true;
      if (launchSubmitBtn) {
        launchSubmitBtn.disabled = true;
        launchSubmitBtn.textContent = 'Launching (Please Wait)...';
      }
      if (launchActionsEl) {
        launchActionsEl.style.display = 'none';
        launchActionsEl.innerHTML = '';
      }

      var baseFd = new FormData(form);
      var createdCatIds = {};
      setLaunchProgress(10, 'Phase 1/4: Installing/Activating theme & cleaning default WP junk...', false);

      postLaunchPhase(baseFd, 1)
        .then(function (r1) {
          if (!r1 || !r1.success) throw new Error((r1 && r1.data && r1.data.message) || 'Phase 1 failed');
          setLaunchProgress(25, r1.data.message + ' Running Phase 2/4 (Branding & Categories)...', false);
          return postLaunchPhase(baseFd, 2);
        })
        .then(function (r2) {
          if (!r2 || !r2.success) throw new Error((r2 && r2.data && r2.data.message) || 'Phase 2 failed');
          createdCatIds = r2.data.created_cat_ids || {};
          setLaunchProgress(55, r2.data.message + ' Running Phase 3/4 (Pages, Topics Menu & ads.txt)...', false);
          return postLaunchPhase(baseFd, 3, { created_cat_ids_json: JSON.stringify(createdCatIds) });
        })
        .then(function (r3) {
          if (!r3 || !r3.success) throw new Error((r3 && r3.data && r3.data.message) || 'Phase 3 failed');
          setLaunchProgress(85, r3.data.message + ' Running Phase 4/4 (Final checks & optional starter)...', false);
          return postLaunchPhase(baseFd, 4, { created_cat_ids_json: JSON.stringify(createdCatIds) });
        })
        .then(function (r4) {
          if (!r4 || !r4.success) throw new Error((r4 && r4.data && r4.data.message) || 'Phase 4 failed');
          var d = r4.data || {};
          var starter = d.starter || {};
                var starterMsg = starter.warning || starter.message || "";
                var probeMsg = (d.ads_probe && d.ads_probe.message) ? ' | ' + d.ads_probe.message : '';
          var finishLaunchUI = function (pluginNote) {
            setLaunchProgress(100, 'Core setup finished. ' + starterMsg + probeMsg + (pluginNote ? ' | ' + pluginNote : ''), !!starter.warning);
            if (launchTitleEl) launchTitleEl.textContent = starter.warning ? 'Setup finished — review starter' : 'Setup finished — review your site';
            if (launchSubmitBtn) launchSubmitBtn.textContent = 'Launched ✓';
            if (launchActionsEl) {
              launchActionsEl.style.display = 'flex';
              launchActionsEl.innerHTML = '<a class="uask-btn uask-btn-primary" href="' + escapeHtml(d.audit_url || 'admin.php?page=uask-audit') + '">Open Readiness Audit &rarr;</a>'
                + '<a class="uask-btn uask-btn-outline" href="' + escapeHtml(d.home_url || '/') + '" target="_blank" rel="noopener">Preview Live Website</a>'
                + '<a class="uask-btn uask-btn-secondary" href="' + escapeHtml(d.new_post_url || 'post-new.php') + '">Write First Article</a>';
            }
            isLaunchRunning = false;
            var recBtnDone = document.getElementById('uask-install-rec-plugins-btn');
            if (recBtnDone && !isPluginInstallRunning) recBtnDone.disabled = false;
          };

          if (hasPendingRecPlugins()) {
            setLaunchProgress(92, 'Core Site Ready! Installing selected companion plugins...', false);
            installSelectedPluginsSeq(function (res) {
              var note = res.okCount > 0 ? (res.okCount + ' companion plugin(s) active') : '';
              if (res.errors.length > 0) {
                note += (note ? ' · ' : '') + 'Plugin note: ' + res.errors[0];
              }
              finishLaunchUI(note);
            });
          } else {
            finishLaunchUI('');
          }
        })
        .catch(function (err) {
          setLaunchProgress(100, 'Launch halted: ' + err.message, true);
          isLaunchRunning = false;
          if (launchSubmitBtn) {
            launchSubmitBtn.disabled = false;
            launchSubmitBtn.textContent = 'Retry Launch Website';
          }
          var recBtnErr = document.getElementById('uask-install-rec-plugins-btn');
          if (recBtnErr) recBtnErr.disabled = false;
        });
    }

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (isLaunchRunning || isPluginInstallRunning) {
        return;
      }
      if (!validateStepFields(1)) {
        goToStep(1, true);
        return;
      }
      if (!validateStepFields(4)) {
        goToStep(4, true);
        return;
      }
      if (pubIdEl && pubIdEl.value.trim() && !/^(ca-)?pub-\d{16}$/i.test(pubIdEl.value.trim())) {
        updatePreflightChecks();
        alert('Invalid AdSense Publisher ID format. Please enter pub- followed by 16 digits (e.g. pub-1234567890123456) or leave blank for now.');
        pubIdEl.focus();
        return;
      }
      if (useCf7El && useCf7El.checked && !cfg.hasCf7) {
        updatePreflightChecks();
        alert('Contact Form 7 plugin is not installed/active on this site. Please uncheck "Use Contact Form 7" to use the built-in contact form cleanly.');
        useCf7El.focus();
        return;
      }

      if (pngRenderPending) {
        renderLiveBrandAssets(executeChunkedLaunch);
      } else {
        executeChunkedLaunch();
      }
    });

    function getPendingRecCheckboxes() {
      var list = [];
      form.querySelectorAll('.uask-rec-plugin-cb').forEach(function (cb) {
        if (cb.checked && '1' !== cb.getAttribute('data-active') && !cb.disabled) {
          list.push(cb);
        }
      });
      return list;
    }

    function hasPendingRecPlugins() {
      return getPendingRecCheckboxes().length > 0;
    }

    function setRecBadge(slug, text, bg, col) {
      var b = document.querySelector('[data-rec-badge="' + slug + '"]');
      if (!b) return;
      b.textContent = text;
      b.style.background = bg;
      b.style.color = col;
    }

    var isPluginInstallRunning = false;

    function installSelectedPluginsSeq(onDone) {
      if (isPluginInstallRunning) {
        if (typeof onDone === 'function') onDone({ okCount: 0, errors: [] });
        return;
      }
      var queue = getPendingRecCheckboxes();
      var btn = document.getElementById('uask-install-rec-plugins-btn');
      var stEl = document.getElementById('uask-rec-plugins-status');
      if (!queue.length) {
        if (stEl) {
          stEl.style.color = '#166534';
          stEl.textContent = 'All selected companion plugins are already active.';
        }
        if (typeof onDone === 'function') onDone({ okCount: 0, errors: [] });
        return;
      }

      isPluginInstallRunning = true;
      if (btn) {
        btn.disabled = true;
        btn.textContent = 'Installing Plugins...';
      }
      var idx = 0;
      var okCount = 0;
      var errors = [];

      function nextOne() {
        if (idx >= queue.length) {
          isPluginInstallRunning = false;
          if (btn) {
            btn.disabled = false;
            btn.textContent = 'Install & Activate Selected Plugins';
          }
          if (stEl) {
            stEl.style.color = errors.length ? '#b45309' : '#166534';
            stEl.textContent = errors.length
              ? (okCount + ' plugin(s) activated. Note: ' + errors.join(' | '))
              : (okCount + ' plugin(s) installed & activated cleanly!');
          }
          if (typeof onDone === 'function') onDone({ okCount: okCount, errors: errors });
          return;
        }
        var cb = queue[idx++];
        var slug = cb.getAttribute('data-slug') || '';
        var name = cb.getAttribute('data-name') || slug;
        setRecBadge(slug, 'Installing...', '#dbeafe', '#1d4ed8');
        if (stEl) {
          stEl.style.color = '#1e3a8a';
          stEl.textContent = 'Installing ' + name + ' (' + idx + '/' + queue.length + ')...';
        }
        var pfd = new FormData();
        pfd.append('action', 'uask_install_rec_plugin');
        pfd.append('nonce', cfg.nonce);
        pfd.append('slug', slug);
        fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: pfd })
          .then(function (r) { return r.json(); })
          .then(function (j) {
            if (j && j.success) {
              okCount++;
              cb.setAttribute('data-active', '1');
              cb.disabled = true;
              setRecBadge(slug, 'Active \u2713', '#dcfce7', '#166534');
            } else {
              var msg = (j && j.data && j.data.message) ? j.data.message : (name + ' install failed');
              errors.push(msg);
              setRecBadge(slug, 'Skipped / Retry', '#fef2f2', '#b91c1c');
            }
            nextOne();
          })
          .catch(function (err) {
            errors.push(name + ': ' + err.message);
            setRecBadge(slug, 'Network Error', '#fef2f2', '#b91c1c');
            nextOne();
          });
      }
      nextOne();
    }

    var installRecBtn = document.getElementById('uask-install-rec-plugins-btn');
    if (installRecBtn) {
      installRecBtn.addEventListener('click', function () {
        if (isLaunchRunning || isPluginInstallRunning) return;
        installSelectedPluginsSeq();
      });
    }

    function updateBriefSummaryBars() {
      var sTxt = (siteInput && siteInput.value.trim()) || 'New Site';
      var nTxt = 'Niche pending';
      if (nicheSel && nicheSel.value) {
        nTxt = ('custom' === nicheSel.value && customNicheInput && customNicheInput.value.trim())
          ? customNicheInput.value.trim()
          : (nicheSel.options[nicheSel.selectedIndex] ? nicheSel.options[nicheSel.selectedIndex].text : nicheSel.value);
      }
      var lTxt = (langSel && langSel.options && langSel.selectedIndex >= 0) ? langSel.options[langSel.selectedIndex].text : 'English';
      var aTxt = (authorInput && authorInput.value.trim()) || (sTxt + ' Editorial Team');
      var line = sTxt + ' \u00B7 ' + nTxt + ' \u00B7 ' + lTxt + ' \u00B7 ' + aTxt;
      document.querySelectorAll('[data-brief-summary="all"]').forEach(function (el) {
        el.textContent = line;
      });
    }

    [siteInput, nicheSel, customNicheInput, langSel, authorInput].forEach(function (el) {
      if (el) {
        el.addEventListener('change', updateBriefSummaryBars);
        el.addEventListener('input', updateBriefSummaryBars);
      }
    });
    updateBriefSummaryBars();

    // Groq Autopilot (identity -> pages + categories -> optional launch)
    (function initAutopilot() {
      var apBtn = document.getElementById('uask-autopilot-btn');
      if (!apBtn) {
        return;
      }
      var apStatus = document.getElementById('uask-autopilot-status');
      var apProv = document.getElementById('uask_ap_provider');
      var apKey = document.getElementById('uask_ap_key');
      var apFacts = document.getElementById('uask_ap_facts');
      var apHubUrl = document.getElementById('uask_ap_hub_url');
      var apHubSecret = document.getElementById('uask_ap_hub_secret');
      var apLaunch = document.getElementById('uask_ap_launch');
      var apKeyBadge = document.getElementById('uask-ap-key-badge');
      var apDoneActions = document.getElementById('uask-ap-done-actions');

      function hasSavedKey(provider) {
        return !!(cfg.savedProviders && cfg.savedProviders[provider]);
      }

      function refreshApKeyBadge() {
        var prov = apProv ? apProv.value : 'cerebras';
        var hasSaved = hasSavedKey(prov);
        if (apKeyBadge) {
          apKeyBadge.style.display = hasSaved ? 'inline' : 'none';
        }
        if (apKey) {
          apKey.placeholder = hasSaved
            ? 'Leave blank to use saved ' + prov + ' key from AI & Detector APIs'
            : 'Paste key OR save in Universal Kit -> AI & Detector APIs';
        }
        var s5Prov = document.getElementById('uask_ai_provider');
        if (s5Prov && prov && Array.prototype.some.call(s5Prov.options, function (o) { return o.value === prov; })) {
          s5Prov.value = prov;
        }
      }

      if (apProv) {
        apProv.addEventListener('change', refreshApKeyBadge);
        refreshApKeyBadge();
      }

      function say(msg, color) {
        if (apStatus) {
          apStatus.textContent = msg;
          apStatus.style.color = color || '#334155';
        }
      }

      function fire(el, type) {
        if (el) {
          el.dispatchEvent(new Event(type, { bubbles: true }));
        }
      }

      function setVal(id, val) {
        var el = document.getElementById(id);
        if (el && val) {
          el.value = val;
          fire(el, 'input');
        }
      }

      function post(action, data) {
        var fd = new FormData();
        fd.append('action', action);
        fd.append('nonce', cfg.nonce);
        Object.keys(data).forEach(function (k) {
          fd.append(k, data[k] === undefined || data[k] === null ? '' : data[k]);
        });
        return fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd }).then(function (resp) {
          return resp.text().then(function (txt) {
            try {
              return JSON.parse(txt);
            } catch (e) {
              return { success: false, data: { message: 'Server returned HTTP ' + resp.status + ' (non-JSON).' } };
            }
          });
        }).then(function (res) {
          if (!res || !res.success) {
            throw new Error((res && res.data && res.data.message) ? res.data.message : 'Request failed');
          }
          return res.data;
        });
      }

      function applyIdentity(id) {
        setVal('uask_site_name', id.site_name);
        if (authorInput && id.author_name) {
          authorInput.value = normalizePersonName(id.author_name);
        }
        if (nicheSel && id.niche) {
          nicheSel.value = id.niche;
          if ('custom' === id.niche) {
            setVal('uask_custom_niche', id.custom_niche);
          }
          fire(nicheSel, 'change');
        }
        if (subAngleEl && id.sub_angle && !subAngleEl.value.trim()) {
          subAngleEl.value = id.sub_angle;
        }
        if (audienceEl && id.audience) {
          audienceEl.value = id.audience;
        }
        if (countryEl && id.country) {
          countryEl.value = id.country;
        }
        if (authorRoleEl && id.author_role) {
          authorRoleEl.value = id.author_role;
        }
        setVal('uask_tagline', id.slogan);
        setVal('uask_hero_eyebrow', id.hero_eyebrow);
        setVal('uask_hero_heading', id.hero_heading);
        setVal('uask_hero_subtext', id.hero_subtext);
        setVal('uask_author_bio', id.author_bio);

        // Preserve user's chosen skin/layout/font/cards; apply only explicit Autopilot suggestions.
        if (id.palette) {
          setCheckedRadio('palette', id.palette);
        }
        if (id.accent && paletteCustomEl) {
          if (useCustomAccentEl) {
            useCustomAccentEl.checked = true;
          }
          paletteCustomEl.value = id.accent;
        }
        if (id.header_style) {
          setCheckedRadio('header_style', id.header_style);
        }
        if (id.footer_style) {
          setCheckedRadio('footer_style', id.footer_style);
        }
        if (id.logo_style) {
          setCheckedRadio('logo_style', id.logo_style);
        }
        if (logoIconSel && id.logo_icon) {
          var has = Array.prototype.some.call(logoIconSel.options, function (o) {
            return o.value === id.logo_icon;
          });
          logoIconSel.value = has ? id.logo_icon : 'auto';
        }
        updateBriefSummaryBars();
        renderLiveBrandAssets();
      }

      function applyPages(d) {
      var labels = Array.from(catPoolEl.querySelectorAll('input'), function (box) { return box.value; });
      if (JSON.stringify(labels) !== JSON.stringify(d.category_labels)) {
        throw new Error('The language or category list changed. Review Step 4 and retry.');
      }
        setVal('uask_preview_about', d.about_html);
        setVal('uask_preview_editorial', d.editorial_html);
        setVal('uask_preview_contact', d.contact_intro_html);
        setVal('uask_preview_disclaimer', d.disclaimer_html);
        var boxes = form.querySelectorAll('input[name="selected_cats[]"]');
        var wanted = {};
        (d.category_indexes || []).forEach(function (i) {
          wanted[i] = true;
        });
        var map = {};
        boxes.forEach(function (cb, i) {
          cb.checked = !!wanted[i];
          if (wanted[i] && d.category_descriptions && d.category_descriptions[String(i)]) {
            map[cb.value] = d.category_descriptions[String(i)];
          }
        });
        if (catDescJsonEl) {
          catDescJsonEl.value = JSON.stringify(map);
        }
      updateCategoryCounter();
        loadedOfflineOnce = true;
        lastStep5Snapshot = getStep5Snapshot();
        updateStep5StaleBanner();
      }

      function base() {
        var rawAuthor = authorInput ? authorInput.value.trim() : '';
        var passAuthor = (rawAuthor && !/\bEditorial\s*(Team|Desk)\b/i.test(rawAuthor)) ? rawAuthor : '';
        return {
          domain: domainInput ? domainInput.value.trim() : '',
          email: emailInput ? emailInput.value.trim() : '',
          language: langSel ? langSel.value : 'en',
          niche: (nicheSel && nicheSel.value) ? nicheSel.value : 'auto',
          custom_niche: customNicheInput ? customNicheInput.value.trim() : '',
          facts: apFacts ? apFacts.value.trim() : '',
          author_name: passAuthor,
          ai_provider: apProv ? apProv.value : '',
          ai_key: apKey ? apKey.value.trim() : '',
          hub_url: apHubUrl ? apHubUrl.value.trim() : '',
          hub_secret: apHubSecret ? apHubSecret.value.trim() : ''
        };
      }

      function runPages(b, id) {
        var baseArgs = Object.assign({}, b, {
          niche: id.niche,
          custom_niche: id.custom_niche,
          site_name: id.site_name,
          sub_angle: id.sub_angle,
          audience: id.audience,
          country: id.country,
          author_name: id.author_name,
          author_role: id.author_role,
          attempt: 1,
          prev_similarity: 0,
          prev_with: ''
        });
        return post('uask_autopilot_pages', Object.assign({}, baseArgs, { part: 'about' })).then(function (ab) {
          say('3/3 Writing Editorial Policy, Contact & Categories...', '#1d4ed8');
          return post('uask_autopilot_pages', Object.assign({}, baseArgs, {
            part: 'editorial_cats',
            about_html: ab.about_html || ''
          }));
        });
      }

      apBtn.addEventListener('click', function () {
        var b = base();
        if (!b.ai_key && !hasSavedKey(b.ai_provider)) {
          say('No saved API key found for ' + (b.ai_provider || 'selected provider') + '. Paste an API key above or save one in Universal Kit -> AI & Detector APIs.', '#b91c1c');
          if (apKey) apKey.focus();
          return;
        }
        if (apDoneActions) {
          apDoneActions.style.display = 'none';
        }
        apBtn.disabled = true;
        say('1/3 Creating brand identity (name, slogan, palette, icons)...', '#1d4ed8');
        var identity = null;
        post('uask_autopilot_identity', b).then(function (id) {
          identity = id;
          applyIdentity(id);
          if (aiKeyInput && b.ai_key) {
            aiKeyInput.value = b.ai_key;
          }
          say('2/3 Writing About Us page in compact safe chunk...', '#1d4ed8');
          return runPages(b, id);
        }).then(function (d) {
          applyPages(d);
          var sim = d.similarity || {};
          var simPct = Math.round((sim.max || 0) * 100);
          var msg = 'Autopilot Complete! ' + identity.site_name + ' | "' + identity.slogan + '" | Similarity: ' + simPct + '%';
          if (!sim.ok) {
            msg += ' (Notice: Over 30% baseline similarity, feel free to inspect/tweak copy in Step 5)';
          }
          say(msg, sim.ok ? '#15803d' : '#b45309');
          apBtn.disabled = false;
          if (apDoneActions) {
            apDoneActions.style.display = 'flex';
          }
          if (apLaunch && apLaunch.checked) {
            var pill = document.getElementById('uask-parent-status-pill');
            var skipCb = form.querySelector('input[name="skip_theme_install"]');
            var themeReady = (pill && pill.classList.contains('ok')) || (skipCb && skipCb.checked);
            if (!themeReady) {
              say('Theme is not active yet. Please activate AdVantage Press (or enable External Theme Mode) first, then launch.', '#b91c1c');
              return;
            }
            if (!form.checkValidity()) {
              say('Required form fields are missing. Please review highlighted fields before launching.', '#b91c1c');
              return;
            }
            goToStep(6);
            if (launchSubmitBtn) {
              launchSubmitBtn.click();
            }
          }
        }).catch(function (err) {
          say('Autopilot Error: ' + (err.message || 'Unknown error'), '#b91c1c');
          apBtn.disabled = false;
        });
      });
    })();

    /* P4 Site Knowledge Profile bindings: specializations, independent region/currency/units, brand alternatives */
    (function () {
      var nicheEl = document.getElementById('uask_niche');
      var specEl = document.getElementById('uask_specialization_id');
      var regEl = document.getElementById('uask_target_regions');
      var curEl = document.getElementById('uask_currency');
      var unitEl = document.getElementById('uask_units');
      var ctryEl = document.getElementById('uask_country');
      var siteEl = document.getElementById('uask_site_name');
      var shortEl = document.getElementById('uask_short_title');
      var tagEl = document.getElementById('uask_tagline');

      function filterSpecs() {
        if (!specEl || !nicheEl) return;
        var n = nicheEl.value || '';
        Array.prototype.forEach.call(specEl.options, function (opt) {
          if (!opt.value) return;
          var ok = !n || opt.getAttribute('data-niche') === n;
          opt.hidden = !ok;
          opt.disabled = !ok;
        });
        if (specEl.selectedOptions && specEl.selectedOptions[0] && specEl.selectedOptions[0].disabled) {
          specEl.value = '';
        }
      }
      if (nicheEl && specEl) {
        nicheEl.addEventListener('change', filterSpecs);
        filterSpecs();
      }
      if (regEl) {
        regEl.addEventListener('change', function () {
          var opt = regEl.options[regEl.selectedIndex];
          if (!opt) return;
          if (curEl && opt.getAttribute('data-currency')) { curEl.value = opt.getAttribute('data-currency'); }
          if (unitEl && opt.getAttribute('data-units')) { unitEl.value = opt.getAttribute('data-units'); }
          if (ctryEl && !ctryEl.value.trim()) { ctryEl.value = opt.textContent.trim(); }
        });
      }
      Array.prototype.forEach.call(document.querySelectorAll('.uask-apply-brand-alt'), function (btn) {
        btn.addEventListener('click', function () {
          if (siteEl && btn.getAttribute('data-title')) { siteEl.value = btn.getAttribute('data-title'); }
          if (shortEl && btn.getAttribute('data-short')) { shortEl.value = btn.getAttribute('data-short'); }
          if (tagEl && btn.getAttribute('data-tagline')) { tagEl.value = btn.getAttribute('data-tagline'); }
          if (typeof renderLiveBrandAssets === 'function') { renderLiveBrandAssets(); }
        });
      });
    })();

    updatePreflightChecks();
    renderLiveBrandAssets();
  });
})();
