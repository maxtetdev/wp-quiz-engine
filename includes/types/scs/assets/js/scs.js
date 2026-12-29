/**
 * Фронтенд-логика типа SCS (Single Choice Set).
 *
 * Отвечает за:
 *   - стартовый экран и таймеры (общий на набор / на каждый вопрос);
 *   - показ вопросов по одному, навигацию панелью, автопереход после ответа;
 *   - немедленную проверку (immediate) и итоговую проверку набора;
 *   - блок результатов и повторное прохождение.
 *
 * Скрипт регистрируется в window.WQE_TYPE_HANDLERS.scs и вызывается из wqe.js (boot).
 * Серверную проверку делает WQE_Type_SCS::validate(); сюда приходит её ответ.
 *
 * ВАЖНО: ключ вопроса (`data-item`) — строка вида 'g0i0' (группа + индекс),
 * а не число. Поэтому нигде не приводим его через `+` и сравниваем только строками.
 * Число в data-pos — это лишь позиция на экране.
 */
(function () {
  const U = window.WQE_UTILS || {};

  function bindSCS(box) {
    const root = box.querySelector('.wqe-scs');
    if (!root) return;

    /* --- настройки, пришедшие из data-атрибутов шаблона --- */
    const autoNext    = root.dataset.autoNext === '1';     // автопереход после ответа
    const navPanel    = root.dataset.navPanel === '1';     // панель-ячейки с прогрессом
    const allowNav    = navPanel && root.dataset.allowNav === '1'; // клики по ячейкам
    const timer       = parseInt(root.dataset.timer, 10) || 0;
    const timerMode   = root.dataset.timerMode === 'question' ? 'question' : 'set';
    const startScreen = root.dataset.startScreen === '1';  // показывать «Начать тест»
    const showResults = root.dataset.showResults !== '0';  // финальный блок результатов
    const allowRetry  = root.dataset.allowRetry !== '0';   // кнопка «Пройти заново»

    const items = [...root.querySelectorAll('.wqe-scs-item')];
    if (!items.length) return;

    // Какие именно вопросы показаны — сервер по этому списку понимает выборку из групп.
    // Здесь ключи ('g0i0') как есть, строкой.
    const shownKeys = items.map(el => String(el.dataset.item));

    /* --- элементы разметки --- */
    const dotsBox  = root.querySelector('.wqe-scs-dots');
    const dots     = [...root.querySelectorAll('.wqe-scs-dot')];
    const nav      = root.querySelector('.wqe-scs-nav');
    const prevBtn  = root.querySelector('.wqe-scs-prev');
    const nextBtn  = root.querySelector('.wqe-scs-next');
    const startBox = root.querySelector('.wqe-scs-start');
    const startBtn = root.querySelector('.wqe-scs-start-btn');
    const results  = root.querySelector('.wqe-scs-results');
    const timerEl  = root.querySelector('.wqe-scs-timer');
    const timerNum = timerEl ? timerEl.querySelector('b') : null;

    /* --- состояние --- */
    let started    = false;  // тест уже стартовал
    let current    = 0;      // индекс текущего видимого вопроса
    let setTimerId = null;   // интервал таймера набора
    let qTimerId   = null;   // интервал таймера вопроса
    let setLeft    = timer;  // остаток времени набора
    let qLeft      = timer;  // остаток времени вопроса
    let lastData   = null;   // последний ответ сервера (для drawResults при сбое)
    let finished   = false;  // набор завершён, дальше ответы игнорируем

    const escHtml = s => String(s == null ? '' : s)
      .replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    /* --- таймеры --- */

    const setTimerText = v => {
      if (!timerNum) return;
      timerNum.textContent = Math.max(0, v);
      if (timerEl) timerEl.classList.toggle('is-warning', v <= 10); // краснеет на последних секундах
    };

    const clearSetTimer = () => { if (setTimerId) { clearInterval(setTimerId); setTimerId = null; } };
    const clearQTimer   = () => { if (qTimerId)   { clearInterval(qTimerId);   qTimerId = null;   } };
    const pauseTimers   = () => { clearSetTimer(); clearQTimer(); };

    // Таймер на весь набор. fromScratch = начать с полного значения.
    function startSetTimer(fromScratch) {
      if (timer <= 0 || timerMode !== 'set') return;
      clearSetTimer();
      if (fromScratch) setLeft = timer;
      if (setLeft <= 0) return;
      setTimerText(setLeft);
      setTimerId = setInterval(() => {
        setLeft--;
        if (setLeft <= 0) { clearSetTimer(); setTimerText(0); onTimeUp(); return; }
        setTimerText(setLeft);
      }, 1000);
    }

    // Таймер на текущий вопрос.
    function startQuestionTimer(fromScratch) {
      if (timer <= 0 || timerMode !== 'question') return;
      clearQTimer();
      if (fromScratch) qLeft = timer;
      if (qLeft <= 0) return;
      setTimerText(qLeft);
      qTimerId = setInterval(() => {
        qLeft--;
        if (qLeft <= 0) { clearQTimer(); setTimerText(0); onTimeUp(); return; }
        setTimerText(qLeft);
      }, 1000);
    }

    // Возобновить отсчёт: набор — с остатка, вопрос — с полного значения.
    function resumeTimers() {
      if (!started || finished || box.dataset.wqeLocked === '1' || timer <= 0) return;
      if (timerMode === 'set') {
        if (setLeft > 0) startSetTimer(false);
        return;
      }
      const itemEl = items[current];
      if (itemEl && !itemEl.classList.contains('is-locked')) startQuestionTimer(true);
    }

    // Заблокировать вопрос: повторный ответ невозможен.
    const lockItem = itemEl => {
      if (!itemEl) return;
      itemEl.classList.add('is-locked');
      itemEl.querySelectorAll('input').forEach(i => { i.disabled = true; });
    };

    // Время вышло: либо весь набор, либо текущий вопрос.
    function onTimeUp() {
      if (box.dataset.wqeLocked === '1' || finished) return;

      if (timerMode === 'set') {
        U.showFeedback(box, 'Время вышло', 'is-bad');
        finishAll();
        return;
      }

      const itemEl = items[current];
      if (itemEl && !itemEl.classList.contains('is-locked')) lockItem(itemEl);

      if (current < items.length - 1) {
        // Даём прочитать сообщение и уходим к следующему вопросу.
        U.showFeedback(box, 'Время на вопрос вышло', 'is-bad');
        setTimeout(() => {
          if (current < items.length - 1) {
            U.showFeedback(box, '', '');
            showItem(current + 1);
          }
        }, 800);
      } else {
        finishAll();
      }
    }

    /* --- панель прогресса --- */

    function updateDotsActive() {
      if (!dots.length) return;
      dots.forEach(d => d.classList.toggle('is-active', +d.dataset.pos === current));
    }

    // Раскрасить ячейки по результатам: верно / неверно (без ответа не трогаем).
    // Сравнение по строковому ключу ('g0i0').
    function paintDots(details) {
      if (!dots.length || !Array.isArray(details)) return;
      details.forEach(det => {
        if (Number(det.chosen) < 0) return;
        const dot = dots.find(x => String(x.dataset.item) === String(det.item));
        if (!dot) return;
        dot.classList.remove('is-correct', 'is-wrong');
        dot.classList.add(det.correct ? 'is-correct' : 'is-wrong');
      });
    }

    const allAnswered = () => items.every(el => el.classList.contains('is-locked'));

    // Кнопки «Назад/Далее». forceShow: true — показать, false — скрыть, undefined — по состоянию.
    function syncNavButtons(forceShow) {
      if (!nav || autoNext) return;
      const itemEl = items[current];
      const isLocked = itemEl && itemEl.classList.contains('is-locked');
      const show = forceShow === true || (isLocked && forceShow !== false);
      nav.hidden = !show;
      if (prevBtn) prevBtn.disabled = current <= 0;
      const last = current >= items.length - 1;
      if (nextBtn) {
        nextBtn.disabled = last && !allAnswered();
        nextBtn.textContent = (last && allAnswered()) ? 'Завершить' : 'Далее';
      }
    }

    /* --- показ вопроса --- */

    const showItem = idx => {
      if (idx < 0 || idx > items.length - 1) return;
      items.forEach((el, i) => { el.style.display = i === idx ? '' : 'none'; });
      current = idx;

      const itemEl = items[current];

      // Счётчик «Вопрос x из y» внутри блока (если настройка прогресса включена).
      const prog = itemEl.querySelector('.wqe-scs-progress');
      if (prog) prog.textContent = 'Вопрос ' + (current + 1) + ' из ' + items.length;

      updateDotsActive();
      if (!autoNext) syncNavButtons();

      resumeTimers();
    };

    // Старт теста (по кнопке «Начать тест» или сразу, если стартового экрана нет).
    const begin = () => {
      if (started) return;
      started = true;
      if (startBox) startBox.style.display = 'none';
      if (dotsBox && navPanel) dotsBox.hidden = false;
      showItem(0);
    };

    if (startScreen) {
      if (startBtn) startBtn.addEventListener('click', begin);
    } else {
      begin();
    }

    /* --- клики: retry / навигация / ячейки --- */

    root.addEventListener('click', e => {
      if (e.target.closest('.wqe-scs-retry')) { e.preventDefault(); retry(); return; }

      if (e.target.closest('.wqe-scs-prev')) {
        e.preventDefault();
        if (current > 0) { U.showFeedback(box, '', ''); showItem(current - 1); }
        return;
      }

      if (e.target.closest('.wqe-scs-next')) {
        e.preventDefault();
        if (current >= items.length - 1) {
          if (allAnswered()) finishAll();
          return;
        }
        U.showFeedback(box, '', '');
        showItem(current + 1);
        return;
      }

      const dot = e.target.closest('.wqe-scs-dot');
      if (dot && allowNav) {
        e.preventDefault();
        const pos = +dot.dataset.pos;
        if (pos === current) return;
        U.showFeedback(box, '', '');
        showItem(pos);
      }
    });

    /* --- выбор ответа --- */

    root.addEventListener('change', e => {
      const input = e.target.closest('input[type="radio"]');
      if (!input || box.dataset.wqeLocked === '1' || finished) return;

      const itemEl = input.closest('.wqe-scs-item');
      if (!itemEl || itemEl.classList.contains('is-locked')) return;

      const idx = items.indexOf(itemEl);
      // Ключ вопроса — строка 'g0i0'. Приведение через `+` даёт NaN — не делаем так.
      const key = String(itemEl.dataset.item);

      // Ответ фиксирован: блокируем вопрос и останавливаем таймеры.
      lockItem(itemEl);
      pauseTimers();
      
      sendCheck(key).then(d => {
        if (!d) return;

        if (autoNext) {
          if (idx >= items.length - 1) {
            setTimeout(() => drawResults(d), 700);
          } else {
            setTimeout(() => {
              U.showFeedback(box, '', '');
              showItem(idx + 1);
            }, 900);
          }
        } else {
          syncNavButtons();
        }
      });
    });

    /* --- можно ли пройти заново --- */

    const canRetry = d => {
      if (!allowRetry) return false;
      if (d && typeof d.attempts_left === 'number') return d.attempts_left > 0 && !d.attempts_exhausted;
      if (box.dataset.wqeLeft !== undefined) return +box.dataset.wqeLeft > 0;
      return true;
    };

    /* --- финальный экран --- */

    const drawResults = d => {
      if (!results) return;
      finished = true;
      pauseTimers();
      box.dataset.wqeLocked = '1';

      const retryOk = canRetry(d);
      const passed  = !!(d && (d.passed === true || d.correct === true));

      // Нижний фидбэк всегда соответствует ИТОГУ набора, а не последнему
      // частному ответу. Без этой строки после immediate-проверки внизу
      // висит её вердикт («Неверно»), хотя тест пройден.
      U.showFeedback(
        box,
        (d && d.feedback) ? d.feedback : (passed ? 'Тест пройден' : 'Тест не пройден'),
        passed ? 'is-ok' : 'is-bad'
      );

      // Если блок результатов скрыт — оставляем только кнопку повтора.
      if (!showResults) {
        if (!retryOk) { results.hidden = true; results.innerHTML = ''; return; }
        results.innerHTML = '<button type="button" class="wqe-scs-retry">Пройти заново</button>';
        results.hidden = false;
        return;
      }

      const det   = (d && Array.isArray(d.details)) ? d.details : [];
      const total = items.length;
      const right = det.filter(x => x.correct).length;
      // В деталях сервер отдаёт item ('g0i0') и num (1..N). Для списка ошибок
      // берём num — иначе 'g0i0' + 1 = 'g0i01'.
      const wrong = det.filter(x => !x.correct && Number(x.chosen) >= 0).map(x => x.num);
      const miss  = det.filter(x => !x.correct && Number(x.chosen) < 0).map(x => x.num);

      const percent = (d && typeof d.percent === 'number') ? d.percent : null;
      const passPct = (d && typeof d.pass_percent === 'number') ? d.pass_percent : null;

      let html = '<h3>Результат</h3>';
      html += '<div>Верно: <b>' + right + '</b> из ' + total + (percent !== null ? ' — <b>' + percent + '%</b>' : '') + '</div>';
      if (passPct !== null) {
        html += '<div>Проходной балл: <b>' + passPct + '%</b> — ' +
          (passed ? '<span class="wqe-scs-pass">тест пройден</span>' : '<span class="wqe-scs-fail">тест не пройден</span>') +
          '</div>';
      }
      if (d && typeof d.score === 'number' && typeof d.max === 'number') {
        html += '<div>Баллы: <b>' + d.score + '</b> из ' + d.max + '</div>';
      }
      if (wrong.length) html += '<div>Ошибки в вопросах: ' + wrong.join(', ') + '</div>';
      if (miss.length)  html += '<div>Без ответа: ' + miss.join(', ') + '</div>';
      if (d && d.feedback) html += '<div class="wqe-scs-res-feedback">' + escHtml(d.feedback) + '</div>';
      if (retryOk) html += '<button type="button" class="wqe-scs-retry">Пройти заново</button>';

      results.innerHTML = html;
      results.hidden = false;
      if (U.renderMathIn) U.renderMathIn(results);
    };

    /* --- сброс и повторное прохождение --- */

    const resetAll = () => {
      pauseTimers();
      setLeft  = timer;
      qLeft    = timer;
      finished = false;
      setTimerText(timer);
      items.forEach(el => {
        el.classList.remove('is-locked', 'is-correct', 'is-wrong');
        el.style.display = 'none';
        el.querySelectorAll('.wqe-opt-wrap').forEach(w => w.classList.remove('is-correct', 'is-wrong', 'is-missed'));
        el.querySelectorAll('input').forEach(i => {
          if (i.type === 'radio') i.checked = false;
          i.disabled = false;
        });
        el.querySelectorAll('.wqe-opt-feedback').forEach(f => { f.hidden = true; f.innerHTML = ''; });
      });
      dots.forEach(d => d.classList.remove('is-correct', 'is-wrong', 'is-active'));
      if (dotsBox) dotsBox.hidden = true;
      if (results) { results.hidden = true; results.innerHTML = ''; }
      if (nav) nav.hidden = true;
      delete box.dataset.wqeLocked;
      delete box.dataset.wqeBusy;
      U.showFeedback(box, '', '');
      lastData = null;
    };

    const retry = () => {
      resetAll();
      started = false;
      begin();
    };

    // Завершить набор: последняя проверка всех ответов + экран результатов.
    const finishAll = async () => {
      if (finished) return;
      pauseTimers();
      const d = await sendCheck(null, true);
      if (d) drawResults(d);
      else if (lastData) drawResults(lastData);
    };

    /* --- запрос к серверу --- */

    /**
     * Отправить ответы на проверку.
     * @param {string|null} onlyItem  ключ вопроса ('g0i0') для немедленной проверки; null — весь набор.
     * @param {boolean}     force     игнорировать флаг блокировки (финальная проверка).
     * @returns {Promise<object|null>} ответ сервера или null при ошибке.
     */
    const sendCheck = async (onlyItem, force) => {
      if (!force && (box.dataset.wqeLocked === '1' || box.dataset.wqeBusy === '1')) return null;
      if (box.dataset.wqeBusy === '1') return null; // защита от двойного клика
      box.dataset.wqeBusy = '1';

      const single = onlyItem !== null && onlyItem !== undefined;

      if (!single) {
        U.showFeedback(box, '…', '');
      }

      try {
        const payload = U.collect(box);
        payload.shown  = shownKeys;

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
            response: payload
          })
        });

        const d = await res.json();

        if (!res.ok || d.code) {
          U.showFeedback(box, 'Ошибка: ' + (d.code || d.message || res.status), 'is-bad');
          return null;
        }
        if (d.error === 'attempts_exhausted') {
          U.showFeedback(box, d.message || 'Лимит попыток исчерпан', 'is-bad');
          if (d.attempts_max) U.renderAttempts(box, 0, d.attempts_max);
          U.lockBox(box);
          return null;
        }

        lastData = d;

        // Вердикт:
        //   - при проверке одного вопроса — по его детали (строковое сравнение ключа);
        //   - при финальной проверке — по итогу набора.
        // Числовое сравнение здесь было ошибкой: 'g0i0' → NaN, деталь не находилась,
        // и код падал в d.correct (это флаг набора, а не вопроса) → ложное «Неверно».
        let text, kind;
        if (single) {
          const det = (d.details || []).find(x => String(x.item) === String(onlyItem));
          const isAuto = /^Верно \d+ из \d+/.test(d.feedback || '');

          let ok;
          if (det)                     ok = !!det.correct;
          else if (d.passed === true)  ok = true;   // весь набор пройден — и этот точно верен
          // иначе ok = undefined — вердикт не показываем, чтобы не соврать

          if (ok === undefined) {
            text = isAuto ? '' : (d.feedback || '');
            kind = '';
          } else {
            text = (d.feedback && !isAuto) ? d.feedback : (ok ? 'Верно' : 'Неверно');
            kind = ok ? 'is-ok' : 'is-bad';
          }
        } else {
          const passed = d.passed === true || d.correct === true;
          text = d.feedback || (passed ? 'Тест пройден' : 'Тест не пройден');
          kind = passed ? 'is-ok' : 'is-bad';
        }

        U.showFeedback(box, text, kind);

        applySCSHighlight(box, d, onlyItem);

        if (Array.isArray(d.details)) paintDots(d.details);

        // Фидбэки к вариантам, отфильтрованные по текущему вопросу.
        if (d.options_feedback) {
          Object.keys(d.options_feedback).forEach(k => {
            const parts = k.split(':');
            if (single && parts[0] !== String(onlyItem)) return;
            const item = box.querySelector('.wqe-scs-item[data-item="' + parts[0] + '"]');
            if (!item) return;
            const fbEl = item.querySelector('.wqe-opt-feedback[data-for="' + parts[1] + '"]');
            if (!fbEl) return;
            fbEl.hidden = false;
            fbEl.innerHTML = d.options_feedback[k];
            if (U.renderMathIn) U.renderMathIn(fbEl);
          });
        }

        if (typeof d.attempts_max === 'number' && d.attempts_max > 0) {
          U.renderAttempts(box, d.attempts_left, d.attempts_max);
          box.dataset.wqeLeft = String(d.attempts_left ?? 0);
          if (d.attempts_exhausted) U.lockBox(box);
        }

        box.dispatchEvent(new CustomEvent('wqe:answered', { detail: d, bubbles: true }));
        return d;
      } catch (err) {
        U.showFeedback(box, 'Ошибка сети: ' + err.message, 'is-bad');
        return null;
      } finally {
        delete box.dataset.wqeBusy;
      }
    };
  }

  /**
   * Подсветка ответов после проверки.
   * onlyItem = null — весь набор; иначе только этот вопрос (сравнение строкой).
   */
  function applySCSHighlight(box, d, onlyItem) {
    if (!d || !Array.isArray(d.details)) return;

    // Флаг приходит по-разному: true / 1 / "1". Явно, чтобы не полагаться на truthy.
    const highlight = d.highlight === true || d.highlight === 1 || d.highlight === '1';
    const only = (onlyItem === null || onlyItem === undefined) ? null : String(onlyItem);

    d.details.forEach(det => {
      if (only !== null && String(det.item) !== only) return;
      const item = box.querySelector('.wqe-scs-item[data-item="' + det.item + '"]');
      if (!item) return;

      const chosen = Number(det.chosen);
      const ok     = !!det.correct;

      if (!highlight) {
        // Подсветка правильных ответов выключена: красим ТОЛЬКО выбранный
        // вариант — зелёным при верном ответе, красным при неверном.
        // Сам правильный вариант не раскрываем.
        item.classList.remove('is-correct', 'is-wrong');
        item.querySelectorAll('.wqe-opt-wrap').forEach(w => {
          w.classList.remove('is-correct', 'is-wrong', 'is-missed', 'is-chosen');
          if (+w.dataset.opt === chosen) w.classList.add(ok ? 'is-correct' : 'is-wrong');
        });
        return;
      }

      // Полная подсветка: выбранный верный — зелёный, выбранный неверный — красный,
      // правильный, но не выбранный — жёлтый (is-missed).
      item.classList.toggle('is-correct', ok);
      item.classList.toggle('is-wrong',   chosen >= 0 && !ok);
      item.querySelectorAll('.wqe-opt-wrap').forEach(wrap => {
        wrap.classList.remove('is-correct', 'is-wrong', 'is-missed', 'is-chosen');
        const opt = +wrap.dataset.opt;
        if (opt === chosen && ok)       wrap.classList.add('is-correct');
        else if (opt === chosen && !ok) wrap.classList.add('is-wrong');
        else if (opt === det.expected && chosen !== det.expected) wrap.classList.add('is-missed');
      });
    });
  }

  // Регистрация в общем реестре обработчиков типов (см. wqe.js → boot()).
  window.WQE_TYPE_HANDLERS = window.WQE_TYPE_HANDLERS || {};
  window.WQE_TYPE_HANDLERS.scs = bindSCS;
})();
