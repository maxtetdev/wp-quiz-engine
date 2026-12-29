(function () {
  function escH(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function initGapfill(root) {
    if (!root || root.dataset.wqeGapfillInit) return;
    root.dataset.wqeGapfillInit = '1';

    var idText = 'wqe_gapfill_text';
    var idFbOk = 'wqe_gapfill_fb_ok';

    function read(id) {
      if (window.tinymce && tinymce.get(id) && !tinymce.get(id).isHidden()) {
        return tinymce.get(id).getContent({ format: 'html' });
      }
      var ta = document.getElementById(id);
      return ta ? ta.value : '';
    }

    var RE_INPUT = /\*([^*\n<]+)\*/g;
    var RE_SELECT = /\{\{([^}\n<]+)\}\}/g;

    function countGaps(html) {
      var n = 0, re;
      re = new RegExp(RE_INPUT.source, 'g');  while (re.exec(html) !== null) n++;
      re = new RegExp(RE_SELECT.source, 'g'); while (re.exec(html) !== null) n++;
      return n;
    }

    function renderPreview(html) {
      return html
        .replace(RE_INPUT, function(_, inner){
          var alts = String(inner).split('|').map(function(s){ return s.trim(); }).filter(Boolean);
          var text = alts.join(' | ');
          return '<span class="wqe-gap-preview-box is-correct" title="правильные: ' + escH(text) + '">' + escH(text) + '</span>';
        })
        .replace(RE_SELECT, function(_, inner){
          var opts = String(inner).split('|').map(function(s){ return s.trim(); }).filter(Boolean);
          var first = opts[0] || '…';
          return '<span class="wqe-gap-preview-select is-correct" title="правильный: ' + escH(first) + '">' + escH(first) + ' ▾</span>';
        });
    }

    function updateCount() {
      var n = countGaps(read(idText));
      var num = root.querySelector('.wqe-gap-count b');
      if (!num) return;
      num.textContent = String(n);
      num.parentNode.classList.toggle('is-empty', n === 0);
      if (window.WQE_PREVIEW && window.WQE_PREVIEW.isOpen && window.WQE_PREVIEW.isOpen()) {
        window.WQE_PREVIEW.refresh(true);
      }
    }

    function viewHtml() {
      var text = read(idText).trim();
      if (!text) return '';

      var promptInput = root.querySelector('input[name="wqe_form[prompt]"]');
      var prompt = promptInput ? promptInput.value.trim() : '';
      var fb = read(idFbOk).trim();

      var out = '';
      if (prompt) out += '<div class="wqe-gapfill-preview-item">' + prompt + '</div>';
      out += '<div class="wqe-gapfill-preview-item">' + renderPreview(text) + '</div>';
      out += '<div class="wqe-gap-preview-legend"><span class="sw"></span>правильные пропуски</div>';
      if (fb) out += '<div class="wqe-mcq-preview-feedback"><em>Фидбэк (верно):</em> ' + fb + '</div>';
      return out;
    }

    function setupPreview() {
      if (!window.WQE_PREVIEW || typeof window.WQE_PREVIEW.addRenderer !== 'function') return false;
      if (!window._wqeGapfillView) {
        window._wqeGapfillView = function () {
          try { return window._wqeGapfillViewImpl ? window._wqeGapfillViewImpl() : ''; }
          catch (e) { return ''; }
        };
      }
      window._wqeGapfillViewImpl = viewHtml;
      var list = window.WQE_PREVIEW.renderers || [];
      var has = false;
      for (var i = 0; i < list.length; i++) {
        if (list[i] === window._wqeGapfillView) { has = true; break; }
      }
      if (!has) {
        window.WQE_PREVIEW.addRenderer(window._wqeGapfillView);
      } else if (typeof window.WQE_PREVIEW.isOpen === 'function' && window.WQE_PREVIEW.isOpen()) {
        window.WQE_PREVIEW.refresh(true);
      }
      return true;
    }

    function bind() {
      var ta = document.getElementById(idText);
      if (ta && !ta.dataset.wqeGapfillBound) {
        ta.dataset.wqeGapfillBound = '1';
        ta.addEventListener('input', updateCount);
        ta.addEventListener('change', updateCount);
      }
      if (window.tinymce) {
        var ed = tinymce.get(idText);
        if (ed && !ed._wqeGapfillBound) {
          ed._wqeGapfillBound = true;
          ed.on('keyup change input undo redo', updateCount);
        }
      }
      updateCount();
    }

    if (!setupPreview()) {
      var tries = 0;
      var timer = setInterval(function(){
        if (setupPreview() || ++tries > 40) clearInterval(timer);
      }, 100);
    }

    if (window.tinymce && typeof tinymce.on === 'function') {
      tinymce.on('AddEditor', function(e){
        if (e && e.editor && e.editor.id === idText) {
          bind();
          setupPreview();
        }
      });
    }

    bind();
    setTimeout(bind, 300);
    setTimeout(bind, 1200);
  }

  function initAll() {
    var roots = document.querySelectorAll('.wqe-form-gapfill');
    for (var i = 0; i < roots.length; i++) initGapfill(roots[i]);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAll);
  } else {
    initAll();
  }
})();
