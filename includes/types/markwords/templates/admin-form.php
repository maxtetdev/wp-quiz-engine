<?php
/** @var WQE_Type_Markwords $self */
/** @var array $data */
/** @var int $id */

$text = (string)($data['text'] ?? '');
$prompt = (string)($data['prompt'] ?? '');
$attempts = max(0, (int)($data['attempts'] ?? 0));
$points = max(1, (int)($data['points'] ?? 1));
$highlight = !empty($data['highlight']);
$fbs = (array)($data['feedback'] ?? []);
?>
<div class="wqe-form-markwords">
    <p><strong>Инструкция</strong> (опционально)</p>
    <input type="text" name="wqe_form[prompt]" value="<?php echo esc_attr($prompt); ?>" style="width:100%">
    
    <p style="margin-top:.6rem"><strong>Текст</strong><br>
        <span class="description">Правильные слова выделяй <code>*слово*</code>, остальные — просто текст.</span></p>
    <textarea name="wqe_form[text]" rows="6" style="width:100%"><?php echo esc_textarea($text); ?></textarea>
    
    <div class="wqe-form-row" style="display:flex; gap:1rem; margin-top:.5rem;">
        <label>Максимум попыток <input type="number" min="0" name="wqe_form[attempts]" value="<?php echo (int)$attempts; ?>"></label>
        <label>Баллов <input type="number" min="1" name="wqe_form[points]" value="<?php echo (int)$points; ?>"></label>
    </div>
    
    <p><label style="display:flex;align-items:center;gap:.35rem; margin-top:.5rem;">
        <input type="checkbox" name="wqe_form[highlight]" value="1" <?php checked($highlight); ?>> Подсвечивать правильные ответы ученику</label></p>
        
    <details class="wqe-form-box" open style="margin-top:.5rem;">
        <summary style="cursor:pointer;font-weight:600">Обратная связь</summary>
        <p><strong>Если верно</strong></p>
        <textarea name="wqe_form[feedback][correct]" rows="2" style="width:100%"><?php echo esc_textarea((string)($fbs['correct'] ?? '')); ?></textarea>
        <p><strong>Если неверно</strong></p>
        <textarea name="wqe_form[feedback][incorrect]" rows="2" style="width:100%"><?php echo esc_textarea((string)($fbs['incorrect'] ?? '')); ?></textarea>
    </details>
</div>
