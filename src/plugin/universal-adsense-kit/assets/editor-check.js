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

    var text = html.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();
    var words = text ? text.split(' ').length : 0;
    var hMatches = html.match(/<h[23]\b|^#{2,3}\s/gim) || [];
    var host = window.location.hostname.replace(/^www\./, '').replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    var linkRx = new RegExp('<a\\b[^>]+href=["\'](?:\\/(?!\\/)|https?:\\/\\/(?:www\\.)?' + host + '(?=[:/?#"\']|$))', 'gi');
    var lMatches = html.match(linkRx) || [];

    wordsEl.textContent = 'Words (approx.) ' + words;
    headEl.textContent = 'Subheadings (H2/H3) ' + hMatches.length;
    if (linkEl) linkEl.textContent = 'Internal links ' + lMatches.length;
  }

  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.uask-copy-int-link');
    if (!btn) return;
    var url = btn.getAttribute('data-url');
    if (url && navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(url).then(function () {
        var old = btn.textContent;
        btn.textContent = 'Copied URL!';
        setTimeout(function () { btn.textContent = old; }, 1200);
      }).catch(function () {});
    }
  });

  if (document.getElementById('uask-qm-words')) setInterval(function () { if (!document.hidden) updateMeter(); }, 2500);
})();

(function () {
  'use strict';
  const labels = {pass: 'Pass', improve: 'Improve', pending: 'Pending', na: 'N/A'};
  function node(parent, tag, text, cls) {
    const el = document.createElement(tag);
    if (cls) el.className = cls;
    if (text) el.textContent = text;
    parent.append(el);
    return el;
  }
  function editorText() {
    const store = window.wp?.data?.select('core/editor');
    if (store?.getCurrentPostId?.()) {
      return {
        post_content: store.getEditedPostContent(),
        post_title: store.getEditedPostAttribute('title') || '',
        post_excerpt: store.getEditedPostAttribute('excerpt') || ''
      };
    }
    const tiny = window.tinymce?.get('content');
    const field = document.getElementById('content');
    if (!field) throw Error('Editor text unavailable. Save a draft to use Check Now.');
    return {
      post_content: tiny && !tiny.isHidden() ? tiny.getContent() : field.value,
      post_title: document.getElementById('title')?.value || '',
      post_excerpt: document.getElementById('excerpt')?.value || ''
    };
  }
  function render(box, data) {
    const root = box.querySelector('.uask-occ-result');
    root.replaceChildren();
    const g = data.grade, counts = g.counts;
    const stats = node(root, 'div', '', 'uask-occ-stats');
    node(stats, 'strong', g.decision + (g.score === null ? '' : ' · ' + g.score + '% confirmed'));
    node(stats, 'p', Object.keys(labels).map(k => labels[k] + ' ' + counts[k]).join(' · '));
    node(stats, 'p', 'Factual review · ' + g.fact_pending + ' open · ' + data.markers + ' unresolved markers');
    node(stats, 'p', 'Weighted editorial progress. Pending earns no credit. N/A is excluded. This cannot predict AdSense approval.');
    node(stats, 'small', [data.type, data.intent, data.profile.language, 'Revision ' + data.revision.slice(0, 12), data.time].join(' · '));
    if (data.reset) node(stats, 'p', 'Evidence changed. Previous decisions do not apply to this result.');
    if (data.missing.length) node(root, 'p', 'Missing fields to review · ' + data.missing.join(', '));
    node(root, 'p', 'Links · ' + data.links.internal + ' internal · ' + data.links.external + ' external. Local syntax and available DeepScan evidence only. Verify destinations manually.');
    const related = data.related;
    node(root, 'h4', 'Similar posts · ' + related.checked + ' public posts compared' + (related.complete ? '' : ' · Partial coverage'));
    if (!related.items.length) node(root, 'p', 'No matching long paragraphs or similar titles in this sample.');
    related.items.forEach(it => {
      const row = node(root, 'p', '#' + it.id + ' · ' + it.title + ' · ' + (it.matches ? it.matches + ' shared passages' : 'similar title'));
      if (it.example) node(row, 'q', it.example);
    });
    node(root, 'p', 'Review the signals against your sources. Add a reason for each manual decision. You can reopen N/A items or edit the suggested next step. Save review separately from the article.');
    const select = node(root, 'select');
    select.setAttribute('aria-label', 'Show questions');
    const cards = node(root, 'div', '', 'uask-occ-cards');
    const views = {open: 'Needs attention', facts: 'Facts', applicable: 'Applicable', na: 'N/A', all: 'All questions'};
    Object.entries(views).forEach(([k,v]) => select.add(new Option(v,k)));
    const entries = Object.values(data.rows);
    entries.sort((a,b) => Number(b.status === 'improve') - Number(a.status === 'improve'));
    const parts = entries.map(r => {
      const card = node(cards, 'section', '', 'uask-occ-' + r.status);
      node(card, 'strong', r.id + ' · ' + labels[r.status] + ' · ' + r.group);
      node(card, 'p', r.question);
      if (r.source) node(card, 'q', r.source);
      node(card, 'p', r.reason + ' (' + r.confidence + ')');
      node(card, 'p', 'Next step · ' + r.action);
      if (r.review) node(card, 'p', 'Reviewer #' + r.review.reviewer + ' · ' + r.review.time);
      if (!data.preview) {
        const decision = node(card, 'select');
        decision.setAttribute('aria-label', r.id + ' decision');
        decision.add(new Option('Local result · ' + labels[r.automatic], ''));
        Object.entries(labels).forEach(([k,v]) => decision.add(new Option(v,k)));
        decision.value = r.review?.status || '';
        const note = node(card, 'textarea');
        note.maxLength = 400;
        note.placeholder = 'Reason, evidence or revised next step';
        note.setAttribute('aria-label', r.id + ' note');
        note.value = r.review?.note || '';
        const update = () => {
          box.edits[r.id] = {status: decision.value, note: note.value};
        };
        decision.onchange = note.oninput = update;
      }
      return {card, r};
    });
    const empty = node(cards, 'p', 'No questions in this view.');
    select.onchange = () => {
      let total = 0;
      parts.forEach(({card, r}) => {
        card.hidden = !({open: ['pending','improve'].includes(r.status), applicable: r.status !== 'na',
          na: r.status === 'na', facts: r.group === 'facts' && r.status !== 'na', all: true})[select.value];
        if (!card.hidden) total++;
      });
      empty.hidden = total > 0;
      cards.scrollTop = 0;
    };
    select.onchange();
    box.querySelector('[data-op="save"]').hidden = data.preview;
  }
  window.addEventListener('beforeunload', e => {
    const box = document.querySelector('.uask-occ');
    if (!box || !Object.keys(box.edits || {}).length) return;
    e.preventDefault();
    e.returnValue = '';
  });
  document.addEventListener('click', async e => {
    const btn = e.target.closest('.uask-occ-row,.uask-occ [data-op]');
    if (!btn) return;
    e.preventDefault();
    const box = btn.closest('.uask-occ');
    const owner = box || btn;
    const msg = box ? box.querySelector('.uask-occ-msg') : btn.closest('tr')?.querySelector('.uask-occ-status');
    const op = btn.dataset.op || 'check';
    const changes = owner.edits || {};
    if (op !== 'save' && Object.keys(changes).length && !window.confirm('Discard unsaved review changes?')) return;
    const payload = {op, changes, token: owner.dataset.token, profile: {}};
    const controls = box ? box.querySelectorAll('button, input, select, textarea') : [btn];
    try {
      if (box) box.querySelectorAll('[data-profile]').forEach(el => {payload.profile[el.dataset.profile] = el.value;});
      if (op === 'preview') Object.assign(payload, editorText());
      controls.forEach(el => {el.disabled = true;});
      if (msg) msg.textContent = 'Checking…';
      const response = await fetch(window.ajaxurl, {method: 'POST', credentials: 'same-origin',
        body: new URLSearchParams({action: 'uask_contribution', post_id: owner.dataset.post,
          nonce: owner.dataset.nonce, payload: JSON.stringify(payload)})});
      const reply = await response.json().catch(() => null);
      if (!reply?.success) throw Error(typeof reply?.data === 'string' ? reply.data : 'Check unavailable. Reload and try again.');
      const data = reply.data;
      if (!data.preview) owner.dataset.token = data.token;
      owner.edits = {};
      if (box) render(box, data);
      const text = box ? (data.preview ? 'Temporary preview · Nothing saved' : 'Review saved for the stored post. Recheck after any article edits.') :
        data.grade.decision + (data.grade.score === null ? '' : ' · ' + data.grade.score + '% confirmed');
      if (msg) msg.textContent = text;
      else btn.textContent = text + ' · Recheck';
    } catch (err) {
      if (msg) msg.textContent = err.message;
      else window.alert(err.message);
    } finally {
      controls.forEach(el => {el.disabled = false;});
    }
  });
})();
