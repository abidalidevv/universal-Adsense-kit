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
    var humanPctEl = document.getElementById('uask-human-pct');
    var burstNoteEl = document.getElementById('uask-burstiness-note');
    var aiBarEl = document.getElementById('uask-ai-bar');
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
    var lastScanScore = null;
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
      var sents = plain ? plain.split(/[.!?۔؟]+/).map(function (s) { return s.trim(); }).filter(function (s) { return s.length > 2; }) : [];
      var headings = (raw.match(/<h[23]\b/gi) || []).length;
      if (countsEl) {
        countsEl.textContent = words.length + ' words · ' + sents.length + ' sentences · ' + headings + ' H2/H3 headings';
      }
      return { raw: raw, plain: plain, words: words, sents: sents, headings: headings };
    }

    inputEl.addEventListener('input', updateCounts);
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
          updateCounts();
        } catch (e) {}
      });
    }

    if (clearBtn) {
      clearBtn.addEventListener('click', function () {
        inputEl.value = '';
        if (titleEl) titleEl.value = '';
        activeDraftId = 0;
        updateCounts();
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
            saveDraftBtn.disabled = false;
            saveDraftBtn.textContent = origSaveLabel;
          });
      });
    }

    function analyzeStylometry() {
      var stats = updateCounts();
      var sents = stats.sents;
      var words = stats.words;
      if (words.length < 30) {
        return { error: 'Please paste at least 30 words to scan reliably.' };
      }

      var lengths = sents.map(function (s) { return s.split(/\s+/).filter(Boolean).length; });
      var mean = lengths.reduce(function (a, b) { return a + b; }, 0) / (lengths.length || 1);
      var variance = lengths.reduce(function (a, l) { return a + Math.pow(l - mean, 2); }, 0) / (lengths.length || 1);
      var stdDev = Math.sqrt(variance);
      var burstCV = mean > 0 ? (stdDev / mean) : 0;

      // Count AI clichés in lowercase plain text
      var lower = stats.plain.toLowerCase();
      var hitCliches = [];
      aiCliches.forEach(function (phrase) {
        var escaped = phrase.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        var matches = lower.match(new RegExp('\\b' + escaped, 'g'));
        if (matches && matches.length > 0) {
          hitCliches.push({ phrase: phrase, count: matches.length });
        }
      });
      var totalClicheHits = hitCliches.reduce(function (acc, item) { return acc + item.count; }, 0);

      // Repetitive sentence openers (e.g. starting 3+ sentences with same word)
      var openerCounts = {};
      sents.forEach(function (s) {
        var w = (s.trim().split(/\s+/)[0] || '').toLowerCase().replace(/[^a-z0-9]/g, '');
        if (w.length > 2) openerCounts[w] = (openerCounts[w] || 0) + 1;
      });
      var repeatOpeners = Object.keys(openerCounts).filter(function (k) {
        return openerCounts[k] >= Math.max(3, Math.ceil(sents.length * 0.16));
      });

      // Contractions & conversational markers (humans use these naturally in EN prose)
      var contractions = (lower.match(/\b[a-z]+'(?:t|s|re|ve|ll|d|m)\b/g) || []).length;
      var hasListsOrTables = /<(?:ul|ol|table|blockquote)\b/i.test(stats.raw) || /(?:^|\n)\s*[-*\d.]+\s+/m.test(stats.raw);
      var hasNumbers = /\b\d+(?:\.\d+)?%?\b/.test(stats.plain);

      // Compute weighted Stylometric AI Footprint % (0..95)
      var aiScore = 25;
      if (burstCV < 0.30) aiScore += 28;
      else if (burstCV < 0.42) aiScore += 15;
      else if (burstCV > 0.52) aiScore -= 12;

      aiScore += Math.min(32, totalClicheHits * 6);
      aiScore += Math.min(12, repeatOpeners.length * 5);
      if (contractions === 0 && words.length > 150) aiScore += 8;
      if (words.length >= 800 && stats.headings >= 3 && hasListsOrTables) aiScore -= 6;
      aiScore = Math.max(4, Math.min(96, Math.round(aiScore)));

      // Per-paragraph inspection
      var paragraphs = splitParagraphBlocks(stats.raw);
      var paraSignals = paragraphs.map(function (pText) {
        var pl = pText.toLowerCase();
        var pHits = [];
        aiCliches.forEach(function (ph) {
          if (pl.indexOf(ph) !== -1) pHits.push(ph);
        });
        var pSents = pText.split(/[.!?۔؟]+/).filter(function (x) { return x.trim().length > 2; });
        var pLens = pSents.map(function (x) { return x.trim().split(/\s+/).length; });
        var pFlat = pLens.length >= 3 && (Math.max.apply(null, pLens) - Math.min.apply(null, pLens)) <= 5;
        var level = (pHits.length >= 2 || (pHits.length >= 1 && pFlat)) ? 'high' : ((pHits.length === 1 || pFlat) ? 'med' : 'ok');
        return { text: pText, hits: pHits, flat: pFlat, level: level };
      });

      return {
        aiPct: aiScore,
        humanPct: 100 - aiScore,
        burstCV: burstCV,
        stdDev: stdDev,
        meanLen: mean,
        hitCliches: hitCliches,
        repeatOpeners: repeatOpeners,
        wordCount: words.length,
        headings: stats.headings,
        hasListsOrTables: hasListsOrTables,
        hasNumbers: hasNumbers,
        paraSignals: paraSignals
      };
    }

    function renderScoreUI(stylo, neuralResult) {
      var shownAi = stylo.aiPct;
      var labelSrc = 'Offline Stylometric Scanner (Burstiness + 60+ Clichés)';
      if (neuralResult && typeof neuralResult.aiPct === 'number') {
        shownAi = Math.round((stylo.aiPct * 0.35) + (neuralResult.aiPct * 0.65));
        labelSrc = 'Combined: RoBERTa Neural (' + neuralResult.aiPct + '%) + Stylometric (' + stylo.aiPct + '%)';
      }
      var shownHuman = Math.max(0, 100 - shownAi);

      if (aiPctEl) {
        aiPctEl.textContent = shownAi + '%';
        aiPctEl.style.color = shownAi >= 60 ? '#b91c1c' : (shownAi >= 35 ? '#b45309' : '#15803d');
      }
      if (humanPctEl) {
        humanPctEl.textContent = shownHuman + '%';
        humanPctEl.style.color = shownHuman >= 65 ? '#15803d' : (shownHuman >= 40 ? '#b45309' : '#b91c1c');
      }
      if (aiSourceEl) aiSourceEl.textContent = labelSrc;
      if (stickyBadgeEl) {
        stickyBadgeEl.textContent = 'AI: ' + shownAi + '% | Human: ' + shownHuman + '%';
        stickyBadgeEl.style.borderColor = shownAi >= 60 ? '#dc2626' : (shownAi >= 35 ? '#d97706' : '#16a34a');
      }
      if (burstNoteEl) {
        burstNoteEl.textContent = 'Avg sentence: ' + stylo.meanLen.toFixed(1) + 'w | Spread (Burstiness CV): ' + stylo.burstCV.toFixed(2);
      }
      if (aiBarEl) {
        aiBarEl.style.width = shownAi + '%';
        aiBarEl.style.background = shownAi >= 60 ? '#dc2626' : (shownAi >= 35 ? '#d97706' : '#16a34a');
      }

      var bullets = [];
      if (stylo.hitCliches.length > 0) {
        var topHits = stylo.hitCliches.slice(0, 8).map(function (c) { return '<code>' + escapeHtml(c.phrase) + '</code> (' + c.count + 'x)'; }).join(', ');
        bullets.push('<li style="color:#991b1b;"><strong>Robotic AI Clichés Found:</strong> ' + topHits + '</li>');
      } else {
        bullets.push('<li style="color:#166534;"><strong>Zero Banned AI Buzzwords:</strong> Clean conversational vocabulary.</li>');
      }

      if (stylo.burstCV < 0.35) {
        bullets.push('<li style="color:#92400e;"><strong>Flat Sentence Rhythm (Low Burstiness ' + stylo.burstCV.toFixed(2) + '):</strong> Sentences are too uniform in length. Mix short 5-word punches with detailed sentences.</li>');
      } else {
        bullets.push('<li style="color:#166534;"><strong>Good Sentence Rhythm (Burstiness ' + stylo.burstCV.toFixed(2) + '):</strong> Varied short and long sentence structure.</li>');
      }

      if (stylo.repeatOpeners.length > 0) {
        bullets.push('<li style="color:#92400e;"><strong>Repetitive Sentence Starters:</strong> Overused opener words: <code>' + escapeHtml(stylo.repeatOpeners.join(', ')) + '</code></li>');
      }

      if (stylo.wordCount < 800) {
        bullets.push('<li style="color:#92400e;"><strong>AdSense Depth Tip:</strong> Article is ' + stylo.wordCount + ' words. Aim for 800+ words with 3+ <code>&lt;h2&gt;</code> subheadings for review posts.</li>');
      } else {
        bullets.push('<li style="color:#166534;"><strong>Word Count Strong:</strong> ' + stylo.wordCount + ' words, ' + stylo.headings + ' subheadings.</li>');
      }

      var rawHtml = inputEl.value || '';
      var hasTable = /<table\b/i.test(rawHtml);
      var hasFaq = /frequently asked|faq/i.test(rawHtml) && /<h3\b/i.test(rawHtml);
      var hasCapsule = /<blockquote\b/i.test(rawHtml);
      var intLinks = (rawHtml.match(new RegExp('<a\\b[^>]+href=["\'](?:\\/(?!\\/)|https?:\\/\\/' + window.location.hostname.replace(/\./g, '\\.') + ')', 'gi')) || []).length;
      bullets.push('<li style="color:#334155;"><strong>AdSense &amp; AIO Signals:</strong> Capsule: <b>' + (hasCapsule ? 'Yes' : 'No') + '</b> &middot; Comparison Table: <b>' + (hasTable ? 'Yes' : 'No') + '</b> &middot; FAQ Schema Ready: <b>' + (hasFaq ? 'Yes' : 'No') + '</b> &middot; Internal Links: <b>' + intLinks + '</b></li>');

      if (findingsEl) {
        findingsEl.innerHTML = '<ul style="margin:0 0 0 18px;list-style:disc;">' + bullets.join('') + '</ul>';
      }

      if (heatmapWrap && heatmapBody && stylo.paraSignals.length > 0) {
        heatmapWrap.style.display = 'block';
        heatmapBody.innerHTML = stylo.paraSignals.map(function (p, i) {
          var bg = p.level === 'high' ? '#fef2f2' : (p.level === 'med' ? '#fffbeb' : '#f0fdf4');
          var bd = p.level === 'high' ? '#fecaca' : (p.level === 'med' ? '#fde68a' : '#bbf7d0');
          var tag = p.level === 'high' ? 'AI-Heavy' : (p.level === 'med' ? 'Slightly Flat' : 'Natural');
          var extra = p.hits.length ? (' [Clichés: ' + escapeHtml(p.hits.join(', ')) + ']') : (p.flat ? ' [Uniform sentence lengths]' : '');
          return '<div style="margin-bottom:8px;padding:8px;border-radius:6px;background:' + bg + ';border:1px solid ' + bd + ';">'
            + '<strong>P' + (i + 1) + ' (' + tag + ')' + extra + ':</strong> ' + escapeHtml(p.text.slice(0, 260)) + (p.text.length > 260 ? '...' : '') + '</div>';
        }).join('');
      }

      lastScanScore = shownAi;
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
          cachedPipelines = {};
          var loadPromise = import('https://cdn.jsdelivr.net/npm/@huggingface/transformers@3.4.0/+esm').then(function (mod) {
            return mod.pipeline('text-classification', modelId, {
              progress_callback: function (p) {
                if (p && typeof p.progress === 'number') {
                  var pctDl = Math.round(p.progress);
                  setProgress(Math.max(5, Math.min(55, Math.round(pctDl * 0.55))), 'Downloading ONNX weights: ' + pctDl + '%');
                  if (neuralStatusEl) {
                    neuralStatusEl.textContent = 'Downloading neural model to browser cache: ' + pctDl + '% (' + (p.file || 'weights') + ')';
                  }
                }
              }
            }).then(function (clf) {
              cachedPipelines[modelId] = clf;
              return clf;
            });
          });
          var timeoutPromise = new Promise(function (_, reject) {
            setTimeout(function () {
              reject(new Error('Model download/load timed out after 60s. Use Instant Offline Stylometry or Remote 3-Model Colab URL.'));
            }, 60000);
          });
          return Promise.race([loadPromise, timeoutPromise]);
        }).then(function (classifier) {
          var words = stylo.words || [];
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
              return classifier(ch).then(function (out) {
                var item = Array.isArray(out) ? out[0] : out;
                var lbl = String((item && item.label) || '').toLowerCase();
                var sc = Number((item && item.score) || 0.5);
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
          var avg = aiProbs.reduce(function (a, b) { return a + b; }, 0) / (aiProbs.length || 1);
          var neuralAiPct = Math.round(avg * 100);
          renderScoreUI(stylo, { aiPct: neuralAiPct });
          neuralBtn.disabled = false;
          setProgress(100, 'Deep Neural Scan complete (' + aiProbs.length + ' sections).');
          if (neuralStatusEl) {
            neuralStatusEl.style.color = '#15803d';
            neuralStatusEl.textContent = 'Neural scan complete (' + aiProbs.length + ' sections scored). RoBERTa AI probability: ' + neuralAiPct + '%.';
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
      var blocks = str.split(/\n{2,}|(?=<h[23]\b)/i).map(function (b) { return b.trim(); }).filter(Boolean);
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
            renderScoreUI(stylo, { aiPct: Math.round(Number(d.combined_ai_pct || 0)) });
            if (neuralStatusEl) {
              neuralStatusEl.style.color = '#15803d';
              neuralStatusEl.textContent = '3-Model API Done — Desklib: ' + d.desklib_ai_pct + '% | RADAR: ' + d.radar_humanized_ai_pct + '% | RoBERTa-v2: ' + (d.coai_ai_pct !== undefined ? d.coai_ai_pct + '%' : 'N/A');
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
        var prevAi = preScan.error ? lastScanScore : preScan.aiPct;

        var provider = humProvEl ? humProvEl.value : 'gemini';
        var key = humKeyEl ? humKeyEl.value.trim() : '';

        var chunks = splitForHumanizer(raw);
        humBtn.disabled = true;
        if (beforeAfterEl) beforeAfterEl.style.display = 'none';
        setProgress(Math.max(4, Math.round(100 / (chunks.length * 2 + 1))), 'Starting Humanize (' + chunks.length + ' chunks via ' + provider + ')...');

        var pause = function (ms) {
          return new Promise(function (resolve) { setTimeout(resolve, ms); });
        };

        chunks.reduce(function (chain, ch, idx) {
          return chain.then(function (outArr) {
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
              fd.append('model', humModelEl ? humModelEl.value.trim() : '');
              fd.append('tone', humToneEl ? humToneEl.value : 'conversational');
              fd.append('language', humLangEl ? humLangEl.value : 'en');
              fd.append('text', ch);

              return fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                  if (!res || !res.success || !res.data || !res.data.html) {
                    var msg = (res && res.data && res.data.message) ? res.data.message : ('Chunk ' + (idx + 1) + ' failed');
                    if (attempt < 3 && !/API key|placeholder/i.test(msg)) {
                      return pause(2000 * attempt).then(function () { return sendHumanizeChunk(attempt + 1); });
                    }
                    throw new Error(msg);
                  }
                  outArr.push(res.data.html);
                  var donePct = Math.round(((idx + 1) / chunks.length) * 100);
                  setProgress(donePct, 'Completed chunk ' + (idx + 1) + ' of ' + chunks.length);
                  if (idx < chunks.length - 1) {
                    return pause(350).then(function () { return outArr; });
                  }
                  return outArr;
                });
            };
            return sendHumanizeChunk(1);
          });
        }, Promise.resolve([])).then(function (results) {
          var rewritten = results.join('\n\n');
          inputEl.value = rewritten;
          var postScan = analyzeStylometry();
          var afterAi = postScan.error ? null : renderScoreUI(postScan, null);
          humBtn.disabled = false;
          var depthRatio = preScan.wordCount > 0 ? Math.round((postScan.wordCount / preScan.wordCount) * 100) : 100;
          var meaningOk = (!postScan.error && depthRatio >= 75 && postScan.headings >= Math.min(preScan.headings, 2));
          setProgress(100, 'Humanized ' + chunks.length + ' chunks — fresh AI meter updated!');
          if (humStatusEl) {
            humStatusEl.style.color = '#15803d';
            humStatusEl.textContent = 'Done! Rewritten in ' + chunks.length + ' chunks (' + postScan.wordCount + ' words, ' + depthRatio + '% depth retained). Click Deep Neural Scan to verify neural score too!';
          }
          if (beforeAfterEl && prevAi !== null && afterAi !== null) {
            beforeAfterEl.style.display = 'block';
            beforeAfterEl.textContent = 'Fresh Re-Scan (Before vs After): AI ' + prevAi + '% -> ' + afterAi + '% | Meaning & Depth Retained: ' + depthRatio + '% (' + (meaningOk ? 'Strong Helpful Structure' : 'Review length/headings') + ')';
          }
        }).catch(function (err) {
          humBtn.disabled = false;
          setProgress(100, 'Stopped: ' + (err && err.message ? err.message : 'Request failed'), true);
          if (humStatusEl) {
            humStatusEl.style.color = '#b91c1c';
            humStatusEl.textContent = 'Error: ' + (err && err.message ? err.message : 'Request failed') + ' (Tip: Save your API key in Universal Kit -> AI & Detector APIs).';
          }
        });
      });
    }
  });
})();
