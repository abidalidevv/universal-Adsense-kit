(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    if (typeof UASKScanner === 'undefined') {
      return;
    }

    var inputEl = document.getElementById('uask-scan-input');
    if (!inputEl) {
      return;
    }

    var cfg = UASKScanner;
    var titleEl = document.getElementById('uask-scan-title');
    var loadPostSel = document.getElementById('uask-load-post-sel');
    var clearBtn = document.getElementById('uask-scan-clear-btn');
    var copyBtn = document.getElementById('uask-scan-copy-btn');
    var saveDraftBtn = document.getElementById('uask-save-draft-btn');
    var countsEl = document.getElementById('uask-scan-counts');
    var styloBtn = document.getElementById('uask-run-stylo-btn');
    var neuralBtn = document.getElementById('uask-run-neural-btn');
    var onnxModelSel = document.getElementById('uask-onnx-model');
    var neuralStatusEl = document.getElementById('uask-neural-status');

    var aiPctEl = document.getElementById('uask-ai-pct');
    var aiSourceEl = document.getElementById('uask-ai-source');
    var burstNoteEl = document.getElementById('uask-burstiness-note');
    var findingsEl = document.getElementById('uask-scan-findings');
    var heatmapWrap = document.getElementById('uask-heatmap-wrap');
    var heatmapBody = document.getElementById('uask-heatmap-body');
    var beforeAfterEl = document.getElementById('uask-before-after-note');

    var stickyBadgeEl = document.getElementById('uask-sticky-badge');
    var remoteUrlEl = document.getElementById('uask-remote-detector-url');
    var remoteScanBtn = document.getElementById('uask-run-remote-btn');

    var humBtn = document.getElementById('uask-humanize-btn');
    var humStatusEl = document.getElementById('uask-hum-status');
    var humProvEl = document.getElementById('uask-hum-provider');
    var humKeyEl = document.getElementById('uask-hum-key');
    var humKeyBadgeEl = document.getElementById('uask-hum-key-badge');
    var humModelEl = document.getElementById('uask-hum-model');
    var humToneEl = document.getElementById('uask-hum-tone');
    var humLangEl = document.getElementById('uask-hum-lang');
    var progWrapEl = document.getElementById('uask-hum-progress-wrap');
    var progBarEl = document.getElementById('uask-hum-progress-bar');
    var progTextEl = document.getElementById('uask-hum-progress-text');
    var progPctEl = document.getElementById('uask-hum-progress-pct');

    var cachedPipelines = {};
    var rewriteState = null;

    function timed(promise, ms, message, controller) {
      var timer;
      var expiry = new Promise(function (_, reject) {
        timer = setTimeout(function () {
          if (controller) controller.abort();
          reject(new Error(message));
        }, ms);
      });
      return Promise.race([promise, expiry]).finally(function () { clearTimeout(timer); });
    }
    var activeDraftId = Number(cfg.activeDraftId || 0) || 0;

    function refreshHumKeyBadge() {
      var prov = humProvEl ? humProvEl.value : 'cerebras';
      var hasSaved = !!(cfg.savedProviders && cfg.savedProviders[prov]);
      if (humKeyBadgeEl) {
        humKeyBadgeEl.style.display = hasSaved ? 'inline' : 'none';
      }
      if (humKeyEl) {
        humKeyEl.placeholder = hasSaved
          ? 'Leave blank to use saved ' + prov + ' key from AI & Detector APIs'
          : 'Paste key OR save once in AI & Detector APIs';
      }
    }
    if (humProvEl) {
      humProvEl.addEventListener('change', refreshHumKeyBadge);
      refreshHumKeyBadge();
    }

    function setProgress(pct, label, isError) {
      if (!progWrapEl) return;
      var safePct = Math.max(0, Math.min(100, Math.round(pct)));
      progWrapEl.style.display = 'block';
      if (progBarEl) {
        progBarEl.style.width = safePct + '%';
        progBarEl.style.background = isError ? '#dc2626' : 'linear-gradient(90deg,#22c55e,#38bdf8)';
      }
      if (progPctEl) {
        progPctEl.textContent = safePct + '%';
        progPctEl.style.color = isError ? '#fca5a5' : '#4ade80';
      }
      if (progTextEl && label) {
        progTextEl.textContent = label;
      }
    }

    var aiCliches = [
      'delve', 'delving', 'tapestry', 'realm', 'testament', 'embark', 'ever-evolving',
      'in today\'s fast-paced', 'in today\'s digital', 'unlock the', 'unleash', 'game-changer',
      'cutting-edge', 'elevate your', 'seamless', 'seamlessly', 'paramount', 'crucial role',
      'pivotal role', 'it is important to note', 'it\'s worth noting', 'in conclusion',
      'moreover,', 'furthermore,', 'additionally,', 'consequently,', 'nonetheless,',
      'comprehensive guide', 'navigate the complexities', 'look no further', 'vibrant',
      'robust', 'holistic', 'synergy', 'leverage', 'foster', 'underscore', 'multifaceted',
      'not only... but also', 'at the end of the day', 'double-edged sword', 'landscape'
    ];

    function escapeHtml(s) {
      return String(s || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
    }

    function parseInertHtmlDoc(html) {
      if (typeof DOMParser !== 'undefined') {
        return new DOMParser().parseFromString(String(html || ''), 'text/html');
      }
      var tpl = document.createElement('template');
      tpl.innerHTML = String(html || '');
      return { body: tpl.content };
    }

    function stripHtml(html) {
      var doc = parseInertHtmlDoc(html);
      if (doc && doc.body && doc.body.querySelectorAll) {
        doc.body.querySelectorAll('script,style').forEach(function (el) { el.remove(); });
        doc.body.querySelectorAll('br,p,li,h1,h2,h3,h4,h5,h6,div,td,th').forEach(function (el) { el.after(' '); });
      }
      var txt = (doc && doc.body) ? (doc.body.textContent || '') : '';
      return txt.replace(/\s+/g, ' ').trim();
    }

    function splitParagraphBlocks(raw) {
      var str = String(raw || '').trim();
      if (!str) return [];
      if (/<(?:p|h[1-6]|li|blockquote|div)\b/i.test(str)) {
        var doc = parseInertHtmlDoc(str);
        var out = [];
        if (doc && doc.body && doc.body.children) {
          Array.prototype.forEach.call(doc.body.children, function (el) {
            var t = (el.textContent || '').trim();
            if (t) out.push(t);
          });
        }
        if (out.length > 0) return out;
      }
      return str.split(/\n{2,}|\r?\n/).map(function (p) { return stripHtml(p); }).filter(Boolean);
    }

    function updateCounts() {
      var raw = inputEl.value || '';
      var plain = stripHtml(raw);
      var words = plain ? plain.split(/\s+/).filter(Boolean) : [];
      var sents = plain ? plain.split(/[.!?۔؟।॥]+/).map(function (s) { return s.trim(); }).filter(function (s) { return s.length > 2; }) : [];
      var headings = (raw.match(/<h[23]\b/gi) || []).length;
      if (countsEl) {
        countsEl.textContent = words.length + ' words · ' + sents.length + ' sentences · ' + headings + ' H2/H3 headings';
      }
      return { raw: raw, plain: plain, words: words, sents: sents, headings: headings };
    }

    function resetReview() {
      updateCounts();
      if (findingsEl) findingsEl.textContent = 'Run a fresh editorial review.';
      if (heatmapWrap) heatmapWrap.style.display = 'none';
      if (beforeAfterEl) beforeAfterEl.style.display = 'none';
      if (stickyBadgeEl) stickyBadgeEl.textContent = 'Review pending';
      if (aiSourceEl) aiSourceEl.textContent = '';
      if (aiPctEl) aiPctEl.textContent = '—';
      if (burstNoteEl) burstNoteEl.textContent = '';
      if (neuralStatusEl) neuralStatusEl.textContent = '';
    }
    inputEl.addEventListener('input', resetReview);
    if (humToneEl) humToneEl.addEventListener('change', resetReview);
    if (humLangEl) humLangEl.addEventListener('change', resetReview);
    if (inputEl.value.trim()) {
      updateCounts();
    }

    if (loadPostSel) {
      loadPostSel.addEventListener('change', function () {
        if (!loadPostSel.value) return;
        try {
          var p = JSON.parse(loadPostSel.value);
          if (titleEl) titleEl.value = p.title || '';
          inputEl.value = p.content || '';
          activeDraftId = ('draft' === p.status && p.id) ? Number(p.id) : 0;
          resetReview();
        } catch (e) {}
      });
    }

    if (clearBtn) {
      clearBtn.addEventListener('click', function () {
        inputEl.value = '';
        if (titleEl) titleEl.value = '';
        activeDraftId = 0;
        resetReview();
      });
    }

    if (copyBtn) {
      var origCopyLabel = copyBtn.textContent;
      copyBtn.addEventListener('click', function () {
        if (!inputEl.value.trim()) return;
        navigator.clipboard.writeText(inputEl.value).then(function () {
          copyBtn.textContent = 'Copied ✓';
          setTimeout(function () { copyBtn.textContent = origCopyLabel; }, 1500);
        });
      });
    }

    if (saveDraftBtn) {
      var origSaveLabel = saveDraftBtn.textContent;
      saveDraftBtn.addEventListener('click', function () {
        var content = inputEl.value.trim();
        if (!content) {
          alert('Paste or humanize an article first.');
          return;
        }
        saveDraftBtn.disabled = true;
        saveDraftBtn.textContent = 'Saving...';
        var fd = new FormData();
        fd.append('action', 'uask_save_humanized_draft');
        fd.append('nonce', cfg.nonce);
        if (activeDraftId > 0) {
          fd.append('post_id', String(activeDraftId));
        }
        fd.append('title', titleEl ? titleEl.value.trim() : '');
        fd.append('content', content);
        fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd })
          .then(function (r) { return r.json(); })
          .then(function (res) {
            saveDraftBtn.disabled = false;
            saveDraftBtn.textContent = origSaveLabel;
            if (res && res.success && res.data && res.data.edit_url) {
              if (res.data.post_id) {
                activeDraftId = Number(res.data.post_id);
              }
              var msg = res.data.updated ? 'Updated existing WP Draft! Open editor now?' : 'Saved as new WP Draft! Open editor now?';
              if (window.confirm(msg)) {
                window.open(res.data.edit_url, '_blank');
              }
            } else {
              alert((res && res.data && res.data.message) || 'Could not save draft.');
            }
          }).catch(function () {
            alert('Draft save could not be confirmed. Check WordPress Drafts before retrying.');
            saveDraftBtn.disabled = false;
            saveDraftBtn.textContent = origSaveLabel;
          });
      });
    }

    function analyzeStylometry() {
      var stats = updateCounts();
      var sents = stats.sents;
      var words = stats.words;
      if (!words.length) {
        return { error: 'Paste text to review.' };
      }

      var lengths = sents.map(function (s) { return s.split(/\s+/).filter(Boolean).length; });
      var mean = lengths.reduce(function (a, b) { return a + b; }, 0) / (lengths.length || 1);
      var variance = lengths.reduce(function (a, l) { return a + Math.pow(l - mean, 2); }, 0) / (lengths.length || 1);
      var stdDev = Math.sqrt(variance);
      var burstCV = mean > 0 ? (stdDev / mean) : 0;

      // Count AI clichés in lowercase plain text
      var lower = stats.plain.toLowerCase();
      var hitCliches = [];
      var english = humLangEl && humLangEl.value === 'en' && !/[\p{Script=Arabic}\p{Script=Devanagari}]/u.test(lower);
      var phrases = english ? aiCliches : [];
      phrases.forEach(function (phrase) {
        var escaped = phrase.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        var matches = lower.match(new RegExp('\\b' + escaped, 'g'));
        if (matches && matches.length > 0) {
          hitCliches.push({ phrase: phrase, count: matches.length });
        }
      });
      var totalClicheHits = hitCliches.reduce(function (acc, item) { return acc + item.count; }, 0);

      // Repetitive sentence openers (e.g. starting 3+ sentences with same word)
      var openerCounts = Object.create(null);
      sents.forEach(function (s) {
        var w = (s.trim().split(/\s+/)[0] || '').toLowerCase().replace(/[^\p{L}\p{M}\p{N}]/gu, '');
        if (w.length > 2) openerCounts[w] = (openerCounts[w] || 0) + 1;
      });
      var repeatOpeners = Object.keys(openerCounts).filter(function (k) {
        return openerCounts[k] >= Math.max(3, Math.ceil(sents.length * 0.16));
      });

      var conversational = english && humToneEl && humToneEl.value === 'conversational';
      var voiceNote = conversational && words.length > 150 && !/\b[a-z]+['’](?:t|s|re|ve|ll|d|m)\b/.test(lower);
      var markers = (stats.plain.match(/\[(?:VERIFY|ADD YOUR OWN)\b[^\]]*\]/gi) || []).length;
      var hasListsOrTables = /<(?:ul|ol|table|blockquote)\b/i.test(stats.raw) || /(?:^|\n)\s*[-*\d.]+\s+/m.test(stats.raw);
      var hasNumbers = /\p{Nd}/u.test(stats.plain);
      // An optional pattern index only. Contractions never change the score.
      var aiScore = Math.min(100, Math.min(40, totalClicheHits * 6) + Math.min(30, repeatOpeners.length * 5)
        + (sents.length >= 4 && burstCV < 0.3 ? 30 : 0));

      // Per-paragraph inspection
      var paragraphs = splitParagraphBlocks(stats.raw);
      var paraSignals = paragraphs.map(function (pText) {
        var pl = pText.toLowerCase();
        var pHits = [];
        phrases.forEach(function (ph) {
          if (pl.indexOf(ph) !== -1) pHits.push(ph);
        });
        var pSents = pText.split(/[.!?۔؟।॥]+/).filter(function (x) { return x.trim().length > 2; });
        var pLens = pSents.map(function (x) { return x.trim().split(/\s+/).length; });
        var pFlat = pLens.length >= 3 && (Math.max.apply(null, pLens) - Math.min.apply(null, pLens)) <= 5;
        var level = (pHits.length >= 2 || (pHits.length >= 1 && pFlat)) ? 'high' : ((pHits.length === 1 || pFlat) ? 'med' : 'ok');
        return { text: pText, hits: pHits, flat: pFlat, level: level };
      });

      return {
        aiPct: aiScore,
        voiceNote: voiceNote, markers: markers,
        burstCV: burstCV,
        stdDev: stdDev,
        meanLen: mean,
        hitCliches: hitCliches,
        repeatOpeners: repeatOpeners,
        words: words,
        plain: stats.plain,
        wordCount: words.length,
        headings: stats.headings,
        hasListsOrTables: hasListsOrTables,
        hasNumbers: hasNumbers,
        paraSignals: paraSignals
      };
    }

    function renderScoreUI(stylo, neuralResult) {
      var neural = neuralResult && Number.isFinite(neuralResult.aiPct);
      var shownAi = neural ? neuralResult.aiPct : stylo.aiPct;
      if (aiPctEl) aiPctEl.textContent = shownAi + '/100 ';
      if (aiSourceEl) aiSourceEl.textContent = neural ? (neuralResult.source || 'ONNX sample') : 'Offline pattern index (repeated openings, phrasing, sentence lengths)';
      if (stickyBadgeEl) stickyBadgeEl.textContent = stylo.markers + ' markers · Verify facts manually';
      if (burstNoteEl) burstNoteEl.textContent = 'Mean sentence length ' + stylo.meanLen.toFixed(1) + ' words. Check long sentences for clarity.';
      var bullets = [
        '<li><strong>Factual review pending.</strong> Check claims against sources. ' + stylo.markers + ' unresolved placeholders.</li>',
        '<li><strong>Specificity.</strong> ' + (stylo.hasNumbers ? 'Verify all figures, dates and units.' : 'No figures found. Add concrete examples where useful.') + '</li>',
        '<li><strong>Repetition.</strong> ' + (stylo.repeatOpeners.length ? 'Repeated openings include ' + escapeHtml(stylo.repeatOpeners.slice(0, 8).join(', ')) : 'No frequent sentence opening detected.') + '</li>',
        '<li><strong>Readability.</strong> ' + stylo.wordCount + ' words, ' + stylo.headings + ' subheadings. ' + (stylo.burstCV < 0.35 ? 'Review uniform sentence lengths.' : 'Check the flow between sections.') + '</li>'
      ];
      if (stylo.voiceNote) bullets.push('<li>Conversational English tip. Consider contractions where natural.</li>');
      if (stylo.hitCliches.length) bullets.push('<li>Review stock phrases such as ' + escapeHtml(stylo.hitCliches.slice(0, 6).map(function (hit) { return hit.phrase; }).join(', ')) + '.</li>');
      var rawHtml = inputEl.value || '';
      var hasTable = /<table\b/i.test(rawHtml);
      var hasFaq = /frequently asked|faq/i.test(rawHtml) && /<h3\b/i.test(rawHtml);
      var hasCapsule = /<blockquote\b/i.test(rawHtml);
      var intLinks = (rawHtml.match(new RegExp('<a\\b[^>]+href=["\'](?:\\/(?!\\/)|https?:\\/\\/' + window.location.hostname.replace(/\./g, '\\.') + ')', 'gi')) || []).length;
      bullets.push('<li>Internal links ' + intLinks + ' · Table ' + (hasTable ? 'present' : 'absent') + ' · FAQ ' + (hasFaq ? 'detected' : 'undetected') + ' · Quote ' + (hasCapsule ? 'present' : 'absent') + '</li>');

      if (findingsEl) {
        findingsEl.innerHTML = '<ul style="margin:0 0 0 18px;list-style:disc;">' + bullets.join('') + '</ul>';
      }

      if (heatmapWrap && heatmapBody && stylo.paraSignals.length > 0) {
        heatmapWrap.style.display = 'block';
        heatmapBody.innerHTML = stylo.paraSignals.map(function (p, i) {
          var bg = p.level === 'high' ? '#fef2f2' : (p.level === 'med' ? '#fffbeb' : '#f0fdf4');
          var bd = p.level === 'high' ? '#fecaca' : (p.level === 'med' ? '#fde68a' : '#bbf7d0');
          var tag = p.level === 'high' ? 'Review phrasing' : (p.level === 'med' ? 'Check rhythm' : 'No style flag');
          var extra = p.hits.length ? (' [Clichés: ' + escapeHtml(p.hits.join(', ')) + ']') : (p.flat ? ' [Uniform sentence lengths]' : '');
          return '<div style="margin-bottom:8px;padding:8px;border-radius:6px;background:' + bg + ';border:1px solid ' + bd + ';">'
            + '<strong>P' + (i + 1) + ' (' + tag + ')' + extra + ':</strong> ' + escapeHtml(p.text.slice(0, 260)) + (p.text.length > 260 ? '...' : '') + '</div>';
        }).join('');
      }

      return shownAi;
    }

    if (styloBtn) {
      styloBtn.addEventListener('click', function () {
        var r = analyzeStylometry();
        if (r.error) {
          alert(r.error);
          return;
        }
        renderScoreUI(r, null);
      });
    }

    if (neuralBtn) {
      neuralBtn.addEventListener('click', function () {
        var stylo = analyzeStylometry();
        if (stylo.error) {
          alert(stylo.error);
          return;
        }
        var modelId = onnxModelSel ? onnxModelSel.value : 'onnx-community/chatgpt-detector-roberta-ONNX';
        neuralBtn.disabled = true;
        setProgress(5, 'Preparing browser ONNX neural model (' + modelId + ')...');
        if (neuralStatusEl) {
          neuralStatusEl.style.color = '#1d4ed8';
          neuralStatusEl.textContent = 'Loading browser ONNX model (' + modelId + ')... first run downloads model into browser cache (~130-350MB), then stays instant offline...';
        }

        Promise.resolve().then(function () {
          if (cachedPipelines[modelId]) {
            return cachedPipelines[modelId];
          }
          // Release any previous ONNX pipeline references so switching models does not stack ~1GB in browser RAM.
          Object.keys(cachedPipelines).forEach(function (id) {
            var prior = cachedPipelines[id];
            if (prior && prior.dispose) Promise.resolve(prior.dispose()).catch(function () {});
          });
          cachedPipelines = {};
          var expired = false;
          var loadPromise = import('https://cdn.jsdelivr.net/npm/@huggingface/transformers@3.4.0/+esm').then(function (mod) {
            return mod.pipeline('text-classification', modelId, {
              progress_callback: function (p) {
                if (!expired && p && typeof p.progress === 'number') {
                  var pctDl = Math.round(p.progress);
                  setProgress(Math.max(5, Math.min(55, Math.round(pctDl * 0.55))), 'Downloading ONNX weights: ' + pctDl + '%');
                  if (neuralStatusEl) {
                    neuralStatusEl.textContent = 'Downloading neural model to browser cache: ' + pctDl + '% (' + (p.file || 'weights') + ')';
                  }
                }
              }
            }).then(function (clf) {
              if (expired) { if (clf.dispose) return clf.dispose(); return null; }
              cachedPipelines[modelId] = clf;
              return clf;
            });
          });
          return timed(loadPromise, 60000, 'Model load timed out. Retry or use offline scanning.')
            .catch(function (err) { expired = true; throw err; });
        }).then(function (classifier) {
          var words = stylo.words;
          if (!words || !words.length) throw new Error('No text available for scoring.');
          var chunks = [];
          for (var i = 0; i < words.length; i += 280) {
            chunks.push(words.slice(i, i + 280).join(' '));
          }
          setProgress(60, 'Scoring ' + chunks.length + ' article section(s)...');
          if (neuralStatusEl) {
            neuralStatusEl.textContent = 'Running real RoBERTa neural classification across ' + chunks.length + ' section(s)...';
          }
          return chunks.reduce(function (p, ch, idx) {
            return p.then(function (scores) {
              return timed(classifier(ch, { truncation: true, max_length: 512 }), 45000, 'Scoring timed out. Try a shorter article.').then(function (out) {
                var item = Array.isArray(out) ? out[0] : out;
                var lbl = String((item && item.label) || '').toLowerCase();
                var sc = Number(item && item.score);
                if (!lbl || !Number.isFinite(sc) || sc < 0 || sc > 1) throw new Error('Invalid classifier result.');
                var isAiLbl = (lbl.indexOf('fake') !== -1 || lbl.indexOf('ai') !== -1 || lbl.indexOf('chatgpt') !== -1);
                if (!isAiLbl) {
                  // roberta-large-openai-detector omits id2label: index 0 (LABEL_0) = Fake/AI; others use LABEL_1 = AI.
                  isAiLbl = (modelId.indexOf('roberta-large-openai-detector') !== -1) ? (lbl === 'label_0') : (lbl === 'label_1');
                }
                var aiProb = isAiLbl ? sc : (1 - sc);
                scores.push(aiProb);
                setProgress(60 + Math.round(((idx + 1) / (chunks.length || 1)) * 40), 'Scored section ' + (idx + 1) + ' of ' + chunks.length);
                return scores;
              });
            });
          }, Promise.resolve([]));
        }).then(function (aiProbs) {
          if (!aiProbs.length || updateCounts().plain !== stylo.plain) throw new Error('Text changed or no score returned. Run scan again.');
          var avg = aiProbs.reduce(function (a, b) { return a + b; }, 0) / (aiProbs.length || 1);
          var neuralAiPct = Math.round(avg * 100);
          renderScoreUI(stylo, { aiPct: neuralAiPct });
          neuralBtn.disabled = false;
          setProgress(100, 'Deep Neural Scan complete (' + aiProbs.length + ' sections).');
          if (neuralStatusEl) {
            neuralStatusEl.style.color = '#15803d';
          neuralStatusEl.textContent = 'ONNX style estimate ' + neuralAiPct + '/100 across ' + aiProbs.length + ' sampled sections. Authorship unknown.';
          }
        }).catch(function (err) {
          neuralBtn.disabled = false;
          setProgress(100, 'Browser ONNX failed: ' + (err && err.message ? err.message : 'Error'), true);
          if (neuralStatusEl) {
            neuralStatusEl.style.color = '#b91c1c';
            neuralStatusEl.textContent = 'Browser ONNX failed (network/CORS/RAM): ' + (err && err.message ? err.message : 'Error') + '. Instant Offline Stylometric scan still works below.';
          }
          renderScoreUI(stylo, null);
        });
      });
    }

    function splitForHumanizer(rawText) {
      var str = String(rawText || '').trim();
      var blocks;
      if (/<[a-z][\s\S]*>/i.test(str)) {
        // Only split between complete top-level nodes, never within tables or links.
        var template = document.createElement('template');
        template.innerHTML = str;
        blocks = Array.from(template.content.childNodes).map(function (node) {
          if (node.nodeType === 3) return escapeHtml(node.nodeValue);
          return node.outerHTML || (node.nodeType === 8 ? '<!--' + node.nodeValue + '-->' : '');
        }).filter(function (block) { return block.trim(); });
        if (blocks.some(function (block) { return stripHtml(block).split(/\s+/).length > 650; })) {
          throw new Error('Split long HTML blocks into shorter paragraphs before rewriting.');
        }
      } else {
        blocks = str.split(/\n{2,}/).reduce(function (out, part) {
          // Never cut a marker, a URL or a currency expression in half.
          var words = part.match(/\[(?:VERIFY|ADD YOUR OWN)\b[^\]]*\]\s*|(?:Rs\.?|\p{Sc}|PKR|USD|EUR|GBP|INR)\s+\S+\s*|\S+(?:\s+[%٪])?\s*/giu) || [];
          for (var j = 0; j < words.length; j += 320) out.push(words.slice(j, j + 320).join('').trim());
          return out;
        }, []);
      }
      var chunks = [];
      var buf = '';
      blocks.forEach(function (b) {
        var bWords = b.split(/\s+/).length;
        var curWords = buf ? buf.split(/\s+/).length : 0;
        if (buf && (curWords + bWords) > 320) {
          chunks.push(buf);
          buf = b;
        } else {
          buf = buf ? (buf + '\n\n' + b) : b;
        }
      });
      if (buf) chunks.push(buf);
      return chunks;
    }

    if (remoteScanBtn) {
      remoteScanBtn.addEventListener('click', function () {
        var stylo = analyzeStylometry();
        if (stylo.error) {
          alert(stylo.error);
          return;
        }
        var url = remoteUrlEl ? remoteUrlEl.value.trim() : '';
        if (!url) {
          alert('Enter your uask-ai-detector endpoint URL (e.g. http://127.0.0.1:8000/scan or https://your-space.hf.space/scan).');
          return;
        }
        remoteScanBtn.disabled = true;
        if (neuralStatusEl) {
          neuralStatusEl.style.color = '#1d4ed8';
          neuralStatusEl.textContent = 'Running 3-Model API scan (Desklib v1.01 + RADAR + CoAI RoBERTa v2)...';
        }
        var fd = new FormData();
        fd.append('action', 'uask_remote_neural_scan');
        fd.append('nonce', cfg.nonce);
        fd.append('endpoint', url);
        fd.append('text', stylo.plain);
        fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd })
          .then(function (r) { return r.json(); })
          .then(function (res) {
            remoteScanBtn.disabled = false;
            if (!res || !res.success || !res.data) {
              throw new Error((res && res.data && res.data.message) || 'Remote detector failed');
            }
            var d = res.data;
            if (updateCounts().plain !== stylo.plain) throw new Error('Text changed. Run scan again.');
            renderScoreUI(stylo, { aiPct: Math.round(Number(d.combined_ai_pct)), source: d.truncated ? 'Remote sample (first 1,800 words)' : 'Remote detector' });
            if (neuralStatusEl) {
              neuralStatusEl.style.color = '#15803d';
              neuralStatusEl.textContent = (d.truncated ? 'Sample only (up to 1,800 words). ' : '') + '3-Model API Done — Desklib: ' + d.desklib_ai_pct + '% | RADAR: ' + d.radar_humanized_ai_pct + '% | RoBERTa-v2: ' + (d.coai_ai_pct !== undefined ? d.coai_ai_pct + '%' : 'N/A');
            }
          }).catch(function (err) {
            remoteScanBtn.disabled = false;
            if (neuralStatusEl) {
              neuralStatusEl.style.color = '#b91c1c';
              neuralStatusEl.textContent = 'Remote API error: ' + err.message;
            }
          });
      });
    }

    if (humBtn) {
      humBtn.addEventListener('click', function () {
        var raw = inputEl.value.trim();
        if (!raw) {
          alert('Paste an article on the left first.');
          return;
        }
        var unresolvedPh = raw.match(/\[(?:VERIFY|ADD YOUR OWN)\b[^\]]*\]/gi);
        if (unresolvedPh && unresolvedPh.length > 0) {
          var proceedPh = window.confirm(
            'Warning: ' + unresolvedPh.length + ' unresolved [VERIFY] / [ADD YOUR OWN] editor placeholder(s) found.\n'
            + 'It is recommended to replace placeholders manually before running Humanizer.\n\n'
            + 'Continue anyway (Humanizer will attempt to preserve placeholder brackets)?'
          );
          if (!proceedPh) {
            return;
          }
        }
        var preScan = analyzeStylometry();

        var provider = humProvEl ? humProvEl.value : 'gemini';
        var key = humKeyEl ? humKeyEl.value.trim() : '';

        var chunks;
        try { chunks = splitForHumanizer(raw); } catch (err) { alert(err.message); return; }
        if (!chunks.length) return;
        var model = humModelEl ? humModelEl.value.trim() : '';
        var tone = humToneEl ? humToneEl.value : 'conversational';
        var language = humLangEl ? humLangEl.value : 'en';
        var signature = JSON.stringify([raw, provider, model, tone, language]);
        if (!rewriteState || rewriteState.signature !== signature) {
          rewriteState = { signature: signature, done: [] };
        }
        var completed = rewriteState.done;
        humBtn.disabled = true;
        if (beforeAfterEl) beforeAfterEl.style.display = 'none';
        setProgress(Math.max(4, Math.round(100 / (chunks.length * 2 + 1))), 'Starting Humanize (' + chunks.length + ' chunks via ' + provider + ')...');

        var pause = function (ms) {
          return new Promise(function (resolve) { setTimeout(resolve, ms); });
        };

        chunks.reduce(function (chain, ch, idx) {
          return chain.then(function (outArr) {
            if (idx < completed.length) return outArr;
            if (inputEl.value.trim() !== raw) throw new Error('Source text changed. Review before restarting.');
            var startPct = Math.max(5, Math.round((idx / chunks.length) * 100));
            setProgress(startPct, 'Humanizing chunk ' + (idx + 1) + ' of ' + chunks.length + ' (' + provider + ')...');
            if (humStatusEl) {
              humStatusEl.style.color = '#1d4ed8';
              humStatusEl.textContent = 'Humanizing chunk ' + (idx + 1) + ' of ' + chunks.length + ' (' + provider + ')...';
            }
            var sendHumanizeChunk = function (attempt) {
              attempt = attempt || 1;
              var fd = new FormData();
              fd.append('action', 'uask_humanize_chunk');
              fd.append('nonce', cfg.nonce);
              fd.append('provider', provider);
              fd.append('api_key', key);
              fd.append('model', model);
              fd.append('tone', tone);
              fd.append('language', language);
              fd.append('text', ch);

              var ctrl = window.AbortController ? new AbortController() : null;
              var request = fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd, signal: ctrl ? ctrl.signal : undefined });
              return timed(request.then(function (r) { return r.json(); }), 35000, 'Request timed out', ctrl)
                .then(function (res) {
                  if (!res || !res.success || !res.data || !res.data.html) {
                    var msg = (res && res.data && res.data.message) ? res.data.message : ('Chunk ' + (idx + 1) + ' failed');
                  var failure = new Error('Chunk ' + (idx + 1) + '. ' + msg);
                  failure.protectedChange = res && res.data && res.data.code === 'uask_protected_change';
                  throw failure;
                  }
                  outArr.push(res.data.html);
                  var donePct = Math.round(((idx + 1) / chunks.length) * 100);
                  setProgress(donePct, 'Completed chunk ' + (idx + 1) + ' of ' + chunks.length);
                  if (idx < chunks.length - 1) {
                    return pause(350).then(function () { return outArr; });
                  }
                  return outArr;
                }).catch(function (err) {
                if (err.protectedChange || attempt >= 3 || /API key|placeholder|unauthorized/i.test(err.message || '')) throw err;
                  return pause(2000 * attempt).then(function () { return sendHumanizeChunk(attempt + 1); });
                });
            };
            return sendHumanizeChunk(1);
          });
        }, Promise.resolve(completed)).then(function (results) {
          if (inputEl.value.trim() !== raw) throw new Error('Source text changed. Review before restarting.');
          rewriteState = null;
          var rewritten = results.join('\n\n');
          inputEl.value = rewritten;
        resetReview();
          var postScan = analyzeStylometry();
        if (!postScan.error) renderScoreUI(postScan, null);
        humBtn.disabled = false;
        var depthRatio = preScan.wordCount ? Math.round(100 * (postScan.wordCount || 0) / preScan.wordCount) : 0;
        setProgress(100, 'Rewrite complete. Review meaning and sources.');
        if (humStatusEl) {
          humStatusEl.style.color = '#15803d';
          humStatusEl.textContent = 'Checked protected values across ' + chunks.length + ' chunks. Verify the wording manually.';
        }
        if (beforeAfterEl) {
          beforeAfterEl.style.display = 'block';
          beforeAfterEl.textContent = 'Word count after editing is ' + depthRatio + '% of the original. This measures length only.';
        }
        }).catch(function (err) {
          humBtn.disabled = false;
          setProgress(100, 'Stopped: ' + (err && err.message ? err.message : 'Request failed'), true);
          if (humStatusEl) {
            humStatusEl.style.color = '#b91c1c';
            humStatusEl.textContent = (err.message || 'Request failed') + ' Completed ' + completed.length + '/' + chunks.length + '. Click Humanize again with the same text and settings to resume in this tab.';
          }
        });
      });
    }
  });
})();
