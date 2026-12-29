(function () {
  function allGapsFilled(box) {
    const nodes = box.querySelectorAll('[data-gap]');
    if (!nodes.length) return false;
    for (const el of nodes) {
      if ((el.value || '').trim() === '') return false;
    }
    return true;
  }

  function updateSubmit(box) {
    const submit = box.querySelector('.wqe-submit');
    if (submit) submit.disabled = !allGapsFilled(box);
  }

  function collectGaps(box) {
    const gaps = [];
    box.querySelectorAll('[data-gap]').forEach((el) => {
      const idx = parseInt(el.dataset.gap, 10) - 1;
      gaps[idx] = el.value;
    });
    return gaps;
  }

  function correctAnswer(el) {
    if (el.dataset.accept) {
      try {
        const arr = JSON.parse(el.dataset.accept);
        if (Array.isArray(arr) && arr.length) return arr.join(' | ');
      } catch (e) {}
      return el.dataset.accept || '';
    }
    if (el.dataset.correct) return el.dataset.correct;
    return '';
  }

  function applyResult(box, result) {
    const details = Array.isArray(result.details) ? result.details : [];
    const highlight = !!result.highlight;

    box.querySelectorAll('[data-gap]').forEach((el) => {
      const n = parseInt(el.dataset.gap, 10);
      const item = details.find((d) => parseInt(d.gap, 10) === n) || {};
      const ok = !!item.correct;

      el.disabled = true;
      el.classList.add(ok ? 'is-correct' : 'is-incorrect');

      // Правильный ответ подсвечиваем только при неверном ответе.
      if (highlight && !ok) {
        const answer = correctAnswer(el);
        if (answer && !el.parentNode.querySelector('.wqe-correct-answer')) {
          const span = document.createElement('span');
          span.className = 'wqe-correct-answer';
          span.textContent = '✓ ' + answer;
          el.parentNode.insertBefore(span, el.nextSibling);
        }
      }
    });

    const fb = box.querySelector('.wqe-feedback');
    if (fb) fb.textContent = result.feedback || (result.correct === false ? 'Неверно' : 'Верно');

    const submit = box.querySelector('.wqe-submit');
    if (submit) submit.style.display = 'none';

    const retry = box.querySelector('.wqe-retry');
    if (retry) retry.style.display = '';
  }

  function resetGaps(box) {
    box.querySelectorAll('[data-gap]').forEach((el) => {
      el.disabled = false;
      el.classList.remove('is-correct', 'is-incorrect');
      if (el.tagName === 'SELECT') el.selectedIndex = 0;
      else el.value = '';
    });

    box.querySelectorAll('.wqe-correct-answer').forEach((el) => el.remove());

    const fb = box.querySelector('.wqe-feedback');
    if (fb) fb.textContent = '';

    const submit = box.querySelector('.wqe-submit');
    if (submit) {
      submit.disabled = true;
      submit.style.display = '';
    }

    const retry = box.querySelector('.wqe-retry');
    if (retry) retry.style.display = 'none';

    updateSubmit(box);
  }

  function bindGapfill(box) {
    const submit = box.querySelector('.wqe-submit');
    const retry = box.querySelector('.wqe-retry');
    if (!submit) return;

    box.querySelectorAll('[data-gap]').forEach((el) => {
      el.addEventListener('input', () => updateSubmit(box));
      el.addEventListener('change', () => updateSubmit(box));
    });
    updateSubmit(box);

    submit.addEventListener('click', async () => {
      if (submit.disabled || !allGapsFilled(box)) return;

      const response = { gaps: collectGaps(box) };
      const payload = {
        activity_id: parseInt(box.dataset.wqeId, 10),
        nonce: box.dataset.wqeNonce || '',
        response,
      };

      try {
        const res = await fetch(WQE.rest, {
          method: 'POST',
          credentials: 'same-origin',
          headers: {
            'Content-Type': 'application/json',
            'X-WP-Nonce': WQE.nonce || '',
          },
          body: JSON.stringify(payload),
        });
        const json = await res.json();
        applyResult(box, json);
      } catch (e) {
        console.error('WP Quiz Engine gapfill check failed', e);
      }
    });

    if (retry) {
      retry.addEventListener('click', () => resetGaps(box));
    }
  }

  window.WQE_TYPE_HANDLERS = window.WQE_TYPE_HANDLERS || {};
  window.WQE_TYPE_HANDLERS.gapfill = bindGapfill;
})();
