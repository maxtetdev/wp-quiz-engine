(function(){
  var wrap = document.getElementById('wqe-mcq-rows');
  if (!wrap) return;
  var postId  = wrap.dataset.post;
  var qId     = 'wqe_mcq_q_' + postId;
  var toolbar = 'bold italic bullist numlist link undo redo';
  var counter = wrap.querySelectorAll('.wqe-mcq-row').length;

  function esc(s){ return String(s).replace(/[&<>"']/g, function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }

  function editorField(id, name, value, rows) {
    return '<div id="wp-'+id+'-wrap" class="wp-core-ui wp-editor-wrap tmce-active" style="width:100%">'
      + '<div id="wp-'+id+'-editor-tools" class="wp-editor-tools" style="display:flex;gap:.4rem;padding:0 0 .35rem">'
      + '<div id="wp-'+id+'-media-buttons" class="wp-media-buttons">'
      + '<button type="button" class="button insert-media add_media" data-editor="'+id+'">'
      + '<span class="wp-media-buttons-icon"></span> Добавить медиафайл</button></div></div>'
      + '<div id="wp-'+id+'-editor-container" class="wp-editor-container">'
      + '<textarea id="'+id+'" class="wp-editor-area" data-toolbar="'+toolbar+'" '
      + 'name="'+name+'" rows="'+rows+'" style="width:100%">'+esc(value||'')+'</textarea>'
      + '</div></div>';
  }

  function fnv1a(str) {
    var h = 0x811c9dc5;
    for (var i = 0; i < str.length; i++) {
      h ^= str.charCodeAt(i);
      h = Math.imul(h, 0x01000193) >>> 0;
    }
    return h;
  }

  function shuffleOn() {
    var c = document.querySelector('input[name="wqe_form[shuffle]"]');
    return !!(c && c.checked);
  }

  function orderRows() {
    var rows = Array.prototype.slice.call(wrap.querySelectorAll('.wqe-mcq-row'));
    if (!shuffleOn() || rows.length < 2) return rows;
    rows.sort(function(a, b){
      return fnv1a(postId + '|' + a.dataset.i) - fnv1a(postId + '|' + b.dataset.i);
    });
    var unchanged = rows.every(function(r, i){ return r.dataset.i === String(i); });
    if (unchanged) rows.push(rows.shift());
    return rows;
  }

  function isMulti() {
    var r = document.querySelector('.wqe-multi-toggle:checked');
    return r && r.value === '1';
  }

  function editorGet(row) {
    var id = row.dataset.editor;
    if (window.tinymce && tinymce.get(id)) { try { return tinymce.get(id).getContent(); } catch(_) {} }
    var ta = row.querySelector('textarea[name$="[text]"]');
    return ta ? ta.value : '';
  }

  function questionHtml() {
    if (window.tinymce && tinymce.get(qId)) { try { return tinymce.get(qId).getContent(); } catch(_) {} }
    var ta = document.querySelector('textarea[name="wqe_form[question]"]');
    return ta ? ta.value : '';
  }

  function renderMath(html) {
    if (!window.katex) return html;
    return html
      .replace(/\$\$([\s\S]+?)\$\$/g, function(_, t){ return katex.renderToString(t, { displayMode: true, throwOnError: false }); })
      .replace(/\$([^$\n]+?)\$/g,      function(_, t){ return katex.renderToString(t, { throwOnError: false }); });
  }

  function autoP(html) {
    if (!html) return '';
    if (!/<\/?(p|div|ul|ol|li|br|h[1-6]|blockquote|table)[\s>]/i.test(html)) {
      html = html
        .replace(/\r\n/g, '\n')
        .split(/\n{2,}/)
        .map(function(chunk){ return '<p>' + chunk.replace(/\n/g, '<br>') + '</p>'; })
        .join('');
    } else {
      html = html.replace(/([^>\n])\n([^<\n])/g, '$1<br>\$2');
    }
    return html;
  }

  function nl2br(html) {
    return String(html || '').replace(/([^>\n])\n([^<\n])/g, '$1<br>\$2');
  }

  function setCollapsed(row, collapsed) {
    var edId = row.dataset.editor;
    var ed   = (window.tinymce && tinymce.get(edId)) ? tinymce.get(edId) : null;
    if (collapsed) {
      row.classList.add('is-collapsed');
      if (ed) { try { ed.hide(); } catch(_) {} }
    } else {
      row.classList.remove('is-collapsed');
      if (ed) { try { ed.show(); } catch(_) {} }
    }
    var btn = row.querySelector('.wqe-collapse');
    if (btn) {
      btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
      btn.setAttribute('aria-label', collapsed ? 'Развернуть вариант' : 'Свернуть вариант');
    }
    updateSnippet(row);
  }

  function updateSnippet(row) {
    var snip = row.querySelector('.wqe-row-snippet');
    if (!snip) return;
    var text = editorGet(row).replace(/<[^>]*>/g, '').replace(/\s+/g, ' ').trim();
    snip.textContent = text ? '— ' + text.slice(0, 60) : '';
  }

  wrap.addEventListener('click', function(e){
    var row = e.target.closest('.wqe-mcq-row');
    if (!row) return;
    if (e.target.closest('.wqe-collapse')) { setCollapsed(row, !row.classList.contains('is-collapsed')); return; }
    if (e.target.closest('.wqe-remove')) {
      var text = editorGet(row).replace(/<[^>]*>/g, '').trim();
      if (text && !confirm('Удалить вариант «' + text.slice(0, 40) + '»?')) return;
      var edId = row.dataset.editor;
      if (window.tinymce && tinymce.get(edId)) tinymce.get(edId).remove();
      row.remove();
      refresh();
    }
  });

  document.querySelectorAll('.wqe-collapse-all').forEach(function(b){
    b.addEventListener('click', function(){
      var collapse = b.dataset.mode === 'collapse';
      wrap.querySelectorAll('.wqe-mcq-row').forEach(function(r){ setCollapsed(r, collapse); });
    });
  });

  function retypeCorrect() {
    var multi = isMulti();
    var seen = false;
    wrap.querySelectorAll('.wqe-mcq-row').forEach(function(row){
      var old = row.querySelector('.wqe-correct');
      if (!old) return;
      var n = document.createElement('input');
      n.type      = multi ? 'checkbox' : 'radio';
      n.className = 'wqe-correct';
      n.name      = multi ? 'wqe_form[correct][]' : 'wqe_form[correct]';
      n.value     = row.dataset.i;
      n.checked   = old.checked;
      if (!multi && n.checked) { if (seen) n.checked = false; seen = true; }
      n.addEventListener('change', refresh);
      old.parentNode.replaceChild(n, old);
    });
    refresh();
  }

  function refresh() {
    wrap.querySelectorAll('.wqe-mcq-row').forEach(updateSnippet);
    if (window.WQE_PREVIEW) window.WQE_PREVIEW.refresh();
  }

  document.addEventListener('change', function(e){
    if (e.target.classList.contains('wqe-multi-toggle')) retypeCorrect();
    if (e.target.name === 'wqe_form[shuffle]') refresh();
    if (e.target.name === 'wqe_form[attempts]') refresh();
    if (e.target.name === 'wqe_form[points]') refresh();
    if (e.target.name === 'wqe_form[highlight]') refresh();
  });
  document.addEventListener('input', function(e){
    if (e.target.name === 'wqe_form[points]') refresh();
  });

  var addBtn = document.getElementById('wqe-mcq-add');
  if (addBtn) addBtn.addEventListener('click', function(){
    var i  = counter++;
    var id = 'wqe_mcq_opt_' + postId + '_' + i;
    var multi = isMulti();

    var html = '<div class="wqe-mcq-row" data-i="'+i+'" data-editor="'+id+'"'
      + ' style="border:1px solid #e3e6ec;border-radius:8px;padding:.7rem;margin-bottom:.7rem">'
      + '<div class="wqe-row-head" style="display:flex;gap:.5rem;align-items:center;margin-bottom:.4rem">'
      + '<button type="button" class="button wqe-collapse" aria-expanded="true" aria-label="Свернуть вариант">'
      + '<span class="wqe-collapse-icon">▾</span></button>'
      + '<label style="display:flex;gap:.3rem;align-items:center">'
      + '<input type="'+(multi?'checkbox':'radio')+'" class="wqe-correct" '
      + 'name="'+(multi?'wqe_form[correct][]':'wqe_form[correct]')+'" value="'+i+'"> Верный</label>'
      + '<span class="wqe-row-snippet" aria-hidden="true"></span>'
      + '<span style="flex:1"></span>'
      + '<button type="button" class="button wqe-remove" aria-label="Удалить вариант">×</button>'
      + '</div>'
      + '<div class="wqe-mcq-body">'
      + editorField(id, 'wqe_form[options]['+i+'][text]', '', 3)
      + '<p style="margin:.4rem 0 0"><label><strong>Обратная связь</strong><br>'
      + '<textarea name="wqe_form[options]['+i+'][feedback]" rows="2" style="width:100%"></textarea></label></p>'
      + '</div>'
      + '</div>';

    wrap.insertAdjacentHTML('beforeend', html);
    var row = wrap.querySelector('.wqe-mcq-row[data-i="'+i+'"]');
    if (window.wqeInitEditors && row) window.wqeInitEditors(row);
    bindStatic();
    refresh();
  });

  function bindStatic() {
    document.querySelectorAll('textarea[name="wqe_form[question]"]').forEach(function(ta){
      if (ta.dataset.wqeLiveBound) return;
      ta.dataset.wqeLiveBound = '1';
      ta.addEventListener('input', refresh);
    });
    wrap.querySelectorAll('textarea[name^="wqe_form[options]"]').forEach(function(ta){
      if (ta.dataset.wqeLiveBound) return;
      ta.dataset.wqeLiveBound = '1';
      ta.addEventListener('input', refresh);
    });
    wrap.querySelectorAll('.wqe-correct').forEach(function(c){
      if (c.dataset.wqeLiveBound) return;
      c.dataset.wqeLiveBound = '1';
      c.addEventListener('change', refresh);
    });
  }

  function bindMce(ed) {
    if (!ed || ed.wqeLiveBound) return;
    if (ed.id !== qId && ed.id.indexOf('wqe_mcq_opt_') !== 0) return;
    ed.wqeLiveBound = true;
    ed.on('input change undo redo NodeChange SetContent', refresh);
  }

  function setupMceHook() {
    if (!window.tinymce) { setTimeout(setupMceHook, 120); return; }
    tinymce.editors.forEach(bindMce);
    tinymce.on('AddEditor', function(e){ bindMce(e.editor); });
  }

  function renderPreview() {
    var multi = isMulti();
    var rows  = orderRows();
    var any   = false;

    var attempts = parseInt((document.querySelector('input[name="wqe_form[attempts]"]') || {}).value, 10) || 0;
    var points   = parseInt((document.querySelector('input[name="wqe_form[points]"]')   || {}).value, 10) || 0;

    var html = '<div style="margin-bottom:.6rem">' + renderMath(autoP(questionHtml())) + '</div>';

    rows.forEach(function(row){
      var text = editorGet(row).trim();
      if (!text) return;
      any = true;
      var ok  = row.querySelector('.wqe-correct').checked;
      var fbt = (row.querySelector('textarea[name$="[feedback]"]') || {}).value || '';
      var mark = ok ? '✓ верный' : '✗ дистрактор';

      html += '<div class="wqe-mcq-preview-item ' + (ok ? 'is-correct' : 'is-wrong') + '">'
           + '<div class="wqe-mcq-preview-row">'
           + '<input type="' + (multi ? 'checkbox' : 'radio') + '" disabled>'
           + '<div class="wqe-mcq-preview-text">' + renderMath(nl2br(text)) + '</div>'
           + '<span class="wqe-mcq-preview-mark">' + mark + '</span>'
           + '</div>'
           + (fbt.trim() ? '<div class="wqe-mcq-preview-feedback">' + renderMath(nl2br(fbt.trim())) + '</div>' : '')
           + '</div>';
    });

    if (!any) {
      html += '<div class="wqe-preview-empty">Пока нет вариантов ответа.</div>';
    } else if (shuffleOn()) {
      html = '<div style="margin-bottom:.4rem;font-size:.85em;opacity:.7">↔ порядок перемешан</div>' + html;
    }

    var meta = [];
    if (points > 0)   meta.push('Баллов за верный ответ: ' + points);
    if (attempts > 0) meta.push('Максимум попыток: ' + attempts);
    if (meta.length) {
      html += '<div style="margin-top:.6rem;font-size:.85em;opacity:.75">' + meta.join(' · ') + '</div>';
    }
    return html;
  }

  function registerPreview(tries) {
    tries = tries || 0;
    if (!window.WQE_PREVIEW) {
      if (tries < 40) setTimeout(function(){ registerPreview(tries + 1); }, 100);
      return;
    }
    window.WQE_PREVIEW.addRenderer(renderPreview);
  }

  bindStatic();
  setupMceHook();
  registerPreview(0);
  wrap.querySelectorAll('.wqe-mcq-row').forEach(updateSnippet);
})();