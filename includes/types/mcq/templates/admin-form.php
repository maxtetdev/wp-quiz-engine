<?php
/** @var int $id  @var bool $multi  @var bool $shuffle  @var int $attempts
 *  @var int $points  @var bool $highlight  @var array $options
 *  @var string $editorHtml  @var WQE_Type_MCQ $self */
?>
<style>
    .wqe-form-mcq .wqe-mcq-preview-item { padding:.4rem .6rem; margin-bottom:.35rem; border-radius:6px; border:1px solid transparent; }
    .wqe-form-mcq .wqe-mcq-preview-item.is-correct { border-color:#16a34a; background:#f0fdf4; }
    .wqe-form-mcq .wqe-mcq-preview-item.is-wrong   { border-color:#dc2626; background:#fef2f2; }
    .wqe-form-mcq .wqe-mcq-preview-mark { font-size:.8em; margin-left:.5em; font-weight:600; }
    .wqe-form-mcq .wqe-mcq-preview-item.is-correct .wqe-mcq-preview-mark { color:#166534; }
    .wqe-form-mcq .wqe-mcq-preview-item.is-wrong   .wqe-mcq-preview-mark { color:#991b1b; }
</style>

<div class="wqe-form-mcq">

    <!-- 1. Оценивание -->
    <div class="wqe-form-box">
        <p style="margin:0 0 .4rem"><strong>Оценивание</strong></p>
        <p style="margin:0 0 .3rem"><label>Баллы за правильный ответ:
            <input type="number" min="1" step="1" name="wqe_form[points]" value="<?php echo (int) $points; ?>">
        </label> <span class="description">(за неверный — 0)</span></p>
        <p style="margin:0 0 .6rem"><label>Максимум попыток:
            <input type="number" min="0" step="1" name="wqe_form[attempts]" value="<?php echo (int) $attempts; ?>">
        </label> <span class="description">(0 — без ограничения)</span></p>
        <p style="margin:0">
            <label><input type="checkbox" name="wqe_form[highlight]" value="1" <?php checked($highlight); ?>>
            Подсвечивать правильные ответы ученику</label>
            <span class="description" style="display:block;margin-top:.25rem">
                После проверки: выбранный верный — зелёным, выбранный неверный — красным,
                пропущенный верный — жёлтым. В предпросмотре автора подсветка всегда включена.
            </span>
        </p>
    </div>

    <!-- 2. Вопрос -->
    <p><strong>Вопрос</strong></p>
    <?php echo $editorHtml; ?>
    <p class="description">Изображения — кнопка «Добавить медиафайл». KaTeX вручную: <code>$...$</code>.</p>

    <!-- 3. Тип ответа -->
    <fieldset style="margin:1rem 0"><legend><strong>Тип ответа</strong></legend>
        <label style="margin-right:1.5rem">
            <input type="radio" class="wqe-multi-toggle" name="wqe_form[multi]" value="0" <?php checked(!$multi); ?>>
            Один правильный
        </label>
        <label>
            <input type="radio" class="wqe-multi-toggle" name="wqe_form[multi]" value="1" <?php checked($multi); ?>>
            Несколько правильных
        </label>
    </fieldset>

    <p><label>
        <input type="checkbox" name="wqe_form[shuffle]" value="1" <?php checked($shuffle); ?>>
        Перемешивать варианты ответов
    </label></p>

    <!-- 4. Ответы -->
    <p><strong>Ответы</strong></p>
    <div class="wqe-mcq-toolbar">
        <button type="button" class="button wqe-collapse-all" data-mode="collapse">Свернуть все</button>
        <button type="button" class="button wqe-collapse-all" data-mode="expand">Развернуть все</button>
    </div>

    <div id="wqe-mcq-rows" data-post="<?php echo (int) $id; ?>">
    <?php foreach ($options as $i => $o) echo $self->option_block((int) $i, $o, $multi, (int) $id); ?>
    </div>
    <p><button type="button" class="button" id="wqe-mcq-add">+ Добавить вариант</button></p>
</div>
