<?php /** @var int $id @var WQE_Abstract_Type $self ... */ ?>
<div class="wqe-form-dragwords" id="wqe-dragwords-form-<?= (int)$id ?>">
    <p class="wqe-form-title">Инструкция</p>
    <p class="wqe-form-help">Необязательный текст, показывается над заданием.</p>
    <?= $self->editor_field($idPrompt, 'wqe_form[prompt]', $prompt, 2) ?>

    <p class="wqe-form-title">Текст с пропусками</p>
    <p class="wqe-form-help">Слово для пропуска: <code>*слово*</code>. Формулы: <code>$...$</code> внутри звёздочек.</p>
    <?= $self->editor_field($idText, 'wqe_form[text]', $text, 6) ?>

    <p class="wqe-form-title">Лишние слова (дистракторы)</p>
    <p class="wqe-form-help">Пиши голое слово, без звёздочек и скобок.</p>
    <div id="wqe-distractors-<?= (int)$id ?>">
        <?php foreach ($distractors as $i => $d): ?>
            <p class="wqe-distractor-row">
                <input type="text" name="wqe_form[distractors][<?= (int)$i ?>]" value="<?= esc_attr($d) ?>">
                <button type="button" class="button wqe-remove-distractor" aria-label="Удалить">×</button>
            </p>
        <?php endforeach; ?>
    </div>
    <p><button type="button" class="button wqe-add-distractor">+ Добавить слово</button></p>

    <div class="wqe-form-box">
        <p class="wqe-form-title" style="margin-top:0">Оценивание</p>
        <div class="wqe-form-row">
            <label>Баллов за вопрос
                <input type="number" min="0" step="0.5" name="wqe_form[points]" value="<?= esc_attr((string)$points) ?>">
            </label>
        </div>
        <p style="margin:.8rem 0 0">
            <label style="display:flex;flex-direction:row;align-items:center;gap:.4rem;flex-wrap:wrap">
                <input type="checkbox" name="wqe_form[highlight]" value="1" <?php checked($highlight); ?>>
                Подсвечивать правильные ответы ученику
            </label>
            <span class="description" style="display:block;margin-top:.25rem">
                На фронте после проверки пропуски с верным словом — зелёные, с неверным — красные.
                В предпросмотре автора чипы подсвечены всегда.
            </span>
        </p>
        <p style="margin:.8rem 0 0">
            <label style="display:flex;flex-direction:row;align-items:center;gap:.4rem;flex-wrap:wrap">
                <input type="checkbox" name="wqe_form[show_retry]" value="1" <?php checked($show_retry); ?>>
                Включить кнопку «Повторить»
            </label>
        </p>
    </div>

    <details open>
        <summary>Обратная связь</summary>
        <p class="wqe-form-title">Если верно</p>
        <?= $self->editor_field($idFbOk, 'wqe_form[feedback][correct]', $fbOk, 3) ?>
        <p class="wqe-form-title">Если неверно</p>
        <?= $self->editor_field($idFbFail, 'wqe_form[feedback][incorrect]', $fbFail, 3) ?>
    </details>
</div>
