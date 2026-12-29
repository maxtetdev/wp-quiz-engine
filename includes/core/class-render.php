<?php
class WQE_Render {
    public static function init() { add_shortcode('wqe', [__CLASS__, 'shortcode']); }

    public static function shortcode($atts) {
        return self::render_item((int) ($atts['id'] ?? 0));
    }

    public static function render_item(int $id, bool $child = false): string {
        $post = get_post($id);
        if (!$post || $post->post_type !== 'wqe_activity') return '';

        $type = WQE_Registry::get(get_post_meta($id, 'wqe_type', true));
        if (!$type) return '';

        $data = json_decode($post->post_content, true) ?: [];
        WQE_Assets::frontend_assets();

        $max     = max(0, (int) ($data['attempts'] ?? 0));
        $user_id = get_current_user_id();
        $used    = ($max > 0 && $user_id > 0) ? WQE_REST::attempts_used($id, $user_id) : 0;
        $left    = ($max > 0 && $user_id > 0) ? max(0, $max - $used) : null;

        $extra = '';
        if ($child) $extra .= ' data-wqe-child="1"';
        if ($max > 0 && $user_id > 0) {
            $extra .= sprintf(' data-wqe-max="%d" data-wqe-used="%d" data-wqe-left="%d"%s',
                $max, $used, $left, $left === 0 ? ' data-wqe-locked="1"' : '');
        }

        $attempts_html = '';
        if ($left !== null && !$child) {
            $attempts_html = $left > 0
                ? sprintf('<div class="wqe-attempts" aria-live="polite">Осталось попыток: <b>%d</b> из %d</div>', $left, $max)
                : sprintf('<div class="wqe-attempts is-exhausted" aria-live="polite">Лимит попыток исчерпан (%d).</div>', $max);
        }

        return sprintf(
            '<div class="wqe%1$s" id="wqe-%2$d" data-wqe-id="%2$d" data-wqe-type="%3$s" data-wqe-nonce="%4$s"%5$s>%6$s%7$s</div>',
            $child ? ' wqe-child' : '',
            $id,
            esc_attr($type->slug()),
            esc_attr(wp_create_nonce('wqe_' . $id)),
            $extra,
            $type->render($data, $id),
            $attempts_html
        );
    }
}
