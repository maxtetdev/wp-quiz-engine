(function () {
  if (window.WQE_PREVIEW) return;

  var root = null, body = null, tabBtn = null;
  var renderers = [];
  var isOpen = false;

  var SKIP_TAGS = /^(INPUT|SELECT|TEXTAREA|SCRIPT|STYLE|CODE|PRE|KBD|SAMP)$/;

  function walkMath(node) {
    if (!window.katex) return;
    [...node.childNodes].forEach(function (n) {
      if (n.nodeType === 3) {
        var src = n.nodeValue;
        if (!src || src.indexOf('$') === -1) return;
        var html = src
          .replace(/\$\$([\s\S]+?)\$\$/g, function (_, t) { return katex.renderToString(t, { displayMode: true, throwOnError: false }); })
          .replace(/\$([^$\n]+?)\$/g,      function (_, t) { return katex.renderToString(t, { throwOnError: false }); });
        if (html !== src) {
          var tmp = document.createElement('span');
          tmp.innerHTML = html;
          while (tmp.firstChild) n.parentNode.insertBefore(tmp.firstChild, n);
          n.parentNode.removeChild(n);
        }
      } else if (n.nodeType === 1 && !SKIP_TAGS.test(n.tagName)) {
        walkMath(n);
      }
    });
  }

  function ensureDom() {
    if (root) return;
    if (!document.getElementById('wqe-admin-css')) {
      var st = document.createElement('style');
      st.id = 'wqe-admin-css';
      st.textContent =
        '.wqe-prev-tab{position:fixed;right:0;bottom:120px;z-index:100000;' +
          'writing-mode:vertical-rl;transform:rotate(180deg);' +
          'background:#2563eb;color:#fff;border:1px solid #1d4ed8;border-right:0;' +
          'border-radius:6px 0 0 6px;padding:.9rem .55rem;cursor:pointer;font:inherit;font-size:12px;' +
          'letter-spacing:.05em;box-shadow:-2px 0 10px rgba(37,99,235,.35);}' +
        '.wqe-prev-tab:hover{background:#1d4ed8;}' +
        '.wqe-prev-tab:focus{outline:2px solid #93c5fd;outline-offset:2px;}' +
        '.wqe-prev-panel{position:fixed;right:0;top:0;bottom:0;width:480px;max-width:92vw;z-index:100001;' +
          'background:#fff;border-left:1px solid #dcdcde;box-shadow:-2px 0 12px rgba(0,0,0,.12);' +
          'display:flex;flex-direction:column;transform:translateX(100%);transition:transform .18s ease;}' +
        '.wqe-prev-panel.is-open{transform:translateX(0);}' +
        '.wqe-prev-panel .wqe-prev-head{display:flex;align-items:center;gap:.5rem;padding:.8rem 1rem;border-bottom:1px solid #f0f0f1;background:#f9fafb;}' +
        '.wqe-prev-panel .wqe-prev-head strong{flex:1;font-size:14px;}' +
        '.wqe-prev-panel .wqe-prev-close{border:0;background:none;font-size:22px;line-height:1;cursor:pointer;color:#50575e;padding:.1rem .35rem;}' +
        '.wqe-prev-panel .wqe-prev-body{flex:1;overflow:auto;padding:1rem;}' +
        '.wqe-prev-empty{color:#787c82;font-size:.92em;}' +
        /* --- стили рендера MCQ в панели предпросмотра (глобальные, без скоупа) --- */
        '.wqe-mcq-preview-item{margin:.4rem 0;padding:.5rem .7rem;border:1px solid #d4d7dd;border-radius:8px;}' +
        '.wqe-mcq-preview-item.is-correct{border-color:#2563eb;background:rgba(37,99,235,.06);}' +
        '.wqe-mcq-preview-row{display:flex;gap:.55rem;align-items:flex-start;}' +
        '.wqe-mcq-preview-row > input{flex:0 0 auto;margin:.15rem 0 0;}' +
        '.wqe-mcq-preview-text{flex:0 1 auto;min-width:0;}' +
        '.wqe-mcq-preview-text > *:first-child{margin-top:0;}' +
        '.wqe-mcq-preview-text > *:last-child{margin-bottom:0;}' +
        '.wqe-mcq-preview-text img{max-width:100%;height:auto;vertical-align:middle;}' +
        '.wqe-mcq-preview-mark{flex:0 0 auto;font-size:.75em;color:#15803d;font-weight:600;white-space:nowrap;padding-top:.2rem;}' +
        '.wqe-mcq-preview-feedback{margin-top:.35rem;padding:.35rem .5rem;border-left:3px solid #2563eb;font-size:.9em;opacity:.85;}';
      document.head.appendChild(st);
    }

    tabBtn = document.createElement('button');
    tabBtn.type = 'button';
    tabBtn.className = 'wqe-prev-tab';
    tabBtn.textContent = 'Предпросмотр';
    tabBtn.addEventListener('click', function () { open(!isOpen); });

    root = document.createElement('div');
    root.className = 'wqe-prev-panel';
    root.innerHTML =
      '<div class="wqe-prev-head"><strong>Предпросмотр</strong>' +
      '<button type="button" class="wqe-prev-close" title="Закрыть">×</button></div>' +
      '<div class="wqe-prev-body"></div>';
    body = root.querySelector('.wqe-prev-body');
    root.querySelector('.wqe-prev-close').addEventListener('click', function () { open(false); });

    document.body.appendChild(tabBtn);
    document.body.appendChild(root);
  }

  var renderTimer = null;

  function render() {
    ensureDom();
    var out = '';
    renderers.forEach(function (fn) {
      try { out += (fn() || ''); }
      catch (e) { if (window.console) console.warn('WQE preview renderer error', e); }
    });
    body.innerHTML = out || '<div class="wqe-prev-empty">Данных для предпросмотра пока нет.</div>';
    if (window.katex) walkMath(body);
  }

  function refresh() {
    if (renderTimer) clearTimeout(renderTimer);
    renderTimer = setTimeout(render, 30);
  }

  function open(v) {
    ensureDom();
    isOpen = !!v;
    root.classList.toggle('is-open', isOpen);
    if (isOpen) render();
  }

  window.WQE_PREVIEW = {
    renderers: renderers,
    addRenderer: function (fn) {
      if (typeof fn === 'function' && renderers.indexOf(fn) === -1) {
        renderers.push(fn);
        refresh();
      }
    },
    removeRenderer: function (fn) {
      var i = renderers.indexOf(fn);
      if (i !== -1) renderers.splice(i, 1);
    },
    refresh: refresh,
    open: open,
    isOpen: function () { return isOpen; }
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', ensureDom);
  } else {
    ensureDom();
  }
})();
