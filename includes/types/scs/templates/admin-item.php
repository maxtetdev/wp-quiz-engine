<?php
/** @var int          $g
 *  @var int          $i
 *  @var array        $it
 *  @var int          $postId
 *  @var WQE_Type_SCS $self
 */
$q    = (string) ($it['question'] ?? '');
$opts = (array) ($it['options'] ?? []);
if (!$opts) $opts = [['text' => '', 'correct' => false, 'feedback' => '']];

$qEditId = 'wqe_scs_q_' . $postId . '_' . $g . '_' . $i;
$base    = 'wqe_form[groups][' . $g . '][items][' . $i . ']';
?>
<div class="wqe-scs-row" data-g="<?php echo (int) $g; ?>" data-i="<?php echo (int) $i; ?>" data-editor="<?php echo esc_attr($qEditId); ?>">
    <div class="wqe-scs-head">
        <button type="button" class="button wqe-scs-collapse" aria-expanded="true"><span class="wqe-scs-icon">▾</span></button>
        <strong>Вопрос <?php echo (int) $i + 1; ?></strong>
        <span class="wqe-scs-snippet"></span>
        <span style="flex:1"></span>
        <select class="wqe-scs-move-group" title="Переместить в другую группу"></select>
        <button type="button" class="button wqe-scs-move-up" title="Выше">↑</button>
        <button type="button" class="button wqe-scs-move-down" title="Ниже">↓</button>
        <button type="button" class="button wqe-scs-del-item">Удалить вопрос</button>
    </div>

    <div class="wqe-scs-body">
        <?php echo $self->editor_field($qEditId, $base . '[question]', $q, 3); ?>
        <div class="wqe-scs-opts">
        <?php foreach ($opts as $j => $o): ?>
            <?php echo $self->option_row((int) $postId, (int) $g, (int) $i, (int) $j,
                (string) ($o['text'] ?? ''), !empty($o['correct']), (string) ($o['feedback'] ?? '')); ?>
        <?php endforeach; ?>
        </div>
        <p style="margin-top:.3rem"><button type="button" class="button wqe-scs-add-opt">+ Вариант</button></p>
    </div>
</div>
