/**
 * Админ-скрипт типа SCS.
 *
 * Отвечает за форму редактирования набора:
 *   - группы вопросов (добавление, удаление, перемещение между группами, порядок, pick, вкл/выкл);
 *   - редакторы TinyMCE на каждый вопрос;
 *   - зависимые настройки (баллы, навигация, прогресс);
 *   - живой предпросмотр через window.WQE_PREVIEW.
 *
 * Ключевой приём: при любом перемещении строка вопроса НЕ переносится в DOM.
 * Живой редактор TinyMCE нельзя "перетаскивать" appendChild-ом — он ломается.
 * Поэтому: снять снимок → удалить строку полностью (с редактором) → собрать
 * заново на новом месте → создать редактор с нуля.
 */
(function () {
  /* Стили живого предпросмотра — глобально, один раз. */
  function ensurePrevStyles() {
    if (document.getElementById('wqe-scs-prev-css')) return;
    var st = document.createElement('style');
    st.id = 'wqe-scs-prev-css';
    st.textContent =
      '.wqe-scs-prev-item{border:1px solid #d4d7dd;border-radius:6px;margin:.35rem 0;padding:.45rem .6rem;}' +
      '.wqe-scs-prev-head{display:flex;gap:.4rem;align-items:flex-start;}' +
      '.wqe-scs-prev-toggle{border:0;background:none;cursor:pointer;padding:0 .25rem;line-height:1.2;color:#50575e;font-size:1em;}' +
      '.wqe-scs-prev-toggle .wqe-scs-prev-icon{display:inline-block;transition:transform .15s;}' +
      '.wqe-scs-prev-item.is-collapsed .wqe-scs-prev-toggle .wqe-scs-prev-icon{transform:rotate(-90deg);}' +
      '.wqe-scs-prev-item.is-collapsed .wqe-scs-prev-opts{display:none;}' +
      '.wqe-scs-prev-item .wqe-scs-prev-q{font-weight:600;flex:1 1 auto;}' +
      '.wqe-scs-prev-opts{padding-left:1.2em;margin:.35rem 0 0;}' +
      '.wqe-scs-prev-opts .wqe-scs-prev-mark{color:#16a34a;font-weight:600;margin-left:.35em;}';
    document.head.appendChild(st);
  }

  function init(root) {
    if (!root || root.dataset.wqeInit === '1') return;
    root.dataset.wqeInit = '1';

    ensurePrevStyles();

    window._wqeScsPrevCollapsed = window._wqeScsPrevCollapsed || {};
    var collapsedPrev = window._wqeScsPrevCollapsed;

    if (!window._wqeScsPrevBound) {
      window._wqeScsPrevBound = true;
      document.addEventListener('click', function (e) {
        var btn = e.target.closest('.wqe-scs-prev-toggle');
        if (!btn) return;
        var item = btn.closest('.wqe-scs-prev-item');
        if (!item) return;
        e.preventDefault();
        var col = item.classList.toggle('is-collapsed');
        btn.setAttribute('aria-expanded', col ? 'false' : 'true');
        collapsedPrev[item.dataset.prevKey || ''] = col;
      });
    }

    /* --- зависимые настройки --- */

    function syncTimerRules() {
      var cb = root.querySelector('input[name="wqe_form[timer_enabled]"]');
      var t  = root.querySelector('input[name="wqe_form[timer]"]');
      var m  = root.querySelector('select[name="wqe_form[timer_mode]"]');
      if (!cb || !t) return;
      t.disabled = m ? m.disabled = !cb.checked : !cb.checked;
      if (!cb.checked) t.value = 0;
    }
    syncTimerRules();

    function syncPointsRules() {
      var cb  = root.querySelector('input[name="wqe_form[points_per_set]"]');
      var pts = root.querySelector('input[name="wqe_form[points]"]');
      if (!cb || !pts) return;
      pts.disabled = cb.checked;
      if (cb.checked) pts.value = 1;
    }

    function syncNavRules() {
      var tCb = root.querySelector('input[name="wqe_form[timer_enabled]"]');
      var tM  = root.querySelector('select[name="wqe_form[timer_mode]"]');
      var tN  = root.querySelector('input[name="wqe_form[timer]"]');
      var timerOn = !!(tCb && tCb.checked) && (parseInt(tN && tN.value, 10) || 0) > 0;
      var timerQ  = timerOn && tM && tM.value === 'question';
      var autoCb  = root.querySelector('input[name="wqe_form[auto_next]"]');
      var navCb   = root.querySelector('input[name="wqe_form[nav_panel]"]');
      var allowCb = root.querySelector('input[name="wqe_form[allow_nav]"]');
      var progCb  = root.querySelector('input[name="wqe_form[show_progress]"]');

      var auto  = !!(autoCb && autoCb.checked);
      var navOn = !!(navCb && navCb.checked);

      var allowDisabled = auto || !navOn || timerQ;
      if (allowCb) {
        allowCb.disabled = allowDisabled;
        if (allowDisabled) allowCb.checked = false;
        var wrapAllow = allowCb.closest('label');
        if (wrapAllow) wrapAllow.classList.toggle('is-disabled', allowDisabled);
      }

      if (progCb) {
        progCb.disabled = navOn;
        if (navOn) progCb.checked = false;
        var wrapProg = progCb.closest('label');
        if (wrapProg) wrapProg.classList.toggle('is-disabled', navOn);
      }
    }

    syncPointsRules();
    syncNavRules();

    root.addEventListener('change', function (e) {
      var n = e.target.name || '';
      if (n === 'wqe_form[points_per_set]') syncPointsRules();
      if (n === 'wqe_form[auto_next]' || n === 'wqe_form[nav_panel]') syncNavRules();
      if ((e.target.name || '') === 'wqe_form[timer_enabled]') syncTimerRules();
      if (n === 'wqe_form[timer_enabled]' || n === 'wqe_form[timer_mode]' || n === 'wqe_form[timer]') syncNavRules();
    });
    root.addEventListener('input', syncPointsRules);

    /* --- контейнер групп --- */

    var wrap = root.querySelector('#wqe-scs-groups');
    if (!wrap) return;
    var addGroup = root.querySelector('#wqe-scs-add-group');
    var postId = root.dataset.post || '';

    function gCounter() {
      var max = -1;
      wrap.querySelectorAll('.wqe-scs-group').forEach(function (g) {
        max = Math.max(max, +(g.dataset.g || 0));
      });
      return max + 1;
    }

    function iCounter(groupEl) {
      var max = -1;
      (groupEl || wrap).querySelectorAll('.wqe-scs-row').forEach(function (r) {
        max = Math.max(max, +(r.dataset.i || 0));
      });
      return max + 1;
    }

    function esc(s) {
      return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
      });
    }

    /* --- TinyMCE: безопасное чтение и удаление --- */

    /* Забрать текущий HTML вопроса (из редактора, если открыт, иначе из textarea). */
    function readQ(row) {
      var id = row.dataset.editor;
      if (window.tinymce && id && tinymce.get(id) && !tinymce.get(id).isHidden()) {
        try { return tinymce.get(id).getContent({ format: 'html' }); } catch (_) {}
      }
      var ta = row.querySelector('textarea[name$="[question]"]');
      return ta ? ta.value : '';
    }

    /* Полностью снять редактор строки: сохранить html в textarea и уничтожить редактор. */
    function destroyRowEditor(row) {
      if (!row) return;
      var id = row.dataset.editor;
      if (!id) return;
      var ta = row.querySelector('textarea[name$="[question]"]');
      if (window.tinymce && tinymce.get(id)) {
        try {
          var html = tinymce.get(id).getContent({ format: 'html' });
          if (ta) ta.value = html;
          tinymce.get(id).remove();
        } catch (_) {}
      }
      /* На всякий случай — если remove() не убрал визуальный контейнер редактора,
         textarea-источник остаётся в .wqe-scs-body и при пересборке будет заново прочитан. */
    }

    /* Инициализировать редактор для конкретной строки. */
    function initRowEditor(row) {
      if (!row) return;
      var id = row.dataset.editor;
      if (!id) return;
      if (window.tinymce && tinymce.get(id)) return; // уже есть — не дублируем
      if (window.wqeInitEditors) {
        try { window.wqeInitEditors(row); } catch (_) {}
      }
    }

    function insertFormula(targetId, wrapped) {
      var ed = window.tinymce && tinymce.get(targetId);
      if (ed && !ed.isHidden()) {
        try { ed.insertContent(ed.dom.encode(wrapped)); ed.focus(); } catch (_) {}
        return true;
      }
      var ta = document.getElementById(targetId);
      if (!ta) return false;
      var pos = typeof ta.selectionStart === 'number' ? ta.selectionStart : ta.value.length;
      ta.value = ta.value.slice(0, pos) + wrapped + ta.value.slice(pos);
      ta.dispatchEvent(new Event('input', { bubbles: true }));
      return true;
    }

    function updateSnippet(row) {
      var snip = row.querySelector('.wqe-scs-snippet');
      if (!snip) return;
      var t = readQ(row).replace(/<[^>]*>/g, '').replace(/\s+/g, ' ').trim();
      snip.textContent = t ? '— ' + t.slice(0, 60) : '';
    }

    function updateGroupCount(groupEl) {
      var total = groupEl.querySelectorAll('.wqe-scs-row').length;
      var c = groupEl.querySelector('.wqe-scs-group-count');
      if (c) c.textContent = total + ' вопр.';

      var pickInp = groupEl.querySelector('.wqe-scs-group-pick-input');
      if (pickInp) {
        var pick = parseInt(pickInp.value, 10) || 0;
        var bad  = pick > total;
        pickInp.max = total;
        pickInp.style.outline = bad ? '2px solid #d63638' : '';
        pickInp.title = bad
          ? 'В группе только ' + total + ' вопросов — будет выдано ' + total + '.'
          : 'Сколько вопросов выдавать из этой группы (0 — все)';
      }
    }

    function setCollapsed(row, collapse) {
      row.classList.toggle('is-collapsed', collapse);
      var btn = row.querySelector('.wqe-scs-collapse');
      if (btn) btn.setAttribute('aria-expanded', collapse ? 'false' : 'true');
      var ed = window.tinymce && tinymce.get(row.dataset.editor);
      if (ed) { try { collapse ? ed.hide() : ed.show(); } catch (_) {} }
      updateSnippet(row);
    }

    /* --- снимок и пересборка строки --- */

    /*
     * Снять состояние строки в объект.
     * Заодно уничтожает редактор и выгружает его html в textarea.
     */
    function snapshotRow(row) {
      /* Сначала — html из редактора в textarea, потом destroy. */
      destroyRowEditor(row);

      var ta = row.querySelector('textarea[name$="[question]"]');
      var options = [];
      row.querySelectorAll('.wqe-scs-opt').forEach(function (opt) {
        var txt = opt.querySelector('textarea[name$="[text]"]');
        var fb  = opt.querySelector('.wqe-scs-fb');
        var r   = opt.querySelector('input[type="radio"]');
        options.push({
          text: txt ? txt.value : '',
          feedback: fb ? fb.value : '',
          correct: !!(r && r.checked)
        });
      });
      if (!options.length) options.push({ text: '', feedback: '', correct: false });

      return {
        editorId: row.dataset.editor,
        question: ta ? ta.value : '',
        options: options,
        collapsed: row.classList.contains('is-collapsed')
      };
    }

    /* HTML одного варианта ответа из снимка. */
    function optRowFromSnap(opt, base, txtId, j) {
      return '<div class="wqe-scs-opt" data-opt="' + j + '">'
        + '<input type="radio" name="' + base + '[correct]" value="' + j + '"' + (opt.correct ? ' checked' : '') + '>'
        + '<textarea id="' + txtId + '" name="' + base + '[options][' + j + '][text]" rows="2" placeholder="Текст или HTML варианта">' + esc(opt.text) + '</textarea>'
        + '<input type="text" class="wqe-scs-fb" name="' + base + '[options][' + j + '][feedback]" value="' + esc(opt.feedback) + '" placeholder="Фидбэк (опц.)">'
        + '<button type="button" class="button wqe-scs-media" data-target="' + txtId + '" title="Вставить картинку">🖼</button>'
        + '<button type="button" class="button wqe-scs-formula" data-target="' + txtId + '" title="Вставить формулу">∑</button>'
        + '<button type="button" class="button wqe-scs-del-opt" title="Удалить вариант">×</button>'
        + '</div>';
    }

    /* HTML всей строки из снимка. Индексы — временные, финальные выставит reindexAll(). */
    function itemRowFromSnap(snap, g, i) {
      var base = 'wqe_form[groups][' + g + '][items][' + i + ']';
      var qId  = snap.editorId || ('wqe_scs_q_' + postId + '_' + g + '_' + i);

      var opts = snap.options.map(function (opt, j) {
        var optId = 'wqe_scs_' + postId + '_' + g + '_' + i + '_' + j;
        return optRowFromSnap(opt, base, optId, j);
      }).join('');

      return '<div class="wqe-scs-row' + (snap.collapsed ? ' is-collapsed' : '') + '"'
        + ' data-g="' + g + '" data-i="' + i + '" data-editor="' + esc(qId) + '">'
        + '<div class="wqe-scs-head">'
        + '<button type="button" class="button wqe-scs-collapse" aria-expanded="' + (snap.collapsed ? 'false' : 'true') + '"><span class="wqe-scs-icon">▾</span></button>'
        + '<strong>Вопрос ' + (i + 1) + '</strong>'
        + '<span class="wqe-scs-snippet"></span><span style="flex:1"></span>'
        + '<select class="wqe-scs-move-group" title="Переместить в другую группу"></select>'
        + '<button type="button" class="button wqe-scs-move-up" title="Выше">↑</button>'
        + '<button type="button" class="button wqe-scs-move-down" title="Ниже">↓</button>'
        + '<button type="button" class="button wqe-scs-del-item">Удалить вопрос</button></div>'
        + '<div class="wqe-scs-body">'
        + '<div id="wp-' + esc(qId) + '-wrap" class="wp-core-ui wp-editor-wrap tmce-active" style="width:100%">'
        + '<div id="wp-' + esc(qId) + '-editor-tools" class="wp-editor-tools" style="display:flex;gap:.4rem;padding:0 0 .35rem">'
        + '<div id="wp-' + esc(qId) + '-media-buttons" class="wp-media-buttons" style="display:flex;gap:.4rem">'
        + '<button type="button" class="button insert-media add_media" data-editor="' + esc(qId) + '"><span class="wp-media-buttons-icon"></span> Добавить медиафайл</button>'
        + '<button type="button" class="button wqe-scs-formula" data-target="' + esc(qId) + '" title="Вставить формулу">∑ Формула</button>'
        + '</div></div>'
        + '<div id="wp-' + esc(qId) + '-editor-container" class="wp-editor-container">'
        + '<textarea id="' + esc(qId) + '" class="wp-editor-area" name="' + base + '[question]" rows="3" style="width:100%">'
        + esc(snap.question) + '</textarea></div></div>'
        + '<div class="wqe-scs-opts">' + opts + '</div>'
        + '<p style="margin-top:.3rem"><button type="button" class="button wqe-scs-add-opt">+ Вариант</button></p>'
        + '</div></div>';
    }

    /* Собрать DOM-узел из HTML-строки. */
    function htmlToNode(html) {
      var tpl = document.createElement('template');
      tpl.innerHTML = html.trim();
      return tpl.content.firstChild;
    }

    /* --- перемещение, переиндексация --- */

    function refreshMoveSelects() {
      var infos = [];
      wrap.querySelectorAll('.wqe-scs-group').forEach(function (gEl) {
        var g = +gEl.dataset.g;
        var t = gEl.querySelector('.wqe-scs-group-title');
        var title = (t && t.value.trim()) || ('Группа ' + (g + 1));
        infos.push({ g: g, title: title });
      });

      wrap.querySelectorAll('.wqe-scs-row').forEach(function (row) {
        var sel = row.querySelector('.wqe-scs-move-group');
        if (!sel) return;
        var cur = +row.dataset.g;
        sel.innerHTML = infos.map(function (gr) {
          return '<option value="' + gr.g + '"' + (gr.g === cur ? ' selected' : '') + '>' + esc(gr.title) + '</option>';
        }).join('');
        sel.value = String(cur);
      });
    }

    /* Привести data-g/data-i и все name к текущему порядку в DOM. */
    function reindexAll() {
      wrap.querySelectorAll('.wqe-scs-group').forEach(function (gEl, gNew) {
        gEl.dataset.g = gNew;

        var titleInp = gEl.querySelector('.wqe-scs-group-title');
        if (titleInp) titleInp.name = 'wqe_form[groups][' + gNew + '][title]';

        var pickInp = gEl.querySelector('.wqe-scs-group-pick-input');
        if (pickInp) { pickInp.name = 'wqe_form[groups][' + gNew + '][pick]'; pickInp.dataset.g = gNew; }

        gEl.querySelectorAll('.wqe-scs-row').forEach(function (row, iNew) {
          var oldG = +(row.dataset.g || 0);
          var oldI = +(row.dataset.i || 0);
          var oldBase = 'wqe_form[groups][' + oldG + '][items][' + oldI + ']';
          var newBase = 'wqe_form[groups][' + gNew + '][items][' + iNew + ']';

          row.dataset.g = gNew;
          row.dataset.i = iNew;

          var strong = row.querySelector('.wqe-scs-head strong');
          if (strong) strong.textContent = 'Вопрос ' + (iNew + 1);

          row.querySelectorAll('input[name], textarea[name], select[name]').forEach(function (el) {
            if (el.name.indexOf(oldBase) === 0) {
              el.name = newBase + el.name.slice(oldBase.length);
            }
          });
        });

        updateGroupCount(gEl);
      });
      refreshMoveSelects();
    }

    /*
     * Переместить строку: снимок → удалить старую → собрать новую → переиндексировать → init.
     * Никаких переносов живых нод с TinyMCE — только пересборка.
     */
    function moveRow(row, parent, before) {
      if (!row || !parent) return;

      var snap = snapshotRow(row);

      var group = parent.closest('.wqe-scs-group');
      var g = group ? +group.dataset.g : 0;
      var i = parent.querySelectorAll('.wqe-scs-row').length;

      /* Сначала создаём новую строку, чтобы понимать место вставки до удаления старой. */
      var newRow = htmlToNode(itemRowFromSnap(snap, g, i));

      /* Удаляем старую строку целиком. Редактор уже снят в snapshotRow. */
      row.remove();

      if (before && before.parentNode === parent) parent.insertBefore(newRow, before);
      else                                        parent.appendChild(newRow);

      reindexAll();
      bindStatic();
      initRowEditor(newRow);
      updateSnippet(newRow);
    }

    /* --- события --- */

    wrap.addEventListener('change', function (e) {
      /* Перенос вопроса в другую группу через селект. */
      var sel = e.target.closest('.wqe-scs-move-group');
      if (sel) {
        var row0 = sel.closest('.wqe-scs-row');
        var gT = +sel.value;
        var tgt = wrap.querySelector('.wqe-scs-group[data-g="' + gT + '"] .wqe-scs-group-items');
        if (!tgt || !row0) return;
        moveRow(row0, tgt, null);
        refresh();
        return;
      }
      if (e.target.closest('.wqe-scs-group-pick-input')) {
        updateGroupCount(e.target.closest('.wqe-scs-group'));
      }
    });

    wrap.addEventListener('click', function (e) {
      var t = e.target;
      var row   = t.closest('.wqe-scs-row');
      var group = t.closest('.wqe-scs-group');

      if (t.closest('.wqe-scs-collapse')) { setCollapsed(row, !row.classList.contains('is-collapsed')); return; }

      /* Порядок внутри группы. */
      if (t.closest('.wqe-scs-move-up')) {
        var prev = row.previousElementSibling;
        if (prev) { moveRow(row, row.parentNode, prev); refresh(); }
        return;
      }
      if (t.closest('.wqe-scs-move-down')) {
        var next = row.nextElementSibling;
        if (next) { moveRow(row, row.parentNode, next.nextElementSibling); refresh(); }
        return;
      }

      /* Удаление вопроса — с подтверждением, если есть текст. */
      if (t.closest('.wqe-scs-del-item')) {
        var txt = readQ(row).replace(/<[^>]*>/g, '').trim();
        if (txt && !window.confirm('Удалить вопрос «' + txt.slice(0, 40) + '»?')) return;
        destroyRowEditor(row);
        row.remove();
        reindexAll();
        refresh();
        return;
      }

      /* Удаление группы вместе с редакторами её вопросов. */
      if (t.closest('.wqe-scs-del-group')) {
        var cnt = group.querySelectorAll('.wqe-scs-row').length;
        if (cnt && !window.confirm('Удалить группу вместе с ' + cnt + ' вопрос(ами)?')) return;
        group.querySelectorAll('.wqe-scs-row').forEach(destroyRowEditor);
        group.remove();
        reindexAll();
        refresh();
        return;
      }

      /* Добавить вопрос в группу. */
      if (t.closest('.wqe-scs-add-item')) {
        var g = +(t.closest('.wqe-scs-add-item').dataset.g || (group && group.dataset.g) || 0);
        var gEl = wrap.querySelector('.wqe-scs-group[data-g="' + g + '"]') || group;
        if (!gEl) return;
        var box = gEl.querySelector('.wqe-scs-group-items');
        var i = iCounter(gEl);
        var snap = { editorId: 'wqe_scs_q_' + postId + '_' + g + '_' + i, question: '', options: [{ text: '', feedback: '', correct: false }], collapsed: false };
        var newRow = htmlToNode(itemRowFromSnap(snap, g, i));
        box.appendChild(newRow);
        initRowEditor(newRow);
        updateGroupCount(gEl);
        bindStatic();
        refreshMoveSelects();
        refresh();
        return;
      }

      if (t.closest('.wqe-scs-del-opt')) { t.closest('.wqe-scs-opt').remove(); refresh(); return; }

      /* Добавить вариант ответа. */
      if (t.closest('.wqe-scs-add-opt')) {
        var r = t.closest('.wqe-scs-row');
        var gg = +(r.dataset.g || 0), ii = +(r.dataset.i || 0);
        var optsBox = r.querySelector('.wqe-scs-opts');
        var j = optsBox.querySelectorAll('.wqe-scs-opt').length;
        var base = 'wqe_form[groups][' + gg + '][items][' + ii + ']';
        var txtId = 'wqe_scs_' + postId + '_' + gg + '_' + ii + '_' + j;
        optsBox.insertAdjacentHTML('beforeend', optRowFromSnap({ text: '', feedback: '', correct: false }, base, txtId, j));
        refresh();
        return;
      }

      /* Вставка LaTeX-формулы. */
      if (t.closest('.wqe-scs-formula')) {
        e.preventDefault();
        var target = t.closest('.wqe-scs-formula').dataset.target;
        var tex = window.prompt('LaTeX-формула (без $...$):', 'x^2');
        if (!tex) return;
        tex = String(tex).trim();
        if (!tex) return;
        if (insertFormula(target, '$' + tex + '$')) refresh();
        return;
      }

      /* Вставка картинки из медиабиблиотеки WP. */
      if (t.closest('.wqe-scs-media')) {
        e.preventDefault();
        var targetId = t.closest('.wqe-scs-media').dataset.target;
        if (!window.wp || !wp.media) { window.alert('Медиабиблиотека не загружена.'); return; }
        var frame = wp.media({ title: 'Вставить изображение', multiple: false, library: { type: 'image' }, button: { text: 'Вставить' } });
        frame.on('select', function () {
          var att = frame.state().get('selection').first().toJSON();
          var url = att.sizes && att.sizes.medium ? att.sizes.medium.url : att.url;
          var img = '<img src="' + esc(url) + '" alt="' + esc(att.alt || att.title || '') + '">';
          var ta = document.getElementById(targetId);
          if (!ta) return;
          var pos = typeof ta.selectionStart === 'number' ? ta.selectionStart : ta.value.length;
          ta.value = ta.value.slice(0, pos) + img + ta.value.slice(pos);
          ta.dispatchEvent(new Event('input', { bubbles: true }));
          refresh();
        });
        frame.open();
      }
    });

    /* Кнопка «+ Добавить группу». */
    if (addGroup) addGroup.addEventListener('click', function () {
      var g = gCounter();
      var html = '<div class="wqe-scs-group" data-g="' + g + '">'
        + '<div class="wqe-scs-group-head">'
        + '<input type="text" class="wqe-scs-group-title" name="wqe_form[groups][' + g + '][title]" value="" placeholder="Название группы (необязательно)">'
        + '<label class="wqe-scs-group-pick" title="Сколько вопросов выдавать из этой группы (0 — все)">'
        + 'Показывать вопросов:'
        + '<input type="number" min="0" step="1" class="wqe-scs-group-pick-input" name="wqe_form[groups][' + g + '][pick]" value="0" data-g="' + g + '">'
        + '</label>'
        + '<span class="wqe-scs-group-count">0 вопр.</span>'
        + '<button type="button" class="button wqe-scs-del-group" title="Удалить группу вместе с вопросами">Удалить группу</button>'
        + '</div>'
        + '<div class="wqe-scs-group-items"></div>'
        + '<p style="margin:.2rem 0 0"><button type="button" class="button wqe-scs-add-item" data-g="' + g + '">+ Вопрос в группу</button></p>'
        + '</div>';
      wrap.insertAdjacentHTML('beforeend', html);
      var gEl = wrap.querySelector('.wqe-scs-group[data-g="' + g + '"]');
      var btn = gEl && gEl.querySelector('.wqe-scs-add-item');
      if (btn) btn.click();
    });

    /* Свернуть/развернуть все. */
    root.querySelectorAll('.wqe-scs-collapse-all').forEach(function (b) {
      b.addEventListener('click', function () {
        var collapse = b.dataset.mode === 'collapse';
        wrap.querySelectorAll('.wqe-scs-row').forEach(function (r) { setCollapsed(r, collapse); });
      });
    });

    /* Навешиваем простые листенеры (без дублей). */
    function bindStatic() {
      wrap.querySelectorAll('textarea[name^="wqe_form[groups]"]').forEach(function (ta) {
        if (ta.dataset.wqeBound) return;
        ta.dataset.wqeBound = '1';
        ta.addEventListener('input', refresh);
      });
      wrap.querySelectorAll('.wqe-scs-opts').forEach(function (box) {
        if (box.dataset.wqeBound) return;
        box.dataset.wqeBound = '1';
        box.addEventListener('change', function (e) {
          if (e.target.name && e.target.name.indexOf('[correct]') !== -1) refresh();
        });
      });
    }

    function bindMce(ed) {
      if (!ed || ed.wqeScsBound) return;
      if (ed.id.indexOf('wqe_scs_q_' + postId + '_') !== 0) return;
      ed.wqeScsBound = true;
      var row = wrap.querySelector('.wqe-scs-row[data-editor="' + ed.id + '"]');
      ed.on('input change undo redo NodeChange SetContent keyup', function () {
        if (row) updateSnippet(row);
        refresh();
      });
    }

    function hookMce() {
      if (!window.tinymce) { setTimeout(hookMce, 150); return; }
      tinymce.editors.forEach(bindMce);
      tinymce.on('AddEditor', function (e) { bindMce(e.editor); });
    }

    /* --- живой предпросмотр --- */

    function previewHtml() {
      var html = '';

      wrap.querySelectorAll('.wqe-scs-group').forEach(function (gEl) {
        var en = gEl.querySelector('.wqe-scs-group-enabled');
        if (en && !en.checked) return;

        // «Показывать вопросов»: 0 — все, N — только N.
        // В реальном рендере (WQE_Type_SCS::pickFlat) выборка случайная,
        // в предпросмотре берём первые N — стабильно и не прыгает при каждом refresh.
        var pickInp = gEl.querySelector('.wqe-scs-group-pick-input');
        var pick = pickInp ? (parseInt(pickInp.value, 10) || 0) : 0;
        var rows = Array.prototype.slice.call(gEl.querySelectorAll('.wqe-scs-row'));
        if (pick > 0 && rows.length > pick) rows = rows.slice(0, pick);

        var inner = '';
        rows.forEach(function (row) {
          var q = readQ(row).trim();
          var opts = [];
          row.querySelectorAll('.wqe-scs-opt').forEach(function (opt) {
            var ta  = opt.querySelector('textarea[name\$="[text]"]');
            var txt = ta ? ta.value.trim() : '';
            if (!txt) return;
            var radio = opt.querySelector('input[type="radio"]');
            opts.push({ html: txt, correct: !!(radio && radio.checked) });
          });
          if (!q && !opts.length) return;

          var key = row.dataset.editor || '';
          var col = collapsedPrev[key] === true;

          var lis = opts.map(function (o) {
            return '<li class="' + (o.correct ? 'is-correct' : '') + '">'
              + o.html + (o.correct ? '<span class="wqe-scs-prev-mark">✓</span>' : '')
              + '</li>';
          }).join('');

          inner += '<div class="wqe-scs-prev-item' + (col ? ' is-collapsed' : '') + '" data-prev-key="' + esc(key) + '">'
            + '<div class="wqe-scs-prev-head">'
            + '<button type="button" class="wqe-scs-prev-toggle" aria-expanded="' + (col ? 'false' : 'true') + '" title="Свернуть / развернуть">'
            + '<span class="wqe-scs-prev-icon">▾</span></button>'
            + '<div class="wqe-scs-prev-q">' + (q || '<em>без текста</em>') + '</div>'
            + '</div>'
            + '<ul class="wqe-scs-prev-opts">' + lis + '</ul>'
            + '</div>';
        });

        if (inner) html += inner;
      });

      return html || '<div class="wqe-preview-empty">Добавьте хотя бы один вопрос.</div>';
    }

    function registerPreview(tries) {
      tries = tries || 0;
      if (!window.WQE_PREVIEW) {
        if (tries < 40) setTimeout(function () { registerPreview(tries + 1); }, 100);
        return;
      }
      window._wqeScsView = previewHtml;
      var list = window.WQE_PREVIEW.renderers || [];
      if (list.indexOf(window._wqeScsView) === -1) {
        window.WQE_PREVIEW.addRenderer(window._wqeScsView);
      }
      window.WQE_PREVIEW.refresh();
    }

    /* Дебаунс для визуальных обновлений. */
    var _t;
    function refresh() {
      clearTimeout(_t);
      _t = setTimeout(function () {
        wrap.querySelectorAll('.wqe-scs-row').forEach(updateSnippet);
        wrap.querySelectorAll('.wqe-scs-group').forEach(updateGroupCount);
        refreshMoveSelects();
        if (window.WQE_PREVIEW) window.WQE_PREVIEW.refresh();
      }, 200);
    }

    root.addEventListener('change', function (e) {
      var n = e.target.name || '';
      if (n.indexOf('wqe_form[') === 0) refresh();
    });
    root.addEventListener('input', function (e) {
      var n = e.target.name || '';
      if (n.indexOf('wqe_form[') === 0) refresh();
    });

    bindStatic();
    hookMce();
    registerPreview(0);
    refreshMoveSelects();
    wrap.querySelectorAll('.wqe-scs-row').forEach(updateSnippet);
    wrap.querySelectorAll('.wqe-scs-group').forEach(updateGroupCount);
  }

  document.querySelectorAll('.wqe-form-scs').forEach(init);
  window.WQE_SCS_ADMIN = { init: init };
})();
