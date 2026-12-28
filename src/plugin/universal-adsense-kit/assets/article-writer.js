(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    if (typeof UASKWriter === 'undefined') {
      return;
    }

    var titleEl = document.getElementById('uask-aw-title');
    if (!titleEl) {
      return;
    }

    var cfg = UASKWriter;
    var kwEl = document.getElementById('uask-aw-keyword');
    var targetYearEl = document.getElementById('uask-aw-target-year');
    var secKwEl = document.getElementById('uask-aw-sec-keywords');
    var secKwCntEl = document.getElementById('uask-aw-sec-kw-count');
    var autoFaqsEl = document.getElementById('uask-aw-auto-faqs');
    var incTocEl = document.getElementById('uask-aw-include-toc');
    var cleanEmBtn = document.getElementById('uask-aw-clean-em-btn');
    var tocBtn = document.getElementById('uask-aw-toc-btn');
    var extUrlEl = document.getElementById('uask-aw-ext-urls');
    var slugEl = document.getElementById('uask-aw-slug');
    var imgAltEl = document.getElementById('uask-aw-img-alt');
    var resumeBtn = document.getElementById('uask-aw-resume-btn');
    var localEl = document.getElementById('uask-aw-local');
    var titleLenEl = document.getElementById('uask-aw-title-len');
    var descLenEl = document.getElementById('uask-aw-desc-len');
    var seoAuditEl = document.getElementById('uask-aw-seo-audit');
    var catSel = document.getElementById('uask-aw-cat');
    var lenSel = document.getElementById('uask-aw-length');
    var factsEl = document.getElementById('uask-aw-owner-facts');
    var factsCntEl = document.getElementById('uask-aw-facts-count');
    var realQEl = document.getElementById('uask-aw-real-questions');
    var intentPill = document.getElementById('uask-aw-intent-pill');
    var reviewBox = document.getElementById('uask-aw-review-box');
    var needsEdEl = document.getElementById('uask-aw-needs-editor');
    var imgSlotsEl = document.getElementById('uask-aw-image-slots');
    var checkRepEl = document.getElementById('uask-aw-check-report');
    var checkBtn = document.getElementById('uask-aw-check-btn');
    var pubLockMsg = document.getElementById('uask-aw-pub-lock-msg');
    var provSel = document.getElementById('uask-aw-provider');
    var keyEl = document.getElementById('uask-aw-key');
    var langSel = document.getElementById('uask-aw-lang');
    var angleEl = document.getElementById('uask-aw-angle');

    var progWrap = document.getElementById('uask-aw-progress-wrap');
    var progText = document.getElementById('uask-aw-progress-text');
    var progPct = document.getElementById('uask-aw-progress-pct');
    var progBar = document.getElementById('uask-aw-progress-bar');

    var excerptEl = document.getElementById('uask-aw-excerpt');
    var outEl = document.getElementById('uask-aw-output');
    var statsEl = document.getElementById('uask-aw-stats');
    var stickyMsg = document.getElementById('uask-aw-sticky-msg');

    var genBtn = document.getElementById('uask-aw-generate-btn');
    var copyBtn = document.getElementById('uask-aw-copy-btn');
    var draftBtn = document.getElementById('uask-aw-draft-btn');
    var scanBtn = document.getElementById('uask-aw-scan-btn');
    var pubBtn = document.getElementById('uask-aw-publish-btn');

    function setProgress(pct, msg, color) {
      if (progWrap) progWrap.style.display = 'block';
      if (progBar) {
        progBar.style.width = pct + '%';
        progBar.style.background = color || '#1d4ed8';
      }
      if (progPct) progPct.textContent = Math.round(pct) + '%';
      if (progText) progText.textContent = msg;
      if (stickyMsg) stickyMsg.textContent = msg + ' (' + Math.round(pct) + '%)';
    }

    function slugify(s) {
      return String(s || '').toLowerCase().replace(/[^a-z0-9\s-]/g, '').trim().replace(/\s+/g, '-').slice(0, 68);
    }

    function escapeHtml(s) {
      return String(s || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
    }

    function parseLines(raw, minLen) {
      return String(raw || '').split(/[\r\n]+/).map(function (line) {
        return line.trim().replace(/^(?:\d+[.)](?!\d)\s*|[-*•]+\s*)/, '').trim();
      }).filter(function (line) { return Array.from(line).length >= minLen; });
    }

    function parseKeywords50(raw) {
      var seen = new Set();
      var out = [];
      String(raw || '').split(/[\r\n,;|]+/).forEach(function (part) {
        var clean = part.replace(/\s+/g, ' ').trim();
        if (clean.length < 2) return;
        var k = clean.toLowerCase();
        if (seen.has(k) || out.length >= 50) return;
        seen.add(k);
        out.push(clean);
      });
      return out;
    }

    function updateSecKwCounter() {
      if (!secKwEl || !secKwCntEl) return;
      var kws = parseKeywords50(secKwEl.value);
      secKwCntEl.textContent = kws.length + ' / 50 secondary keywords';
      secKwCntEl.style.color = kws.length > 0 ? '#15803d' : '#64748b';
    }

    function buildTocHtml(rawHtml, langCode) {
      var html = String(rawHtml || '').replace(/<nav\b[^>]*class=["'][^"']*uask-toc[^"']*["'][^>]*>[\s\S]*?<\/nav>\s*/gi, '');
      var titles = {
        en: 'Table of Contents', ur: 'مضامین کی فہرست', ar: 'جدول المحتويات',
        es: 'Tabla de contenidos', fr: 'Table des matières', de: 'Inhaltsverzeichnis',
        it: 'Indice dei contenuti', pt: 'Índice', tr: 'İçindekiler', id: 'Daftar Isi'
      };
      var label = titles[langCode] || 'Table of Contents';
      var used = {};
      var items = [];
      var idx = 0;
      var updated = html.replace(/<(h[23])(\b[^>]*)>([\s\S]*?)<\/\1>/gi, function (m, tag, attrs, inner) {
        var text = inner.replace(/<[^>]*>/g, '').replace(/\s+/g, ' ').trim();
        if (!text) return m;
        idx++;
        var idMatch = attrs.match(/\bid=["']([^"']+)["']/i);
        var id = idMatch ? idMatch[1] : (slugify(text) || ('section-' + idx));
        if (!idMatch) {
          var base = id, n = 2;
          while (used[id]) { id = base + '-' + n; n++; }
          attrs += ' id="' + escapeHtml(id) + '"';
        }
        used[id] = true;
        items.push({ level: tag.toLowerCase() === 'h3' ? 3 : 2, id: id, text: text });
        return '<' + tag + attrs + '>' + inner + '</' + tag + '>';
      });
      if (items.length < 2) return updated;
      var lis = items.map(function (it) {
        return '<li' + (it.level === 3 ? ' class="uask-toc-sub"' : '') + '><a href="#' + escapeHtml(it.id) + '">' + escapeHtml(it.text) + '</a></li>';
      }).join('');
      var toc = '<nav class="uask-toc" aria-label="' + escapeHtml(label) + '" style="background:#f8fafc;border:1px solid #cbd5e1;border-radius:8px;padding:14px 18px;margin:18px 0;">'
        + '<p class="uask-toc-title" style="margin:0 0 8px;font-weight:700;">' + escapeHtml(label) + '</p>'
        + '<ul style="margin:0;padding-inline-start:20px;line-height:1.65;">' + lis + '</ul></nav>';
      var pos = updated.search(/<h2\b/i);
      return pos !== -1 ? (updated.slice(0, pos) + toc + '\n\n' + updated.slice(pos)) : (toc + '\n\n' + updated);
    }

    function parseOwnerFacts(raw) {
      var seen = new Set();
      return parseLines(raw, 3).filter(function (line) {
        var words = line.toLowerCase().match(/[\p{L}\p{N}][\p{L}\p{M}\p{N}]*/gu) || [];
        var key = words.join(' ');
        if (new Set(words).size < 3 || (key.match(/[\p{L}\p{N}]/gu) || []).length < 10 ||
            !/\p{L}[\p{L}\p{M}]+/u.test(key) || words.every(function (w) {
              return /^(abc|def|ghi|test|dummy|lorem|ipsum|placeholder|sample|fact|\d+)$/.test(w);
            }) || seen.has(key)) return false;
        seen.add(key);
        return true;
      });
    }

    function countPlaceholders(rawHtml) {
      var combined = [
        titleEl ? titleEl.value : '',
        excerptEl ? excerptEl.value : '',
        String(rawHtml || '').replace(/<[^>]*>/g, ' ')
      ].join('\n');
      var m = combined.match(/\[(?:VERIFY|ADD YOUR OWN)\b[^\]]*\]/gi);
      return m ? m.length : 0;
    }

    function updateFactsCounter() {
      if (!factsEl || !factsCntEl) return;
      var cnt = parseOwnerFacts(factsEl.value, 3).length;
      if (cnt >= 3) {
        factsCntEl.textContent = cnt + ' / 3+ observations entered \u2713';
        factsCntEl.style.color = '#15803d';
      } else {
        factsCntEl.textContent = cnt + ' / 3 facts entered (minimum 3 real facts required)';
        factsCntEl.style.color = '#b45309';
      }
    }

    function updatePublishLock(phCount) {
      if (!pubBtn) return;
      if (phCount > 0) {
        pubBtn.disabled = true;
        pubBtn.style.opacity = '0.55';
        pubBtn.style.cursor = 'not-allowed';
        pubBtn.textContent = '\uD83D\uDD12 Publish Locked (' + phCount + ')';
        if (pubLockMsg) {
          pubLockMsg.textContent = 'Publish locked: ' + phCount + ' [VERIFY] / [ADD YOUR OWN] placeholder(s) remaining \u2014 Save Draft & fill them first.';
        }
      } else {
        pubBtn.disabled = !!busy || !!published;
        pubBtn.style.opacity = '1';
        pubBtn.style.cursor = 'pointer';
        pubBtn.textContent = published ? 'Published' : '\uD83D\uDE80 Publish Post';
        if (pubLockMsg) pubLockMsg.textContent = '';
      }
    }

    function updateStats() {
      var raw = outEl ? outEl.value : '';
      var plain = raw.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim();
      var wordsArr = plain ? plain.split(/\s+/) : [];
      var words = wordsArr.length;
      var heads = (raw.match(/<h[23]\b/gi) || []).length;
      var h1s = (raw.match(/<h1\b/gi) || []).length;
      var h2s = (raw.match(/<h2\b/gi) || []).length;
      var phCount = countPlaceholders(raw);
      if (statsEl) {
        statsEl.textContent = words + ' words \u00B7 ' + heads + ' H2/H3 \u00B7 ' + phCount + ' placeholders';
      }
      updatePublishLock(phCount);
      if (reviewBox && raw.trim()) reviewBox.style.display = 'block';

      var tLen = titleEl ? titleEl.value.trim().length : 0;
      if (titleLenEl) {
        titleLenEl.textContent = tLen + ' chars (target 50\u201360 chars)';
        titleLenEl.style.color = (tLen >= 45 && tLen <= 65) ? '#15803d' : (tLen > 0 ? '#b45309' : '#64748b');
      }
      var dLen = excerptEl ? excerptEl.value.trim().length : 0;
      if (descLenEl) {
        descLenEl.textContent = dLen + ' chars (target 135\u2013155 chars)';
        descLenEl.style.color = (dLen >= 130 && dLen <= 160) ? '#15803d' : (dLen > 0 ? '#b45309' : '#64748b');
      }

      if (seoAuditEl && words > 0) {
        var kw = (kwEl && kwEl.value.trim()) ? kwEl.value.trim().toLowerCase() : '';
        var host = window.location.hostname || '';
        var linkMatches = raw.match(/<a\b[^>]+href=["']([^"']+)["']/gi) || [];
        var intLinks = 0, extLinks = 0;
        linkMatches.forEach(function (a) {
          var hm = a.match(/href=["']([^"']+)["']/i);
          var href = hm ? hm[1].trim() : '';
          if (!href || href.charAt(0) === '#' || /^(?:mailto|tel|javascript):/i.test(href)) return;
          if ((host && href.indexOf(host) !== -1) || href.charAt(0) === '/') intLinks++;
          else extLinks++;
        });
        var noToc = raw.replace(/<nav\b[^>]*class=["'][^"']*uask-toc[^"']*["'][^>]*>[\s\S]*?<\/nav>/gi, '');
        var hasToc = /class=["'][^"']*uask-toc[^"']*["']/i.test(raw);
        var hasTable = /<table\b/i.test(raw);
        var listCount = (noToc.match(/<(?:ul|ol)\b/gi) || []).length;
        var faqMatch = raw.match(/<h2\b[^>]*>[^<]*(?:frequently asked|faq|سوالات|الأسئلة)[^<]*<\/h2>([\s\S]*?)(?=<h2\b|$)/i);
        var faqCount = faqMatch ? (faqMatch[1].match(/<h3\b/gi) || []).length : 0;
        var emDashes = (plain.match(/\u2014/g) || []).length;
        var lowerAll = ((titleEl ? titleEl.value : '') + ' ' + plain).toLowerCase();
        var robotHits = ['furthermore', 'moreover', "in today's fast-paced world", 'in conclusion', 'delve', 'tapestry', 'seamless', 'unlock', 'game-changer', 'cutting-edge']
          .filter(function (p) { return lowerAll.indexOf(p) !== -1; });
        var targetYr = targetYearEl ? targetYearEl.value.trim() : '';
        var hasYr = targetYr ? lowerAll.indexOf(targetYr) !== -1 : true;
        var kwIntro = kw ? (wordsArr.slice(0, 120).join(' ').toLowerCase().indexOf(kw) !== -1) : true;
        seoAuditEl.innerHTML =
          '<strong>SEO + Master-Prompt Gate:</strong> '
          + 'Title: <b>' + tLen + 'c</b> | Meta: <b>' + dLen + 'c</b> | Body H1: <b style="color:' + (h1s === 0 ? '#15803d' : '#b91c1c') + '">' + h1s + '</b> | '
          + 'H2s: <b>' + h2s + '</b> | Int Links: <b>' + intLinks + '</b> | Ext: <b>' + extLinks + '</b> | '
          + 'TOC: <b style="color:' + (hasToc ? '#15803d' : '#64748b') + '">' + (hasToc ? 'Yes' : 'No') + '</b> | '
          + 'Table: <b>' + (hasTable ? 'Yes' : 'No') + '</b> | Lists: <b style="color:' + (listCount <= 2 ? '#15803d' : '#b45309') + '">' + listCount + '</b> | '
          + 'FAQs: <b style="color:' + (faqCount >= 8 && faqCount <= 10 ? '#15803d' : '#b45309') + '">' + faqCount + '</b> | '
          + 'Em-dashes: <b style="color:' + (emDashes === 0 ? '#15803d' : '#b91c1c') + '">' + emDashes + '</b> | '
          + 'AI-phrases: <b style="color:' + (robotHits.length === 0 ? '#15803d' : '#b91c1c') + '">' + robotHits.length + '</b> | '
          + 'Q0(' + escapeHtml(targetYr || 'Year') + '): <b style="color:' + (hasYr ? '#15803d' : '#b45309') + '">' + (hasYr ? 'Yes' : 'Missing') + '</b> | '
          + 'Placeholders: <b style="color:' + (phCount === 0 ? '#15803d' : '#b45309') + '">' + phCount + '</b>'
          + (kw ? ' | KW Intro: <b>' + (kwIntro ? 'Yes' : 'Add') + '</b>' : '');
      }
    }

    if (secKwEl) {
      secKwEl.addEventListener('input', updateSecKwCounter);
      updateSecKwCounter();
    }
    if (cleanEmBtn) {
      cleanEmBtn.addEventListener('click', function () {
        if (!outEl || !outEl.value.trim()) return;
        // Replace em-dashes strictly in prose text nodes, never inside HTML tags/attributes/URLs.
        outEl.value = outEl.value.split(/(<[^>]+>)/g).map(function (seg) {
          if (!seg || seg.charAt(0) === '<') return seg;
          return seg.replace(/\s*\u2014\s*/g, ', ').replace(/,\s*,+/g, ',').replace(/([.!?])\s*,\s*/g, '$1 ');
        }).join('');
        updateStats();
        checkpoint();
      });
    }
    if (tocBtn) {
      tocBtn.addEventListener('click', function () {
        if (!outEl || !outEl.value.trim()) return;
        outEl.value = buildTocHtml(outEl.value, langSel ? langSel.value : 'en');
        updateStats();
        checkpoint();
      });
    }

    if (factsEl) {
      factsEl.addEventListener('input', updateFactsCounter);
      updateFactsCounter();
    }

    if (outEl) outEl.addEventListener('input', updateStats);
    if (titleEl) {
      titleEl.addEventListener('input', function () {
        if (slugEl && !slugEl.dataset.manual) {
          slugEl.value = slugify((kwEl && kwEl.value.trim()) ? kwEl.value.trim() : titleEl.value);
        }
        updateStats();
      });
    }
    if (slugEl) {
      slugEl.addEventListener('input', function () { slugEl.dataset.manual = '1'; });
    }
    if (excerptEl) excerptEl.addEventListener('input', updateStats);
    if (kwEl) kwEl.addEventListener('input', updateStats);

    function buildBasePayload() {
      var opt = catSel && catSel.selectedIndex >= 0 ? catSel.options[catSel.selectedIndex] : null;
      var catName = opt ? (opt.getAttribute('data-cat-name') || opt.textContent) : '';
      return {
        title: titleEl.value.trim(),
        focus_keyword: kwEl ? kwEl.value.trim() : '',
        target_year: targetYearEl ? targetYearEl.value.trim() : '',
        secondary_keywords: secKwEl ? parseKeywords50(secKwEl.value).join(', ') : '',
        auto_faqs: (autoFaqsEl && autoFaqsEl.checked) ? 1 : 0,
        faq_count: 9,
        include_toc: (incTocEl && incTocEl.checked) ? 1 : 0,
        external_links: extUrlEl ? extUrlEl.value.trim() : '',
        local_override: localEl ? localEl.value.trim() : '',
        category: catName,
        owner_facts: factsEl ? factsEl.value.trim() : '',
        real_questions: realQEl ? realQEl.value.trim() : '',
        sections_count: lenSel ? Number(lenSel.value || 4) : 4,
        provider: provSel ? provSel.value : 'cerebras',
        api_key: keyEl ? keyEl.value.trim() : '',
        language: langSel ? langSel.value : 'en',
        angle_override: angleEl ? angleEl.value.trim() : ''
      };
    }

    function callChunk(params, attempt) {
      attempt = attempt || 1;
      var fd = new FormData();
      fd.append('action', 'uask_write_article_chunk');
      fd.append('nonce', cfg.nonce);
      Object.keys(params).forEach(function (k) {
        fd.append(k, params[k]);
      });
      var ctrl = window.AbortController ? new AbortController() : null;
      var timer = setTimeout(function () { if (ctrl) ctrl.abort(); }, 35000);
      return fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd, signal: ctrl ? ctrl.signal : undefined })
        .then(function (r) { return r.json(); })
        .finally(function () { clearTimeout(timer); })
        .then(function (res) {
          if (!res || !res.success) {
            var msg = (res && res.data && res.data.message) ? res.data.message : 'Generation step failed.';
            throw new Error(msg);
          }
          if (!res.data || (params.step === 'section' && !res.data.html) ||
              (params.step === 'intro_outline' && (!res.data.html || !Array.isArray(res.data.sections) || !res.data.sections.length))) {
            throw new Error('Incomplete article chunk. Please retry.');
          }
          return res.data;
        }).catch(function (err) {
        if (params.step !== 'pre_publish_check' && attempt < 3 && !/API key|placeholder|Owner Facts|Minimum 3/i.test(err.message || '')) {
            return new Promise(function (resolve) { setTimeout(resolve, 2000 * attempt); }).then(function () {
              return callChunk(params, attempt + 1);
            });
          }
          throw err;
        });
    }

    function renderPrePublishReport(chk) {
      if (reviewBox) reviewBox.style.display = 'block';
      if (checkRepEl) {
        var header = 'Deterministic Scan: ' + (chk.verify_count || 0) + ' [VERIFY] + '
          + (chk.add_your_own_count || 0) + ' [ADD YOUR OWN] remaining.\n\n';
        checkRepEl.textContent = header + (chk.report || 'No issues reported.');
      }
      updateStats();
    }

    var pendingState = null;
    var recoveryKey = 'uask.writer.v230.' + cfg.scope;
    var recoveryEl = document.getElementById('uask-aw-recovery');
    var newBtn = document.getElementById('uask-aw-new');
    var activePost = 0, draftToken = '', review = null, busy = false, published = false;
    var fields = [titleEl, kwEl, targetYearEl, secKwEl, extUrlEl, slugEl, imgAltEl, localEl, catSel, lenSel, factsEl,
      realQEl, provSel, langSel, angleEl, excerptEl, outEl].filter(Boolean);

    function setBusy(value) {
      busy = value;
      fields.concat([genBtn, resumeBtn, checkBtn, pubBtn, draftBtn, scanBtn, newBtn]).forEach(function (el) {
        if (el) el.disabled = value;
      });
      if (published) [draftBtn, pubBtn, scanBtn, genBtn, resumeBtn].forEach(function (el) { if (el) el.disabled = true; });
      if (!value) updateStats();
    }

    function checkpoint() {
      if (published) return;
      var values = {};
      fields.forEach(function (el) { values[el.id] = el.value; });
      try {
        sessionStorage.setItem(recoveryKey, JSON.stringify({
          values: values, token: draftToken, id: activePost, manual: !!(slugEl && slugEl.dataset.manual),
          pending: pendingState, review: review, saved: Date.now()
        }));
      } catch (e) {
        if (recoveryEl) recoveryEl.textContent = 'Tab recovery unavailable. Save a WordPress draft before leaving.';
      }
    }

    function restore() {
      try {
        var data = JSON.parse(sessionStorage.getItem(recoveryKey));
        if (!data) return;
        if (!data.values || !/^[a-f0-9]{32}$/.test(data.token) || Date.now() - data.saved > 86400000) {
          sessionStorage.removeItem(recoveryKey);
          return;
        }
        fields.forEach(function (el) {
          if (typeof data.values[el.id] === 'string') el.value = data.values[el.id];
        });
        if (slugEl && data.manual) slugEl.dataset.manual = '1';
        draftToken = data.token;
        activePost = Number(data.id) || 0;
        pendingState = data.pending || null;
        if (pendingState && resumeBtn) resumeBtn.style.display = 'inline-block';
        if (pendingState && intentPill) intentPill.textContent = 'Intent: ' + pendingState.intent;
        review = data.review || null;
        if (review) showReview('');
        if (recoveryEl) recoveryEl.textContent = 'Restored this tab' + (activePost ? ' · post #' + activePost : '') + '. Re-enter any API override before resuming.';
        updateFactsCounter();
        updateStats();
      } catch (e) {
        if (recoveryEl) recoveryEl.textContent = 'Could not restore this tab. Check your WordPress drafts.';
      }
    }

    function showReview(problem) {
      var done = review.parts.length;
      var line = (review.total && done === review.total ? 'Complete' : 'Partial') + ' review · ' + done + '/' + (review.total || '?') + ' parts checked.';
      renderPrePublishReport({
        verify_count: review.verify, add_your_own_count: review.add,
        report: line + (problem ? '\n' + problem : '') + '\n\n' + review.parts.join('\n\n')
      });
    }

    async function reviewDraft(base) {
      if (!review || (review.total && review.parts.length === review.total)) review = { parts: [], total: 0 };
      var markers = outEl.value.replace(/<[^>]*>/g, ' ');
      review.verify = (markers.match(/\[VERIFY\b[^\]]*\]/gi) || []).length;
      review.add = (markers.match(/\[ADD YOUR OWN\b[^\]]*\]/gi) || []).length;
      var draft = outEl.value;
      do {
        var page = review.parts.length + 1;
        setProgress(95, 'Checking part ' + page + ' of ' + (review.total || '?'));
        try {
          var result = await callChunk(Object.assign({}, base, { step: 'pre_publish_check', draft: draft, review_page: page }));
          if (!result.report || page !== result.review_page || !Number.isInteger(result.review_total) ||
              result.review_total < page || (review.total && result.review_total !== review.total)) {
            throw new Error('Invalid review response.');
          }
          review.total = result.review_total;
          review.verify = result.verify_count;
          review.add = result.add_your_own_count;
          review.parts.push(result.report);
          showReview('');
          checkpoint();
        } catch (err) {
          var message = 'Part ' + page + ' failed. Re-run to resume. ' + err.message;
          showReview(message);
          checkpoint();
          throw new Error(message);
        }
      } while (review.parts.length < review.total);
    }

    restore();
    if (!draftToken) {
      var bytes = window.crypto.getRandomValues(new Uint8Array(16));
      draftToken = Array.from(bytes, function (b) { return b.toString(16).padStart(2, '0'); }).join('');
    }
    fields.forEach(function (el) {
      el.addEventListener('input', function () {
        review = null;
        if (checkRepEl) checkRepEl.textContent = 'Edited. Run a fresh review.';
        if (pendingState && el !== outEl && el !== excerptEl && el !== imgAltEl && el !== slugEl && el !== provSel) {
          pendingState = null;
          if (resumeBtn) resumeBtn.style.display = 'none';
          if (recoveryEl) recoveryEl.textContent = 'Brief changed. Existing text kept. Start a fresh generation to use the new brief.';
        }
        checkpoint();
      });
    });
    if (newBtn) newBtn.addEventListener('click', function () {
      if (busy || !window.confirm('Clear this tab and start a separate article? Saved WordPress posts will stay intact.')) return;
      try { sessionStorage.removeItem(recoveryKey); } catch (e) {}
      fields.forEach(function (el) { if (el.tagName !== 'SELECT') el.value = ''; });
      window.location.reload();
    });

    function runWriterFlow(isResume) {
      var title = titleEl.value.trim();
      if (!title) {
        alert('Please enter an Article Title first.');
        titleEl.focus();
        return;
      }
      var factsList = parseOwnerFacts(factsEl ? factsEl.value : '', 3);
      if (factsList.length < 3) {
        alert('Add 3 distinct observations. Each needs 3 different words or numbers and at least 10 letters or digits.');
        if (factsEl) factsEl.focus();
        return;
      }

      var base = buildBasePayload();
      var secCount = base.sections_count;
      var hasQuestions = parseLines(base.real_questions, 5).length > 0;
      var runFaqs = hasQuestions || !!base.auto_faqs;
      var totalSteps = secCount + (runFaqs ? 3 : 2);

      if (busy || published) return;
      if (!isResume && outEl.value.trim() && !window.confirm('Replace this text in the current draft session? Use Start new article for a separate post.')) return;
      setBusy(true);
      if (resumeBtn) resumeBtn.style.display = 'none';
      var pause = function (ms) { return new Promise(function (resolve) { setTimeout(resolve, ms); }); };

      // Preserve edits made to a partially generated draft during a pause.
      if (isResume && pendingState && pendingState.didIntro) {
        pendingState.parts = [outEl.value];
      }
      if (!isResume || !pendingState) {
        review = null;
        outEl.value = '';
        if (excerptEl) excerptEl.value = '';
        if (imgAltEl) imgAltEl.value = '';
        if (reviewBox) reviewBox.style.display = 'none';
        if (needsEdEl) needsEdEl.innerHTML = '';
        if (imgSlotsEl) imgSlotsEl.innerHTML = '';
        if (checkRepEl) checkRepEl.textContent = '';
        if (intentPill) intentPill.textContent = 'Intent: Classifying...';
        pendingState = {
          parts: [],
          sections: [],
          intent: '',
          summaries: [],
          nextSecIdx: 0,
          didIntro: false,
          didFaq: false,
          didCheck: false
        };
      }
      checkpoint();
      var stepPromise = pendingState.didIntro
        ? Promise.resolve(null)
        : (function () {
            setProgress(8, 'Step 1/' + totalSteps + ': Classifying search intent, intro & editor needs...');
            return callChunk(Object.assign({}, base, { step: 'intro_outline' })).then(function (introRes) {
              if (excerptEl && introRes.excerpt) excerptEl.value = introRes.excerpt;
              if (imgAltEl && introRes.image_alt) imgAltEl.value = introRes.image_alt;
              if (introRes.seo_title && titleEl.value.trim().length > 65) titleEl.value = introRes.seo_title;
              if (slugEl && !slugEl.dataset.manual && !slugEl.value.trim()) slugEl.value = slugify((kwEl && kwEl.value.trim()) ? kwEl.value.trim() : titleEl.value);
              pendingState.intent = introRes.intent || 'explainer';
              if (intentPill) intentPill.textContent = 'Intent: ' + pendingState.intent;
              if (introRes.html) pendingState.parts.push(introRes.html);
              pendingState.sections = introRes.sections || [];
              pendingState.didIntro = true;

              if (reviewBox && (introRes.needs_from_editor || (introRes.image_slots && introRes.image_slots.length))) {
                reviewBox.style.display = 'block';
                if (needsEdEl && introRes.needs_from_editor) {
                  needsEdEl.innerHTML = '<strong>Needs From Editor:</strong><br>' + escapeHtml(introRes.needs_from_editor).replace(/\n/g, '<br>');
                }
                if (imgSlotsEl && introRes.image_slots && introRes.image_slots.length) {
                  var baseImgSlug = (slugEl && slugEl.value.trim()) ? slugEl.value.trim() : slugify(titleEl ? titleEl.value : 'guide');
                  imgSlotsEl.innerHTML = '<strong>Planned Image Slots (Recommended Filename &amp; ALT):</strong><ul style="margin:4px 0 0 18px;list-style:disc;">'
                    + introRes.image_slots.map(function (s, idx) {
                        var parts = String(s).split('|');
                        var altTxt = (parts[2] || parts[1] || s).trim();
                        var fname = (baseImgSlug || 'guide') + '-' + (idx + 1) + '.webp';
                        return '<li>' + escapeHtml(s) + ' &mdash; <code>' + escapeHtml(fname) + '</code> (<code>alt="' + escapeHtml(altTxt) + '"</code>)</li>';
                      }).join('')
                    + '</ul>';
                }
              }

              outEl.value = pendingState.parts.join('\n\n');
            updateStats();
            checkpoint();
            });
          })();

      stepPromise.then(function () {
        var remaining = pendingState.sections.slice(pendingState.nextSecIdx);
        var outlineStr = pendingState.sections.map(function (s, idx) { return (idx + 1) + '. ' + s; }).join('\n');
        return remaining.reduce(function (chain, secTitle) {
          return chain.then(function () {
            var curIdx = pendingState.nextSecIdx;
            var pct = Math.round(((curIdx + 2) / totalSteps) * 86);
            setProgress(pct, 'Step ' + (curIdx + 2) + '/' + totalSteps + ': Writing "' + secTitle + '"...');
            return pause(300).then(function () {
              return callChunk(Object.assign({}, base, {
                step: 'section',
                section_title: secTitle,
                section_index: curIdx + 1,
                intent: pendingState.intent,
                outline: outlineStr,
                previous_summaries: pendingState.summaries.join('\n')
              })).then(function (secRes) {
                if (secRes.html) {
                  pendingState.parts.push(secRes.html);
                  outEl.value = pendingState.parts.join('\n\n');
                  updateStats();
                }
                if (secRes.summary) {
                  pendingState.summaries.push(secRes.summary);
                } else {
                  pendingState.summaries.push(secTitle + ': covered');
                }
                pendingState.nextSecIdx = curIdx + 1;
                checkpoint();
              });
            });
          });
        }, Promise.resolve());
      }).then(function () {
        if (pendingState.didFaq) return null;
        if (!runFaqs) {
          pendingState.didFaq = true;
          return null;
        }
        setProgress(89, hasQuestions ? 'Writing 8–10 FAQs (prioritizing your reader questions)...' : 'Writing 8–10 topic-grounded FAQs & Next Steps...');
        return pause(300).then(function () {
          return callChunk(Object.assign({}, base, { step: 'faq_close' })).then(function (faqRes) {
            if (faqRes.html) pendingState.parts.push(faqRes.html);
            pendingState.didFaq = true;
            outEl.value = pendingState.parts.join('\n\n');
            if (base.include_toc) {
              outEl.value = buildTocHtml(outEl.value, base.language || 'en');
            }
            updateStats();
            checkpoint();
          });
        });
      }).then(function () {
        if (base.include_toc && outEl.value.indexOf('uask-toc') === -1) {
          outEl.value = buildTocHtml(outEl.value, base.language || 'en');
          updateStats();
          checkpoint();
        }
        if (pendingState.didCheck) return null;
        return reviewDraft(base).then(function () { pendingState.didCheck = true; });
      }).then(function () {
        setBusy(false);
        pendingState = null;
        checkpoint();
        var ph = countPlaceholders(outEl.value);
        setProgress(100, ph > 0
          ? 'Draft complete! Resolve ' + ph + ' placeholder(s) below before publishing.'
          : 'Draft & Pre-Publish Check complete!', '#16a34a');
      }).catch(function (err) {
        setBusy(false);
        checkpoint();
        if (resumeBtn && pendingState) resumeBtn.style.display = 'inline-block';
        setProgress(95, 'Paused. Previous chunks retained in editor. ' + (err.message || 'Unknown error'), '#dc2626');
      });
    }

    if (genBtn) genBtn.addEventListener('click', function () { runWriterFlow(false); });
    if (resumeBtn) resumeBtn.addEventListener('click', function () { runWriterFlow(true); });
    if (checkBtn) {
      checkBtn.addEventListener('click', function () {
        if (!outEl || !outEl.value.trim()) {
          alert('Generate or paste draft HTML before running Pre-Publish Check.');
          return;
        }
        if (busy) return;
        setBusy(true);
        checkBtn.textContent = 'Checking...';
        reviewDraft(buildBasePayload()).then(function () {
          if (pendingState && pendingState.didFaq) {
            pendingState = null;
            if (resumeBtn) resumeBtn.style.display = 'none';
            checkpoint();
          }
          setProgress(100, 'All parts reviewed. Verify claims and sources.');
        }).catch(function (err) {
          setProgress(95, err.message, '#dc2626');
        }).finally(function () {
          setBusy(false);
          checkBtn.textContent = 'Re-run Pre-Publish Check';
        });
      });
    }

    if (copyBtn) {
      copyBtn.addEventListener('click', function () {
        if (!outEl.value.trim() || !navigator.clipboard || !navigator.clipboard.writeText) return;
        navigator.clipboard.writeText(outEl.value).then(function () {
          copyBtn.textContent = 'Copied ✓';
          setTimeout(function () { copyBtn.textContent = '📋 Copy HTML'; }, 1500);
        }).catch(function () {});
      });
    }

    function savePost(status, openInScanner) {
      var title = titleEl.value.trim();
      var html = outEl.value.trim();
      if (!title || !html) {
        alert('Generate or paste a title and article content first.');
        return;
      }
      if ('publish' === status) {
        var ph = countPlaceholders(html);
        if (ph > 0) {
          alert('Publish locked: ' + ph + ' [VERIFY] or [ADD YOUR OWN] placeholder(s) remain. Save as Draft first and replace every placeholder with verified info.');
          updatePublishLock(ph);
          return;
        }
      }
      if (busy || published) return;
      setBusy(true);
      checkpoint();
      var fd = new FormData();
      fd.append('draft_token', draftToken);
      fd.append('post_id', String(activePost));
      fd.append('action', 'uask_save_written_post');
      fd.append('nonce', cfg.nonce);
      fd.append('title', title);
      fd.append('slug', slugEl ? slugEl.value.trim() : '');
      fd.append('focus_keyword', kwEl ? kwEl.value.trim() : '');
      fd.append('include_toc', (incTocEl && incTocEl.checked) ? '1' : '0');
      fd.append('language', langSel ? langSel.value : 'en');
      fd.append('img_alt', imgAltEl ? imgAltEl.value.trim() : '');
      fd.append('content', html);
      fd.append('excerpt', excerptEl ? excerptEl.value.trim() : '');
      fd.append('category_id', catSel ? catSel.value : '0');
      fd.append('post_status', status);

      fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (res && res.success && res.data && res.data.edit_url) {
            activePost = Number(res.data.post_id);
            published = res.data.status === 'publish';
            if (published) {
              try { sessionStorage.removeItem(recoveryKey); } catch (e) {}
              if (recoveryEl) recoveryEl.textContent = 'Published #' + activePost + '. Start a new article for a separate post.';
            } else {
              if (recoveryEl) recoveryEl.textContent = 'Editing draft #' + activePost + '. Save updates this draft.';
              checkpoint();
            }
            if (openInScanner && cfg.scannerUrl && res.data.post_id) {
              var sep = cfg.scannerUrl.indexOf('?') === -1 ? '?' : '&';
              window.location.href = cfg.scannerUrl + sep + 'post_id=' + encodeURIComponent(res.data.post_id);
              return;
            }
            if (window.confirm('Saved (' + res.data.status + ')! Open post in WordPress editor?')) {
              window.open(res.data.edit_url, '_blank');
            }
          } else {
            alert((res && res.data && res.data.message) || 'Could not save post.');
          }
        }).catch(function () { alert('Save could not be confirmed. Check Posts or retry this session.'); })
        .finally(function () {
          setBusy(false);
        });
    }

    if (draftBtn) draftBtn.addEventListener('click', function () { savePost('draft', false); });
    if (scanBtn) scanBtn.addEventListener('click', function () { savePost('draft', true); });
    if (pubBtn) pubBtn.addEventListener('click', function () { savePost('publish', false); });
  });
})();
