(function () {
  function initDragwordsAdmin(root) {
    if (!root || root.dataset.wqeDragInit) return;
    root.dataset.wqeDragInit = '1';

    var postId = parseInt(root.id.replace('wqe-dragwords-form-', ''), 10);
    var wrap = document.getElementById('wqe-distractors-' + postId);
    var add = root.querySelector('.wqe-add-distractor');

    var ID_TEXT   = 'wqe_dragwords_text';
    var ID_PROMPT = 'wqe_dragwords_prompt';

    if (wrap && add) {
      var counter = wrap.querySelectorAll('.wqe-distractor-row').length;

      add.addEventListener('click', function () {
        var i = counter++;
        var p = document.createElement('p');
        p.className = 'wqe-distractor-row';
        p.innerHTML = '<input type="text" name="wqe_form[distractors][' + i + ']" value=""> '
                    + '<button type="button" class="button wqe-remove-distractor" aria-label="Удалить">×</button>';
        wrap.appendChild(p);
        refreshPreview(true);
      });

      wrap.addEventListener('click', function (e) {
        var btn = e.target.closest('.wqe-remove-distractor');
        if (btn) { btn.closest('.wqe-distractor-row').remove(); refreshPreview(true); }
      });

      wrap.addEventListener('input', function () { refreshPreview(); });
    }

    function readEditor(id) {
      if (window.tinymce && tinymce.get(id)) {
        var ed = tinymce.get(id);
        if (ed && !ed.isHidden()) {
          try { return ed.getContent({ format: 'html' }); } catch (_) {}
        }
      }
      var ta = document.getElementById(id);
      return ta ? ta.value : '';
    }

    function stripMarks(s) {
      s = String(s == null ? '' : s);
      while (s.length && (s.charAt(0) === ' ' || s.charAt(0) === '\t' || s.charAt(0) === '*' || s.charAt(0) === '[')) s = s.slice(1);
      while (s.length && (s.charAt(s.length - 1) === ' ' || s.charAt(s.length - 1) === '\t' || s.charAt(s.length - 1) === '*' || s.charAt(s.length - 1) === ']')) s = s.slice(0, -1);
      return s.trim();
    }

    function readDistractors() {
      var out = [];
      if (!wrap) return out;
      wrap.querySelectorAll('input[name^="wqe_form[distractors]"]').forEach(function (inp) {
        var v = stripMarks(inp.value);
        if (v) out.push(v);
      });
      return out;
    }

    function escH(s) {
      return String(s == null ? '' : s)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
    }

    function buildPreview() {
      var text = readEditor(ID_TEXT).trim();
      var prompt = readEditor(ID_PROMPT).trim();
      if (!text && !prompt) return '';

      var body = text.replace(/\*+([^*\n<]+)\*+/g, function () {
        return '<span class="wqe-gap-preview-box">___</span>';
      });

      var html = '';
      if (prompt) html += '<div class="wqe-gapfill-preview-item">' + prompt + '</div>';
      html += '<div class="wqe-gapfill-preview-item">' + body + '</div>';

      var items = [];
      var seen = {};
      var re = /\*+([^*\n<]+)\*+/g;
      var m;
      while ((m = re.exec(text)) !== null) {
        var w = m[1].trim();
        if (w && !seen[w]) { seen[w] = 1; items.push({ text: w, correct: true }); }
      }
      readDistractors().forEach(function (d) {
        if (d && !seen[d]) { seen[d] = 1; items.push({ text: d, correct: false }); }
      });

      if (items.length) {
        var chips = items.map(function (it) {
          var cls = 'wqe-gap-preview-select ' + (it.correct ? 'is-correct' : 'is-wrong');
          var title = it.correct ? 'правильный' : 'дистрактор';
          return '<span class="' + cls + '" style="cursor:default;border-style:solid" title="' + title + '">' + escH(it.text) + '</span>';
        }).join(' ');
        html += '<div class="wqe-gapfill-preview-item" style="margin-top:.5rem"><div style="font-size:.85em;opacity:.7;margin-bottom:.3rem">Банк слов:</div>' + chips + '<div class="wqe-dragwords-legend"><span class="sw g"></span>правильные&nbsp;&nbsp;<span class="sw r"></span>дистракторы</div></div>';
      } else {
        html += '<div class="wqe-gapfill-preview-item" style="opacity:.6">Банк пуст.</div>';
      }

      if (root) {
        var meta = [];
        var pEl = root.querySelector('input[name="wqe_form[points]"]');
        if (pEl) { var pV = parseFloat(pEl.value) || 0; if (pV > 0) meta.push('Баллов: ' + pV); }
        if (meta.length) {
          html += '<div class="wqe-gapfill-preview-item" style="font-size:.85em;opacity:.75">' + meta.join(' · ') + '</div>';
        }
      }
      return html;
    }

    function refreshPreview(force) {
      if (!window.WQE_PREVIEW || typeof window.WQE_PREVIEW.refresh !== 'function') return;
      var open = typeof window.WQE_PREVIEW.isOpen === 'function' && window.WQE_PREVIEW.isOpen();
      if (force || open) {
        try { window.WQE_PREVIEW.refresh(!!force); } catch (e) {}
      }
    }

    function registerPreview() {
      if (!window.WQE_PREVIEW || typeof window.WQE_PREVIEW.addRenderer !== 'function') return false;
      window._wqeDragwordsView = buildPreview;
      var list = window.WQE_PREVIEW.renderers || [];
      if (list.indexOf(window._wqeDragwordsView) === -1) {
        window.WQE_PREVIEW.addRenderer(window._wqeDragwordsView);
      }
      refreshPreview(true);
      return true;
    }

    function bindField(id) {
      var ta = document.getElementById(id);
      if (ta && !ta.dataset.wqeDragBound) {
        ta.dataset.wqeDragBound = '1';
        ta.addEventListener('input', function () { refreshPreview(); });
        ta.addEventListener('change', function () { refreshPreview(); });
      }
      if (window.tinymce) {
        var ed = tinymce.get(id);
        if (ed && !ed._wqeDragBound) {
          ed._wqeDragBound = true;
          ed.on('keyup change input undo redo NodeChange SetContent', function () { refreshPreview(); });
          try { ed.on('paste', function () { setTimeout(function () { refreshPreview(); }, 50); }); } catch (_) {}
        }
      }
    }

    function bindToggles() {
      if (!root) return;
      ['wqe_form[points]', 'wqe_form[highlight]', 'wqe_form[show_retry]'].forEach(function (n) {
        var el = root.querySelector('input[name="' + n + '"]');
        if (el && !el.dataset.wqeNumBound) {
          el.dataset.wqeNumBound = '1';
          el.addEventListener('input', function () { refreshPreview(); });
          el.addEventListener('change', function () { refreshPreview(); });
        }
      });
    }

    function bindAll() {
      if (window.tinymce && Array.isArray(tinymce.editors)) {
        tinymce.editors.forEach(function (ed) {
          if (ed && (ed.id === ID_TEXT || ed.id === ID_PROMPT)) bindField(ed.id);
        });
      }
      bindField(ID_TEXT);
      bindField(ID_PROMPT);
      bindToggles();
      refreshPreview();
    }

    bindAll();
    registerPreview();

    var tries = 0;
    var iv = setInterval(function () {
      tries++;
      registerPreview();
      bindAll();
      if (tries >= 25) clearInterval(iv);
    }, 400);
  }

  function initAll() {
    document.querySelectorAll('.wqe-form-dragwords').forEach(initDragwordsAdmin);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAll);
  } else {
    initAll();
  }
})();
