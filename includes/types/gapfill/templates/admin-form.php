<?php /** @var int $id @var WQE_Abstract_Type $self @var string $text @var string $prompt @var bool $case @var bool $hints @var bool $shufD @var bool $highlight @var int $attempts @var float $points @var string $fbOk @var string $fbFail @var string $idText @var string $idFbOk @var string $idFbFail */ ?>
<div class="wqe-form-gapfill" id="wqe-gapfill-form-<?= (int)$id ?>">
    <p>
        <label><strong>Инструкция</strong> (необязательно)<br>
            <input type="text" name="wqe_form[prompt]" value="<?= esc_attr($prompt) ?>" style="width:100%">
        </label>
    </p>
    <p style="margin-top:.8rem">
        <strong>Текст с пропусками</strong><br>
        <span class="description">
            Ввод: <code>*ответ*</code>, альтернативы: <code>*ответ1|ответ2*</code>.
            Выпадающий список: <code>{{правильный|дистрактор1|дистрактор2}}</code> — первый вариант правильный.
            Формулы: <code>$...$</code>.
        </span>
    </p>
    <?= $self->editor_field($idText, 'wqe_form[text]', $text, 6) ?>
    <p class="wqe-gap-count" aria-live="polite"><b>0</b> пропусков найдено</p>
    <div class="wqe-form-row">
        <label>Баллов за вопрос
            <input type="number" min="0" step="0.5" name="wqe_form[points]" value="<?= esc_attr((string)$points) ?>">
        </label>
    </div>
    <p>
        <label><input type="checkbox" name="wqe_form[show_retry]" value="1" <?php checked($show_retry); ?>> Включить кнопку «Повторить»</label>
    </p>
    </div>
    <p>
        <label><input type="checkbox" name="wqe_form[case_sensitive]" value="1" <?php checked($case); ?>> Учитывать регистр</label><br>
        <label><input type="checkbox" name="wqe_form[show_hints]" value="1" <?php checked($hints); ?>> Плейсхолдер по длине ответа (для ввода)</label><br>
        <label><input type="checkbox" name="wqe_form[shuffle_dropdown]" value="1" <?php checked($shufD); ?>> Перемешивать варианты в выпадающих списках</label><br>
        <label><input type="checkbox" name="wqe_form[highlight]" value="1" <?php checked($highlight); ?>> Подсвечивать правильные ответы ученику</label>
    </p>
    <details class="wqe-form-box" open>
        <summary style="cursor:pointer;font-weight:600">Обратная связь</summary>
        <p><strong>Если верно</strong></p>
        <?= $self->editor_field($idFbOk, 'wqe_form[feedback][correct]', $fbOk, 3) ?>
        <p><strong>Если неверно</strong></p>
        <?= $self->editor_field($idFbFail, 'wqe_form[feedback][incorrect]', $fbFail, 3) ?>
    </details>
    <details class="wqe-gap-help" style="margin-top:1rem">
        <summary style="cursor:pointer;font-weight:600">Примеры</summary>
<pre>Ввод: Сумма \$2 + *3*$ равна *пять|5*.

Dropdown: Число $7$ — это {{простое|составное|чётное}}.
          Столица Франции — {{Париж|Лион|Марсель|Бордо}}.

Смешанно: $x = \frac{*1*}{*2*}$, а $y$ — {{5|3|7}}.</pre>
    </details>
</div>
