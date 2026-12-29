<?php /** @var int $id @var string $text @var string $prompt @var array $data @var bool $show_retry @var WQE_Abstract_Type $self */ ?>
<div class="wqe-q wqe-dragwords">
    <?php if ($prompt !== ''): ?>
        <div class="wqe-prompt"><?= wp_kses_post(wpautop($prompt)) ?></div>
    <?php endif; ?>
    <div class="wqe-dragwords-text">
        <?php
        $n = 0;
        $processed = preg_replace_callback('/\*+([^*]+)\*+/u', function () use (&$n) {
            $n++;
            return sprintf(
                '<span class="wqe-drop" data-gap="%d" tabindex="0" role="button" aria-label="Пропуск %d"></span>',
                $n, $n
            );
        }, $text);
        echo wp_kses_post(wpautop($processed));
        ?>
    </div>
    <div class="wqe-bank" aria-label="Слова">
        <?php foreach ($self->bank($data) as $i => $item): ?>
            <span class="wqe-chip" data-word="<?= (int)$i ?>" data-raw="<?= esc_attr($item['word']) ?>" draggable="true"><?= esc_html($item['word']) ?></span>
        <?php endforeach; ?>
    </div>
</div>
<div class="wqe-actions">
    <button type="button" class="wqe-submit">Проверить</button>
    <?php if ($show_retry): ?>
        <button type="button" class="wqe-retry" style="display:none">Повторить</button>
    <?php endif; ?>
</div>
<div class="wqe-feedback" aria-live="polite"></div>
