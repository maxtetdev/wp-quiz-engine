<?php /** @var int $id  @var string $text  @var string $prompt @var bool $hints @var bool $shuffle @var WQE_Abstract_Type $self */ ?>
<div class="wqe-q wqe-gapfill">
    <?php if ($prompt !== ''): ?>
        <div class="wqe-prompt"><?= wp_kses_post(wpautop($prompt)) ?></div>
    <?php endif; ?>

    <?php
    $n = 0;
    echo preg_replace_callback(
        '/(\*([^*]+)\*|\{\{([^}]*)\}\})/u',
        function ($m) use ($id, &$n, $hints, $shuffle, $self) {
            $n++;
            if (isset($m[3]) && $m[3] !== '') {
                $alts = $self->parse_alternatives($m[3]);
                if (!$alts) return '';
                return $self->render_select(
                    ['options' => $alts, 'correct' => $alts[0]],
                    $id,
                    $n,
                    $shuffle
                );
            }
            return $self->render_input($m[2] ?? '', $id, $n, $hints);
        },
        wp_kses_post(wpautop($text))
    );
    ?>
</div>

<div class="wqe-actions">
    <button type="button" class="wqe-submit">Проверить</button>
    <?php if ($show_retry ?? true): ?>
        <button type="button" class="wqe-retry" style="display:none">Повторить</button>
    <?php endif; ?>
</div>
<div class="wqe-feedback" aria-live="polite"></div>