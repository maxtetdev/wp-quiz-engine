<?php
/** @var WQE_Type_Markwords $self */
/** @var array $data */
/** @var int $id */

$text = (string)($data['text'] ?? '');
$parts = $self->get_parsed_text($text);
$html = '';

foreach ($parts as $p) {
    if ($p['type'] === 'text') { 
        $html .= esc_html($p['raw']); 
        continue; 
    }
    $html .= '<button type="button" class="wqe-word" data-i="' . esc_attr($p['idx']) . '" aria-pressed="false">'
           . esc_html($p['raw']) . '</button>';
}

$prompt = (string)($data['prompt'] ?? '');
$promptHtml = $prompt !== '' ? '<div class="wqe-prompt">' . wp_kses_post(wpautop($prompt)) . '</div>' : '';
?>
<div class="wqe-q wqe-markwords">
    <?php echo $promptHtml; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
    <p class="wqe-markwords-text"><?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
</div>
<button type="button" class="wqe-submit">Проверить</button>
<div class="wqe-feedback" aria-live="polite"></div>
