<?php
class WQE_Type_MCQ extends WQE_Abstract_Type implements WQE_Form_Type {
    private const TOOLBAR = 'bold italic bullist numlist link undo redo';

    public function slug(): string  { return 'mcq'; }
    public function label(): string { return 'Multiple Choice'; }

    public function dir(): string { return __DIR__ . '/'; }
    public function url(): string { return WQE_URL . 'includes/types/mcq/'; }

    public function assets(): array {
        return [
            'js'       => ['assets/js/mcq.js'],
            'admin_js' => ['assets/js/mcq-admin.js'],
        ];
    }

    /** Публичная обёртка над order() родителя + сохранение «сдвига», если порядок не изменился. */
    public static function orderFor(array $options, int $id, bool $shuffle): array {
        $idx = self::order($options, (string) $id, $shuffle);
        if ($shuffle && count($idx) > 1 && $idx === array_keys($options)) {
            $first = array_shift($idx);
            $idx[] = $first;
        }
        return $idx;
    }

    public static function optFor(string $t): string {
        return self::opt_text($t);
    }

    public function render(array $data, int $id): string {
        $options = (array) ($data['options'] ?? []);
        $multi   = !empty($data['multi']);
        $order   = self::orderFor($options, $id, !empty($data['shuffle']));
        $question = wp_kses_post(wpautop((string) ($data['question'] ?? '')));

        return $this->template('frontend.php', [
            'id'       => $id,
            'question' => $question,
            'options'  => $options,
            'order'    => $order,
            'multi'    => $multi,
            'self'     => $this,
        ]) . '<div class="wqe-feedback" aria-live="polite"></div>';
    }

    public function validate(array $data, array $response): array {
        $points  = max(1, (int) ($data['points'] ?? 1));
        $options = (array) ($data['options'] ?? []);

        $exp = [];
        foreach ($options as $i => $o) if (!empty($o['correct'])) $exp[] = $i;

        $given = array_values(array_unique(array_map('intval', (array) ($response['choices'] ?? []))));
        sort($exp); sort($given);
        $ok = $exp === $given;

        // Фидбэки только для выбранных вариантов.
        $fb = [];
        foreach ($given as $i) {
            if (!isset($options[$i])) continue;
            $text = trim((string) ($options[$i]['feedback'] ?? ''));
            if ($text !== '') $fb[(string) $i] = nl2br($text, false);
        }

        $highlight = !empty($data['highlight']);

        // При выключенной подсветке фронту нужен только признак
        // «верный/неверный» по каждому ВЫБРАННОМУ варианту —
        // правильные невыбранные не раскрываем.
        $chosenMap = [];
        if (!$highlight) {
            foreach ($given as $i) {
                if (!isset($options[$i])) continue;
                $chosenMap[(string) $i] = !empty($options[$i]['correct']);
            }
        }

        return [
            'correct'          => $ok,
            'score'            => $ok ? $points : 0,
            'max'              => $points,
            'feedback'         => $ok ? 'Верно' : 'Неверно',
            'options_feedback' => $fb,
            'highlight'        => $highlight,
            'correct_choices'  => $highlight ? array_map('intval', $exp) : [],
            'chosen_correct'   => $chosenMap,
        ];
    }

    public function form_html(array $data, int $id): string {
        $options = (array) ($data['options'] ?? []);
        if (!$options) {
            $options = [['text' => '', 'correct' => false, 'feedback' => '']];
        }

        $qEdit = 'wqe_mcq_q_' . (int) $id;
        $question = (string) ($data['question'] ?? '');

        return $this->template('admin-form.php', [
            'id'         => $id,
            'multi'      => !empty($data['multi']),
            'shuffle'    => !empty($data['shuffle']),
            'attempts'   => max(0, (int) ($data['attempts'] ?? 0)),
            'points'     => max(1, (int) ($data['points'] ?? 1)),
            'highlight'  => !empty($data['highlight']),
            'options'    => $options,
            'editorHtml' => $this->editor_field($qEdit, 'wqe_form[question]', $question, 6, self::TOOLBAR),
            'self'       => $this,
        ]);
    }

    public function option_block(int $i, array $o, bool $multi, int $postId): string {
        $editorId = 'wqe_mcq_opt_' . $postId . '_' . $i;

        return $this->template('admin-item.php', [
            'i'          => $i,
            'o'          => $o,
            'multi'      => $multi,
            'postId'     => $postId,
            'editorId'   => $editorId,
            'editorHtml' => $this->editor_field(
                $editorId,
                'wqe_form[options][' . $i . '][text]',
                (string) ($o['text'] ?? ''),
                3,
                self::TOOLBAR
            ),
            'self' => $this,
        ]);
    }

    public function form_parse(array $request): ?array {
        $f = wp_unslash($request['wqe_form'] ?? []);
        if (!is_array($f)) return null;

        $question = trim((string) ($f['question'] ?? ''));
        if ($question === '') return null;

        $correct = $f['correct'] ?? [];
        if (!is_array($correct)) $correct = [$correct];
        $correct = array_map('intval', $correct);

        $options = [];
        foreach ((array) ($f['options'] ?? []) as $i => $o) {
            if (!is_array($o)) continue;
            $text = trim((string) ($o['text'] ?? ''));
            if ($text === '') continue;
            $i = (int) $i;
            $options[] = [
                'text'     => wp_kses_post($text),
                'correct'  => in_array($i, $correct, true),
                'feedback' => wp_kses_post(trim((string) ($o['feedback'] ?? ''))),
            ];
        }
        if (count($options) < 2) return null;
        if (!array_filter(array_column($options, 'correct'))) return null;

        return [
            'question'  => wp_kses_post($question),
            'multi'     => ($f['multi'] ?? '0') === '1',
            'shuffle'   => !empty($f['shuffle']),
            'attempts'  => max(0, (int) ($f['attempts'] ?? 0)),
            'points'    => max(1, (int) ($f['points'] ?? 1)),
            'highlight' => !empty($f['highlight']),
            'options'   => $options,
        ];
    }
}

return new WQE_Type_MCQ();
