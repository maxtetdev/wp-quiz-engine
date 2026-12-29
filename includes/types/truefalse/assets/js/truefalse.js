/**
 * Фронт-логика True/False.
 *
 *   - «Проверить» активна, только когда выбран ответ;
 *   - после проверки вопрос блокируется, «Проверить» → «Повторить»;
 *   - лимита попыток и подсветки правильных ответов нет;
 *   - max всегда 1 балл (сервер возвращает это в validate()).
 */
(function () {
  const U = window.WQE_UTILS || {};

  function bindTrueFalse(box) {
    const submit = box.querySelector('.wqe-actions .wqe-submit');
    const retry  = box.querySelector('.wqe-retry');
    const inputs = () => box.querySelectorAll('.wqe-options input');

    const syncSubmit = () => {
      if (!submit || submit.hidden) return;
      submit.disabled = ![...box.querySelectorAll('input[type="radio"]')].some(i => i.checked);
    };

    const softLock   = () => inputs().forEach(el => { el.disabled = true; });
    const softUnlock = () => inputs().forEach(el => {
      el.disabled = false;
      if (el.type === 'radio') el.checked = false;
    });

    const showOnly = which => {
      if (submit) { submit.hidden = which !== 'submit'; submit.disabled = which !== 'submit'; }
      if (retry)  retry.hidden  = which !== 'retry';
    };

    const resetTask = () => {
      softUnlock();
      box.querySelectorAll('.wqe-opt-wrap').forEach(w => {
        w.classList.remove('is-correct', 'is-wrong', 'is-missed', 'is-chosen');
      });
      box.querySelectorAll('.wqe-opt-feedback').forEach(el => {
        el.hidden = true;
        el.innerHTML = '';
      });
      U.showFeedback(box, '', '');
      showOnly('submit');
      syncSubmit();
      delete box.dataset.state;
    };

    box.addEventListener('change', e => {
      if (e.target.closest('.wqe-options')) syncSubmit();
    });
    syncSubmit();

    if (retry) {
      retry.addEventListener('click', e => {
        e.preventDefault();
        if (box.dataset.wqeLocked === '1') return;
        resetTask();
      });
    }

    box.addEventListener('click', async e => {
      const btn = e.target.closest('.wqe-submit');
      if (!btn || btn.closest('.wqe') !== box) return;
      if (box.dataset.wqeLocked === '1' || box.dataset.wqeBusy === '1') return;
      if (btn.disabled) return;

      box.dataset.wqeBusy = '1';
      btn.disabled = true;
      U.showFeedback(box, '…', '');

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
            response: U.collect(box)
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
          U.showFeedback(box, map[d.code] || ('Ошибка: ' + (d.code || res.status)), 'is-bad');
          syncSubmit();
          return;
        }

        const passed = d.correct === true;
        U.showFeedback(box, d.feedback || (passed ? 'Верно' : 'Неверно'), passed ? 'is-ok' : 'is-bad');
        U.showOptionFeedback(box, d.options_feedback);
        box.dataset.state = d.status || 'answered';

        // Подсветка выбранного ответа: верно — зелёный, неверно — красный.
        // Правильный ответ не раскрываем.
        const chosenInput = box.querySelector('.wqe-options input[type="radio"]:checked');
        if (chosenInput) {
            const wrap = chosenInput.closest('.wqe-opt-wrap');
            if (wrap) {
                box.querySelectorAll('.wqe-opt-wrap').forEach(w =>
                w.classList.remove('is-correct', 'is-wrong', 'is-missed', 'is-chosen')
                );
                wrap.classList.add(passed ? 'is-correct' : 'is-wrong');
            }
        }

        softLock();
        showOnly('retry');

        box.dispatchEvent(new CustomEvent('wqe:answered', { detail: d, bubbles: true }));
      } catch (err) {
        U.showFeedback(box, 'Ошибка сети', 'is-bad');
        syncSubmit();
      } finally {
        delete box.dataset.wqeBusy;
      }
    });
  }

  window.WQE_TYPE_HANDLERS = window.WQE_TYPE_HANDLERS || {};
  window.WQE_TYPE_HANDLERS.truefalse = bindTrueFalse;
})();
