<?php
class WQE_Type_TrueFalse extends WQE_Abstract_Type implements WQE_Form_Type {
    public function slug(): string  { return 'truefalse'; }
    public function label(): string { return 'True/False'; }

    public function dir(): string { return __DIR__ . '/'; }
    public function url(): string { return WQE_URL . 'includes/types/truefalse/'; }

    public function assets(): array {
        return [
            'js'       => ['assets/js/truefalse.js'],
            'admin_js' => ['assets/js/truefalse-admin.js'],
        ];
    }

    public function render(array $data, int $id): string {
        return $this->template('frontend.php', [
            'id'         => $id,
            'question'   => wp_kses_post(wpautop((string) ($data['question'] ?? ''))),
            'show_retry' => array_key_exists('show_retry', $data) ? !empty($data['show_retry']) : true,
        ]) . '<div class="wqe-feedback" aria-live="polite"></div>';
    }

    public function validate(array $data, array $response): array {
        $exp = !empty($data['correct']) ? 1 : 0;
        $got = (isset($response['value']) && $response['value'] !== null) ? (int) $response['value'] : -1;
        $ok  = ($got === $exp);

        $fbs    = (array) ($data['feedback'] ?? []);
        $custom = $ok
            ? trim((string) ($fbs['correct'] ?? ''))
            : trim((string) ($fbs['incorrect'] ?? ''));

        return [
            'correct'         => $ok,
            'score'           => $ok ? 1 : 0,
            'max'             => 1,
            'correct_choices' => [$exp],
            'feedback'        => $custom !== '' ? $custom : ($ok ? 'Верно' : 'Неверно'),
        ];
    }

    public function form_html(array $data, int $id): string {
        $fbs   = (array) ($data['feedback'] ?? []);
        $qEdit = 'wqe_tf_q_' . (int) $id;

        return $this->template('admin-form.php', [
            'id'         => $id,
            'correct'    => !empty($data['correct']),
            'show_retry' => array_key_exists('show_retry', $data) ? !empty($data['show_retry']) : true,
            'fbOk'       => (string) ($fbs['correct'] ?? ''),
            'fbFail'     => (string) ($fbs['incorrect'] ?? ''),
            'editorHtml' => $this->editor_field(
                $qEdit,
                'wqe_form[question]',
                (string) ($data['question'] ?? ''),
                4
            ),
        ]);
    }

    public function form_parse(array $request): ?array {
        $f = wp_unslash($request['wqe_form'] ?? []);
        if (!is_array($f)) return null;

        $q = trim((string) ($f['question'] ?? ''));
        if ($q === '') return null;

        $fbs = is_array($f['feedback'] ?? null) ? $f['feedback'] : [];

        return [
            'question'   => wp_kses_post($q),
            'correct'    => ($f['correct'] ?? '0') === '1',
            'show_retry' => !empty($f['show_retry']),
            'feedback'   => [
                'correct'   => (string) ($fbs['correct'] ?? ''),
                'incorrect' => (string) ($fbs['incorrect'] ?? ''),
            ],
        ];
    }
}

return new WQE_Type_TrueFalse();
