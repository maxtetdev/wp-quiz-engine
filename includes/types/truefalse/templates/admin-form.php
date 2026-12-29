<?php
/** @var int $id  @var bool $correct  @var string $fbOk  @var string $fbFail
 *  @var string $editorHtml */
?>
<div class="wqe-form-truefalse">
    <p><strong>Вопрос</strong></p>
    <?php echo $editorHtml; ?>
    <p class="description">Изображения — кнопка «Добавить медиафайл». KaTeX вручную: <code>$...$</code>.</p>

    <p style="margin-top:.8rem"><strong>Правильный ответ</strong><br>
        <label><input type="radio" name="wqe_form[correct]" value="1" <?php checked($correct, true); ?>> Верно</label>
        <label style="margin-left:1rem"><input type="radio" name="wqe_form[correct]" value="0" <?php checked($correct, false); ?>> Неверно</label>
    </p>
    <p><label style="display:flex;align-items:center;gap:.35rem">
    <input type="checkbox" name="wqe_form[show_retry]" value="1" <?php checked($show_retry); ?>>
    Показывать кнопку «Повторить»</label></p>

    <details class="wqe-form-box" open>
        <summary style="cursor:pointer;font-weight:600">Обратная связь</summary>
        <p><strong>Если верно</strong></p>
        <textarea name="wqe_form[feedback][correct]" rows="2" style="width:100%"><?php echo esc_textarea($fbOk); ?></textarea>
        <p><strong>Если неверно</strong></p>
        <textarea name="wqe_form[feedback][incorrect]" rows="2" style="width:100%"><?php echo esc_textarea($fbFail); ?></textarea>
    </details>
</div>
