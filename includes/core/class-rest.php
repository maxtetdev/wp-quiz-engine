<?php
class WQE_REST {
    public static function init() { add_action('rest_api_init', [__CLASS__, 'routes']); }

    public static function routes() {
        register_rest_route('wqe/v1', '/answer', [
            'methods'             => 'POST',
            'permission_callback' => '__return_true',
            'callback'            => [__CLASS__, 'answer'],
        ]);
    }

    public static function answer(WP_REST_Request $req) {
        $id = (int) $req['activity_id'];
        if ($id <= 0) return new WP_Error('bad_id', 'Bad activity_id', ['status' => 400]);

        $post = get_post($id);
        if (!$post || $post->post_type !== 'wqe_activity') return new WP_Error('not_found', 'Not found', ['status' => 404]);

        $nonce_ok = wp_verify_nonce($req['nonce'] ?? '', 'wqe_' . $id);
        $strict   = (bool) apply_filters('wqe_require_nonce', false, $id);
        if ($strict && !$nonce_ok) return new WP_Error('bad_nonce', 'Bad nonce', ['status' => 403]);

        $type = WQE_Registry::get(get_post_meta($id, 'wqe_type', true));
        if (!$type) return new WP_Error('bad_type', 'Unknown type', ['status' => 400]);

        $data = json_decode($post->post_content, true) ?: [];
        $data['_id'] = $id;

        $max     = max(0, (int) ($data['attempts'] ?? 0));
        $user_id = get_current_user_id();
        $limited = ($max > 0 && $user_id > 0);

        if ($limited && self::attempts_used($id, $user_id) >= $max) {
            return new WP_REST_Response([
                'error'         => 'attempts_exhausted',
                'message'       => 'Лимит попыток исчерпан',
                'attempts_max'  => $max,
                'attempts_used' => $max,
                'attempts_left' => 0,
            ], 200);
        }

        if ($type->has_correct_answer()) {
            $result = $type->validate($data, (array) $req['response']);
        } else {
            $result = ['correct' => null, 'score' => null, 'max' => null,
                       'status' => 'submitted', 'feedback' => 'Принято'];
        }

        if ($user_id > 0) self::record_attempt($id, $user_id, $result);

        if ($limited) {
            $used = self::attempts_used($id, $user_id);
            $result['attempts_max']       = $max;
            $result['attempts_used']      = $used;
            $result['attempts_left']      = max(0, $max - $used);
            $result['attempts_exhausted'] = $used >= $max;
        }

        if (current_user_can('manage_options')) {
            $result['_debug'] = [
                'user_id'     => $user_id,
                'logged_in'   => is_user_logged_in(),
                'has_cookie'  => !empty($_COOKIE[LOGGED_IN_COOKIE]),
                'max_raw'     => $data['attempts'] ?? 'MISSING',
                'max_int'     => $max,
            ];
        }


        do_action('wqe_attempt_finished', $id, $user_id, $result);
        
        return $result;
    }

    public static function attempts_used(int $activity_id, int $user_id): int {
        if ($user_id <= 0) return 0;
        global $wpdb;
        $table = $wpdb->prefix . 'wqe_attempts';
        return (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE activity_id = %d AND user_id = %d",
            $activity_id, $user_id
        ));
    }

    private static function record_attempt(int $activity_id, int $user_id, array $result) {
        global $wpdb;
        $wpdb->insert($wpdb->prefix . 'wqe_attempts', [
            'activity_id' => $activity_id,
            'user_id'     => $user_id,
            'score'       => is_numeric($result['score'] ?? null) ? (float) $result['score'] : 0,
            'max_score'   => is_numeric($result['max']   ?? null) ? (float) $result['max']   : 0,
            'correct'     => isset($result['correct']) ? (int) (bool) $result['correct'] : 0,
            'created_at'  => current_time('mysql'),
        ]);
    }
}
