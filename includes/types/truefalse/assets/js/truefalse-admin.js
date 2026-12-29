(function () {
  function viewHtml() {
    var root = document.querySelector('.wqe-form-truefalse');
    if (!root) return '';

    var q = '';
    var area = root.querySelector('textarea.wp-editor-area');

    if (area) {
      var ed = window.tinymce && tinymce.get(area.id);
      q = ed ? ed.getContent() : area.value;
    }

    // fallback, если редактор не успел инициализироваться
    if (!q) {
      var fld = root.querySelector('[name="wqe_form[question]"]');
      if (fld) q = fld.value;
    }

    if (!q) return '<p><em>Заполните вопрос.</em></p>';

    var correct = root.querySelector('[name="wqe_form[correct]"]:checked');

    return '<div class="wqe-tf-preview-item">' +
      '<div class="wqe-q">' + q + '</div>' +
      '<div class="wqe-options">' +
        '<div' + (correct && correct.value === '1' ? ' class="is-correct"' : '') + '>Верно</div>' +
        '<div' + (correct && correct.value === '0' ? ' class="is-correct"' : '') + '>Неверно</div>' +
      '</div>' +
    '</div>';
  }

  window._wqeTrueFalseView = viewHtml;

  function registerPreview(tries) {
    tries = tries || 0;
    if (!window.WQE_PREVIEW) {
      if (tries < 40) setTimeout(function () { registerPreview(tries + 1); }, 100);
      return;
    }
    window.WQE_PREVIEW.addRenderer(window._wqeTrueFalseView);
  }
  registerPreview(0);
})();
