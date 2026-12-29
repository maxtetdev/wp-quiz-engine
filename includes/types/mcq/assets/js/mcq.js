/**
 * Фронтенд-логика типа MCQ.
 *
 * После проверки:
 *   - вопрос блокируется, «Проверить» скрывается, показывается «Повторить»;
 *   - если задан лимит попыток — рядом выводится счётчик оставшихся;
 *   - когда попытки исчерпаны — только надпись «Вы потратили все свои попытки»;
 *   - подсветка:
 *       highlight=true  — полная (верный-выбран, неверный-выбран, пропущен верный);
 *       highlight=false — только выбранные: зелёный при верном, красный при неверном,
 *                         правильные невыбранные не раскрываются (chosen_correct).
 */
(function () {
  const U = window.WQE_UTILS || {};

  // Подсветка при выключенном highlight: красим только то, что ученик выбрал.
  function applyChosenHighlight(box, d) {
    const map = (d && d.chosen_correct) ? d.chosen_correct : null;

    box.querySelectorAll('.wqe-opt-wrap').forEach(w => {
      w.classList.remove('is-correct', 'is-wrong', 'is-missed', 'is-chosen');
      const input = w.querySelector('input');
      if (!input || !input.checked || !map) return;
      const ok = !!map[String(input.value)];
      w.classList.add(ok ? 'is-correct' : 'is-wrong');
    });
  }

  function bindMCQ(box) {
    const submit = box.querySelector('.wqe-actions .wqe-submit') || box.querySelector('.wqe-submit');
    const retry  = box.querySelector('.wqe-retry');
    const note   = box.querySelector('.wqe-mcq-note');

    const softLock = () => {
      box.querySelectorAll('.wqe-options input').forEach(el => { el.disabled = true; });
    };
    const softUnlock = () => {
      box.querySelectorAll('.wqe-options input').forEach(el => { el.disabled = false; });
    };

    const showOnly = which => {
      if (submit) { submit.hidden = which !== 'submit'; submit.disabled = which !== 'submit'; }
      if (retry)  retry.hidden  = which !== 'retry';
    };

    const setNote = (text, isExhausted) => {
      if (!note) return;
      note.textContent = text || '';
      note.hidden = !text;
      note.classList.toggle('is-exhausted', !!isExhausted);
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
      setNote('', false);
      showOnly('submit');
      delete box.dataset.state;
    };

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
            response: U.collect(box) // { choices: [числа] }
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
          btn.disabled = false;
          return;
        }

        if (d.error === 'attempts_exhausted') {
          U.showFeedback(box, d.message || 'Лимит попыток исчерпан', 'is-bad');
          softLock();
          showOnly('none');
          setNote('Вы потратили все свои попытки', true);
          U.lockBox(box);
          return;
        }

        const passed = d.correct === true;
        U.showFeedback(box, d.feedback || (passed ? 'Верно' : 'Неверно'), passed ? 'is-ok' : 'is-bad');
        U.showOptionFeedback(box, d.options_feedback);
        box.dataset.state = d.status || 'answered';

        // Подсветка: полная при highlight, иначе только выбранные.
        if (d.highlight) U.applyMcqHighlight(box, d);
        else             applyChosenHighlight(box, d);

        softLock();

        const maxAtt  = (typeof d.attempts_max === 'number' && d.attempts_max > 0) ? d.attempts_max : 0;
        const leftAtt = (typeof d.attempts_left === 'number') ? d.attempts_left : null;
        const exhausted = !!d.attempts_exhausted || (maxAtt > 0 && leftAtt !== null && leftAtt <= 0);

        if (exhausted) {
          showOnly('none');
          setNote('Вы потратили все свои попытки', true);
          if (typeof d.attempts_max === 'number' && d.attempts_max > 0) U.renderAttempts(box, 0, d.attempts_max);
          U.lockBox(box);
        } else if (maxAtt > 0) {
          showOnly('retry');
          setNote('Осталось попыток: ' + (leftAtt ?? maxAtt) + ' из ' + maxAtt, false);
          if (U.renderAttempts) U.renderAttempts(box, leftAtt ?? 0, maxAtt);
        } else {
          showOnly('retry');
          setNote('', false);
        }

        box.dispatchEvent(new CustomEvent('wqe:answered', { detail: d, bubbles: true }));
      } catch (err) {
        U.showFeedback(box, 'Ошибка сети', 'is-bad');
      } finally {
        delete box.dataset.wqeBusy;
      }
    });
  }

  window.WQE_TYPE_HANDLERS = window.WQE_TYPE_HANDLERS || {};
  window.WQE_TYPE_HANDLERS.mcq = bindMCQ;
})();