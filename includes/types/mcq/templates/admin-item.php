<?php
/** @var int $i  @var array $o  @var bool $multi  @var int $postId
 *  @var string $editorId  @var string $editorHtml */
?>
<div class="wqe-mcq-row" data-i="<?php echo (int) $i; ?>" data-editor="<?php echo esc_attr($editorId); ?>"
     style="border:1px solid #e3e6ec;border-radius:8px;padding:.7rem;margin-bottom:.7rem">
    <div class="wqe-row-head" style="display:flex;gap:.5rem;align-items:center;margin-bottom:.4rem">
        <button type="button" class="button wqe-collapse" aria-expanded="true" aria-label="Свернуть вариант">
            <span class="wqe-collapse-icon">▾</span>
        </button>
        <label style="display:flex;gap:.3rem;align-items:center">
            <input type="<?php echo $multi ? 'checkbox' : 'radio'; ?>" class="wqe-correct"
                   name="<?php echo $multi ? 'wqe_form[correct][]' : 'wqe_form[correct]'; ?>"
                   value="<?php echo (int) $i; ?>" <?php checked(!empty($o['correct'])); ?>>
            Верный
        </label>
        <span class="wqe-row-snippet" aria-hidden="true"></span>
        <span style="flex:1"></span>
        <button type="button" class="button wqe-remove" aria-label="Удалить вариант">×</button>
    </div>

    <div class="wqe-mcq-body">
        <?php echo $editorHtml; ?>
        <p style="margin:.4rem 0 0">
            <label><strong>Обратная связь</strong>
                <span class="description">(покажется при выборе этого варианта)</span><br>
                <textarea name="wqe_form[options][<?php echo (int) $i; ?>][feedback]" rows="2" style="width:100%"><?php echo esc_textarea((string) ($o['feedback'] ?? '')); ?></textarea>
            </label>
        </p>
    </div>
</div>
