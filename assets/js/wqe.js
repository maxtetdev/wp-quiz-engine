(function () {
  window.WQE_JS_VERSION = 'scs-registry-v2';

  const RENDER_SEL = '.wqe-q, .wqe-opt span, .wqe-card-front, .wqe-card-back, .wqe-scs-q, .wqe-scs-progress';
  const SKIP_TAGS  = /^(INPUT|SELECT|TEXTAREA|SCRIPT|STYLE|CODE|PRE|KBD|SAMP)$/;

  function walkMath(node) {
    [...node.childNodes].forEach(n => {
      if (n.nodeType === 3) {
        const src = n.nodeValue;
        if (!src || src.indexOf('$') === -1) return;
        const html = src
          .replace(/\$\$([\s\S]+?)\$\$/g, (_, t) => katex.renderToString(t, { displayMode: true, throwOnError: false }))
          .replace(/\$([^$\n]+?)\$/g,      (_, t) => katex.renderToString(t, { throwOnError: false }));
        if (html !== src) {
          const tmp = document.createElement('span');
          tmp.innerHTML = html;
          n.replaceWith(...tmp.childNodes);
        }
      } else if (n.nodeType === 1 && !SKIP_TAGS.test(n.tagName)) {
        walkMath(n);
      }
    });
  }

  function renderMath(root) {
    if (!window.katex) return;
    root.querySelectorAll(RENDER_SEL).forEach(el => {
      if (el.dataset.katexDone) return;
      el.dataset.katexDone = '1';
      walkMath(el);
    });
  }

  function renderMathIn(el) {
    if (!window.katex || !el) return;
    walkMath(el);
  }

  function collect(box) {
    const t = box.dataset.wqeType;

    if (t === 'mcq') {
      return { choices: [...box.querySelectorAll('input:checked')].map(i => +i.value) };
    }
    if (t === 'truefalse') {
      return { value: box.querySelector('input:checked')?.value ?? null };
    }
    if (t === 'gapfill') {
      const gaps = [];
      box.querySelectorAll('.wqe-gapfill [data-gap]').forEach(el => {
        gaps[+el.dataset.gap - 1] = el.value;
      });
      return { gaps };
    }
    if (t === 'dragwords') {
      return { gaps: [...box.querySelectorAll('.wqe-drop')].map(d => d.dataset.word ? +d.dataset.word : null) };
    }
    if (t === 'markwords') {
      return { selected: [...box.querySelectorAll('.wqe-word[aria-pressed="true"]')].map(b => +b.dataset.i) };
    }
    if (t === 'dialogcards') return {};
    if (t === 'scs') {
      const choices = {};
      box.querySelectorAll('.wqe-scs-item').forEach(item => {
        const checked = item.querySelector('input[type="radio"]:checked');
        if (checked) choices[item.dataset.item] = +checked.value;
      });
      return { choices };
    }
    if (t === 'questionset') {
      const answers = {};
      box.querySelectorAll(':scope > .wqe-set > .wqe-set-item > .wqe-child').forEach(c => {
        answers[c.dataset.wqeId] = collect(c);
      });
      return { answers };
    }
    return {};
  }

  function applyMcqHighlight(box, d) {
    if (!d || !d.highlight || !Array.isArray(d.correct_choices)) return;
    const correct = new Set(d.correct_choices.map(Number));
    box.querySelectorAll('.wqe-opt-wrap').forEach(wrap => {
      wrap.classList.remove('is-correct', 'is-wrong', 'is-missed');
      const input  = wrap.querySelector('input');
      const i      = input ? +input.value : -1;
      const chosen = !!(input && input.checked);
      if (chosen && correct.has(i))       wrap.classList.add('is-correct');
      else if (chosen && !correct.has(i)) wrap.classList.add('is-wrong');
      else if (!chosen && correct.has(i)) wrap.classList.add('is-missed');
    });
  }

  function bindDragWords(box) {
    let picked = null;
    const pick = chip => {
      box.querySelectorAll('.wqe-chip.is-picked').forEach(c => c.classList.remove('is-picked'));
      picked = chip || null;
      if (picked) picked.classList.add('is-picked');
    };
    const clearDrop = drop => {
      if (!drop.dataset.word) return;
      const prev = box.querySelector(`.wqe-chip[data-word="${drop.dataset.word}"]`);
      if (prev) prev.hidden = false;
      drop.textContent = '';
      delete drop.dataset.word;
      delete drop.dataset.raw;
    };
    const fillDrop = (drop, chip) => {
      if (!drop || !chip) return;
      clearDrop(drop);
      const raw = chip.dataset.raw || chip.textContent;
      drop.textContent = raw;
      drop.dataset.word = chip.dataset.word;
      drop.dataset.raw  = raw;
      chip.hidden = true;
      renderMathIn(drop);
      pick(null);
    };
    box.addEventListener('click', e => {
      const chip = e.target.closest('.wqe-chip');
      if (chip) return pick(chip === picked ? null : chip);
      const drop = e.target.closest('.wqe-drop');
      if (!drop) return;
      if (drop.dataset.word) clearDrop(drop);
      else fillDrop(drop, picked);
    });
    box.addEventListener('dragstart', e => {
      const chip = e.target.closest('.wqe-chip');
      if (!chip) return;
      pick(chip);
      e.dataTransfer.setData('text/plain', chip.dataset.word);
    });
    box.addEventListener('dragover', e => {
      if (e.target.closest('.wqe-drop')) e.preventDefault();
    });
    box.addEventListener('drop', e => {
      const drop = e.target.closest('.wqe-drop');
      if (!drop) return;
      e.preventDefault();
      fillDrop(drop, picked);
    });
  }

  function bindMarkWords(box) {
    box.addEventListener('click', e => {
      const w = e.target.closest('.wqe-word');
      if (!w) return;
      w.setAttribute('aria-pressed', w.getAttribute('aria-pressed') === 'true' ? 'false' : 'true');
    });
  }

  function bindDialogCards(box) {
    const cards = [...box.querySelectorAll('.wqe-card')];
    if (!cards.length) return;
    let cur = 0;
    const counter = box.querySelector('.wqe-counter');
    const prevBtn = box.querySelector('.wqe-prev');
    const nextBtn = box.querySelector('.wqe-next');
    const sync = () => {
      cards.forEach((c, i) => { c.hidden = i !== cur; });
      if (counter) counter.textContent = (cur + 1) + ' / ' + cards.length;
      if (prevBtn) prevBtn.disabled = cur === 0;
      if (nextBtn) nextBtn.disabled = cur === cards.length - 1;
    };
    box.addEventListener('click', e => {
      if (e.target.closest('.wqe-next')) { cur = Math.min(cur + 1, cards.length - 1); sync(); return; }
      if (e.target.closest('.wqe-prev')) { cur = Math.max(cur - 1, 0); sync(); return; }
      if (e.target.closest('.wqe-flip')) {
        const c = cards[cur];
        const f = c.querySelector('.wqe-card-front');
        const b = c.querySelector('.wqe-card-back');
        const showBack = b.hidden;
        f.hidden = showBack;
        b.hidden = !showBack;
      }
    });
    sync();
  }

  function showFeedback(box, text, kind) {
    const fb = box.querySelector(':scope > .wqe-feedback') || box.querySelector('.wqe-feedback');
    if (!fb) return;
    fb.textContent = text;
    fb.className = 'wqe-feedback' + (kind ? ' ' + kind : '');
  }

  function showOptionFeedback(box, map) {
    box.querySelectorAll('.wqe-opt-feedback').forEach(el => {
      el.hidden = true;
      el.innerHTML = '';
    });
    if (!map) return;
    Object.keys(map).forEach(i => {
      const el = box.querySelector('.wqe-opt-feedback[data-for="' + i + '"]');
      if (!el) return;
      el.hidden = false;
      el.innerHTML = map[i];
      renderMathIn(el);
    });
  }

  function markGapfill(box, details) {
    if (!Array.isArray(details)) return;
    const wrap = box.querySelector('.wqe-gapfill');
    if (!wrap) return;
    wrap.classList.add('is-checked');
    wrap.querySelectorAll('[data-gap]').forEach(el => {
      const i = +el.dataset.gap - 1;
      el.removeAttribute('data-gap-correct');
      if (!details[i]) return;
      el.dataset.gapCorrect = details[i].correct ? '1' : '0';
    });
  }

  function lockBox(box) {
    box.dataset.wqeLocked = '1';
    box.querySelectorAll('input, select, textarea').forEach(el => { el.disabled = true; });
    box.querySelectorAll('.wqe-submit, .wqe-scs-next, .wqe-scs-prev').forEach(b => { b.disabled = true; });
  }

  function renderAttempts(box, left, max) {
    const el = box.querySelector(':scope > .wqe-attempts');
    if (!el) return;
    if (left > 0) {
      el.innerHTML = 'Осталось попыток: <b>' + left + '</b> из ' + max;
      el.classList.remove('is-exhausted');
    } else {
      el.textContent = 'Лимит попыток исчерпан (' + max + ').';
      el.classList.add('is-exhausted');
    }
  }

  window.WQE_UTILS = {
    renderMath,
    renderMathIn,
    collect,
    applyMcqHighlight,
    showFeedback,
    showOptionFeedback,
    markGapfill,
    lockBox,
    renderAttempts
  };

  function boot() {
    document.querySelectorAll('.wqe').forEach(box => {
      if (box.classList.contains('wqe-child')) return;
      renderMath(box);

      const hasModuleHandler = typeof window.WQE_TYPE_HANDLERS?.[box.dataset.wqeType] === 'function';

      if (!hasModuleHandler && box.dataset.wqeType === 'dragwords')   bindDragWords(box);
      if (!hasModuleHandler && box.dataset.wqeType === 'markwords')   bindMarkWords(box);
      if (!hasModuleHandler && box.dataset.wqeType === 'dialogcards') bindDialogCards(box);


      const handler = window.WQE_TYPE_HANDLERS && window.WQE_TYPE_HANDLERS[box.dataset.wqeType];
      if (typeof handler === 'function') handler(box);

      if (box.dataset.wqeLocked === '1') {
        lockBox(box);
        if (box.dataset.wqeMax) renderAttempts(box, 0, +box.dataset.wqeMax);
      }

      box.addEventListener('click', async e => {
        const btn = e.target.closest('.wqe-submit');
        if (!btn || btn.closest('.wqe') !== box) return;
        if (box.dataset.wqeType === 'scs') return;
        if (typeof window.WQE_TYPE_HANDLERS?.[box.dataset.wqeType] === 'function') return;

        if (box.dataset.wqeLocked === '1' || box.dataset.wqeBusy === '1') return;

        box.dataset.wqeBusy = '1';
        btn.disabled = true;
        showFeedback(box, '…', '');

        try {
          const res = await fetch(WQE.rest, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
              'Content-Type': 'application/json',
              'X-WP-Nonce': (window.WQE && WQE.nonce) || ''
            },
            body: JSON.stringify({
              activity_id: +box.dataset.wqeId,
              nonce: box.dataset.wqeNonce,
              response: collect(box)
            })
          });

          const d = await res.json();

          if (!res.ok || d.code) {
            const map = {
              bad_nonce: 'Сессия устарела — обновите страницу.',
              not_found: 'Упражнение не найдено.',
              bad_type: 'У упражнения не задан тип — сохраните его в админке.',
              no_validation: 'Тип не поддерживает проверку.'
            };
            showFeedback(box, map[d.code] || ('Ошибка: ' + (d.code || res.status)), 'is-bad');
            return;
          }

          if (d.error === 'attempts_exhausted') {
            showFeedback(box, d.message || 'Лимит попыток исчерпан', 'is-bad');
            if (d.attempts_max) renderAttempts(box, 0, d.attempts_max);
            lockBox(box);
            return;
          }

          let text, kind;
          if (d.correct === true)       { text = d.feedback || 'Верно';   kind = 'is-ok'; }
          else if (d.correct === false) { text = d.feedback || 'Неверно'; kind = 'is-bad'; }
          else                          { text = d.feedback || 'Принято'; kind = ''; }

          showFeedback(box, text, kind);
          showOptionFeedback(box, d.options_feedback);
          box.dataset.state = d.status || 'answered';

          if (box.dataset.wqeType === 'gapfill'   && d.highlight) markGapfill(box, d.details);
          if (box.dataset.wqeType === 'mcq'       && d.highlight) applyMcqHighlight(box, d);
          if (box.dataset.wqeType === 'truefalse' && d.highlight) applyMcqHighlight(box, d);

          if (typeof d.attempts_max === 'number' && d.attempts_max > 0) {
            renderAttempts(box, d.attempts_left, d.attempts_max);
            if (d.attempts_exhausted) lockBox(box);
          }

          box.dispatchEvent(new CustomEvent('wqe:answered', { detail: d, bubbles: true }));
        } catch (err) {
          showFeedback(box, 'Ошибка сети', 'is-bad');
        } finally {
          delete box.dataset.wqeBusy;
          if (box.dataset.wqeLocked !== '1') btn.disabled = false;
        }
      });
    });
  }

  window.WQE_BOOT = boot;

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
