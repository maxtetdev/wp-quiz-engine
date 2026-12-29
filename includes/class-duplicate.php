<?php
class WQE_Duplicate {
    public static function init() {
        add_filter('post_row_actions', [__CLASS__, 'actions'], 10, 2);
        add_action('admin_action_wqe_duplicate', [__CLASS__, 'handle']);
    }

    public static function actions($actions, $post) {
        if ($post->post_type !== 'wqe_activity') return $actions;
        if (!current_user_can('edit_post', $post->ID)) return $actions;

        $url = wp_nonce_url(
            add_query_arg(['action' => 'wqe_duplicate', 'post' => $post->ID], admin_url('admin.php')),
            'wqe_dup_' . $post->ID
        );
        $actions['wqe_duplicate'] = '<a href="' . esc_url($url) . '">Создать копию</a>';
        return $actions;
    }

    public static function handle() {
        $id = isset($_GET['post']) ? (int) $_GET['post'] : 0;
        check_admin_referer('wqe_dup_' . $id);

        $src = get_post($id);
        if (!$src || $src->post_type !== 'wqe_activity' || !current_user_can('edit_posts')) {
            wp_die('Упражнение не найдено');
        }

        $new_id = wp_insert_post([
            'post_type'    => 'wqe_activity',
            'post_status'  => 'draft',
            'post_title'   => $src->post_title . ' (копия)',
            'post_content' => $src->post_content,
        ]);

        if (is_wp_error($new_id)) wp_die($new_id->get_error_message());

        $type = get_post_meta($id, 'wqe_type', true);
        if ($type) update_post_meta($new_id, 'wqe_type', $type);

        wp_safe_redirect(admin_url('post.php?action=edit&post=' . $new_id));
        exit;
    }
}
