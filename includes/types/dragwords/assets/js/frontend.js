(function () {
  function allDropsFilled(box) {
    var drops = box.querySelectorAll('.wqe-drop');
    for (var i = 0; i < drops.length; i++) {
      if (!drops[i].dataset.chip) return false;
    }
    return true;
  }

  function updateSubmit(box) {
    var submit = box.querySelector('.wqe-submit');
    if (submit) submit.disabled = !allDropsFilled(box);
  }

  function bindDraggable(box) {
    var chips = box.querySelectorAll('.wqe-chip');
    var drops = box.querySelectorAll('.wqe-drop');
    var selectedChip = null;

    function setSelected(chip) {
      if (selectedChip) selectedChip.classList.remove('is-selected');
      selectedChip = chip;
      if (selectedChip) selectedChip.classList.add('is-selected');
    }

    function placeChip(drop, chip) {
      if (!chip || drop.dataset.chip) return;
      drop.dataset.chip = chip.dataset.word;
      drop.dataset.raw = chip.dataset.raw;
      drop.textContent = chip.dataset.raw;

      if (window.WQE_UTILS && typeof window.WQE_UTILS.renderMathIn === 'function') {
        window.WQE_UTILS.renderMathIn(drop);
      }

      chip.setAttribute('data-used', '1');
      chip.classList.add('is-used');
      chip.classList.remove('is-selected');
      setSelected(null);
      updateSubmit(box);
    }

    chips.forEach(function (chip) {
      chip.addEventListener('click', function () {
        if (box.dataset.wqeLocked === '1') return;
        if (chip.getAttribute('data-used') === '1') return;
        setSelected(chip);
      });

      chip.addEventListener('dragstart', function (e) {
        if (box.dataset.wqeLocked === '1') return;
        if (chip.getAttribute('data-used') === '1') {
          e.preventDefault();
          return;
        }
        e.dataTransfer.setData('text/plain', chip.dataset.word);
        e.dataTransfer.effectAllowed = 'move';
        setSelected(chip);
      });
    });

    drops.forEach(function (drop) {
      drop.addEventListener('click', function () {
        if (box.dataset.wqeLocked === '1') return;
        if (drop.dataset.chip) {
          var wordId = drop.dataset.chip;
          var chip = box.querySelector('.wqe-chip[data-word="' + wordId + '"]');
          if (chip) {
            chip.removeAttribute('data-used');
            chip.classList.remove('is-used');
          }
          delete drop.dataset.chip;
          delete drop.dataset.raw;
          drop.textContent = '';
          updateSubmit(box);
        } else if (selectedChip) {
          placeChip(drop, selectedChip);
        }
      });

      drop.addEventListener('dragover', function (e) {
        e.preventDefault();
        e.dataTransfer.dropEffect = 'move';
      });

      drop.addEventListener('drop', function (e) {
        if (box.dataset.wqeLocked === '1') return;
        e.preventDefault();
        var wordId = e.dataTransfer.getData('text/plain');
        var chip = box.querySelector('.wqe-chip[data-word="' + wordId + '"]');
        placeChip(drop, chip);
      });
    });
  }

  function applyResult(box, result) {
    box.dataset.wqeLocked = '1';
    var details = Array.isArray(result.details) ? result.details : [];
    var highlight = !!result.highlight;

    box.querySelectorAll('.wqe-drop').forEach(function (drop) {
        var n = parseInt(drop.dataset.gap, 10);
        var item = details.find(function (d) { return parseInt(d.gap, 10) === n; }) || {};
        var ok = !!item.correct;
        drop.classList.add(ok ? 'is-correct' : 'is-incorrect');

        if (highlight && !ok && item.answer) {
            if (!drop.parentNode.querySelector('.wqe-correct-answer')) {
                var span = document.createElement('span');
                span.className = 'wqe-correct-answer';
                span.textContent = '✓ ' + item.answer;
                drop.parentNode.insertBefore(span, drop.nextSibling);
            }
        }
    });

    var fb = box.querySelector('.wqe-feedback');
    if (fb) fb.textContent = result.feedback || (result.correct ? 'Верно' : 'Неверно');

    var submit = box.querySelector('.wqe-submit');
    if (submit) submit.style.display = 'none';

    var retry = box.querySelector('.wqe-retry');
    if (retry) retry.style.display = '';
  }

  function reset(box) {
    delete box.dataset.wqeLocked;

    box.querySelectorAll('.wqe-drop').forEach(function (drop) {
      delete drop.dataset.chip;
      delete drop.dataset.raw;
      drop.textContent = '';
      drop.classList.remove('is-correct', 'is-incorrect');
    });

    box.querySelectorAll('.wqe-correct-answer').forEach(function (el) {
      el.remove();
    });

    box.querySelectorAll('.wqe-chip').forEach(function (chip) {
      chip.removeAttribute('data-used');
      chip.classList.remove('is-used', 'is-selected');
    });

    var fb = box.querySelector('.wqe-feedback');
    if (fb) fb.textContent = '';

    var submit = box.querySelector('.wqe-submit');
    if (submit) {
      submit.style.display = '';
      submit.disabled = true;
    }

    var retry = box.querySelector('.wqe-retry');
    if (retry) retry.style.display = 'none';

    updateSubmit(box);
  }

  function bindGapfill(box) {
    bindDraggable(box);
    updateSubmit(box);

    var submit = box.querySelector('.wqe-submit');
    var retry = box.querySelector('.wqe-retry');
    if (!submit) return;

    submit.addEventListener('click', async function () {
      if (submit.disabled || box.dataset.wqeLocked === '1') return;

      var gaps = [];
      box.querySelectorAll('.wqe-drop').forEach(function (drop) {
        var idx = parseInt(drop.dataset.gap, 10) - 1;
        gaps[idx] = drop.dataset.chip || null;
      });

      var payload = {
        activity_id: parseInt(box.dataset.wqeId, 10),
        nonce: box.dataset.wqeNonce || '',
        response: { gaps: gaps },
      };

      try {
        var res = await fetch(WQE.rest, {
          method: 'POST',
          credentials: 'same-origin',
          headers: {
            'Content-Type': 'application/json',
            'X-WP-Nonce': WQE.nonce || '',
          },
          body: JSON.stringify(payload),
        });
        var json = await res.json();
        applyResult(box, json);
      } catch (e) {
        console.error('WP Quiz Engine dragwords check failed', e);
      }
    });

    if (retry) {
      retry.addEventListener('click', function () {
        reset(box);
      });
    }
  }

  window.WQE_TYPE_HANDLERS = window.WQE_TYPE_HANDLERS || {};
  window.WQE_TYPE_HANDLERS.dragwords = bindGapfill;
})();
