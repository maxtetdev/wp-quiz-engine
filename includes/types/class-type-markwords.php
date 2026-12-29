<?php
class WQE_Type_MarkWords implements WQE_Activity_Type, WQE_Form_Type {
    public function slug(): string  { return 'markwords'; }
    public function label(): string { return 'Mark the words'; }
    public function has_correct_answer(): bool { return true; }

    private static function split(string $text): array {
        $out = [];
        $tokens = preg_split('/(\s+)/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
        $wi = 0;
        foreach ($tokens as $t) {
            if ($t === '' || preg_match('/^\s+$/u', $t)) { $out[] = ['type' => 'text', 'raw' => $t]; continue; }
            if (preg_match('/^\*([^*]+)\*$/u', $t, $m)) {
                $out[] = ['type' => 'word', 'raw' => $t, 'word' => $m[1], 'correct' => true, 'idx' => $wi++];
            } else {
                $clean = preg_replace('/[^\p{L}\p{N}\-]/u', '', $t);
                if ($clean === '') { $out[] = ['type' => 'text', 'raw' => $t]; continue; }
                $out[] = ['type' => 'word', 'raw' => $t, 'word' => $clean, 'correct' => false, 'idx' => $wi++];
            }
        }
        return $out;
    }

    public function render(array $data, int $id): string {
        $text = (string)($data['text'] ?? '');
        $parts = self::split($text);
        $html = '';
        foreach ($parts as $p) {
            if ($p['type'] === 'text') { $html .= esc_html($p['raw']); continue; }
            $cls = $p['correct'] ? 'wqe-word' : 'wqe-word';
            $html .= '<button type="button" class="' . $cls . '" data-i="' . $p['idx'] . '" aria-pressed="false">'
                   . esc_html($p['raw']) . '</button>';
        }
        $prompt = (string)($data['prompt'] ?? '');
        $promptHtml = $prompt !== '' ? '<div class="wqe-prompt">' . wp_kses_post(wpautop($prompt)) . '</div>' : '';
        return '<div class="wqe-q wqe-markwords">' . $promptHtml . '<p class="wqe-markwords-text">' . $html . '</p></div>'
             . '<button type="button" class="wqe-submit">Проверить</button>'
             . '<div class="wqe-feedback" aria-live="polite"></div>';
    }

    public function validate(array $data, array $response): array {
        $parts = self::split((string)($data['text'] ?? ''));
        $expected = [];
        foreach ($parts as $p) if ($p['type'] === 'word' && $p['correct']) $expected[] = $p['idx'];
        $selected = array_map('intval', (array)($response['selected'] ?? []));
        sort($expected); sort($selected);
        $ok = ($expected === $selected);
        $fbs = (array)($data['feedback'] ?? []);
        $custom = $ok ? trim((string)($fbs['correct'] ?? '')) : trim((string)($fbs['incorrect'] ?? ''));
        return [
            'correct'   => $ok,
            'score'     => $ok ? max(1, (int)($data['points'] ?? 1)) : 0,
            'max'       => max(1, (int)($data['points'] ?? 1)),
            'details'   => $expected,
            'highlight' => !empty($data['highlight']),
            'feedback'  => $custom !== '' ? $custom : ($ok ? 'Верно' : 'Неверно'),
        ];
    }

    public function form_html(array $data, int $id): string {
        $text = (string)($data['text'] ?? '');
        $prompt = (string)($data['prompt'] ?? '');
        $attempts = max(0, (int)($data['attempts'] ?? 0));
        $points = max(1, (int)($data['points'] ?? 1));
        $highlight = !empty($data['highlight']);
        $fbs = (array)($data['feedback'] ?? []);
        ob_start(); ?>
        <div class="wqe-form-markwords">
            <p><strong>Инструкция</strong> (опционально)</p>
            <input type="text" name="wqe_form[prompt]" value="<?php echo esc_attr($prompt); ?>" style="width:100%">
            <p style="margin-top:.6rem"><strong>Текст</strong><br>
                <span class="description">Правильные слова выделяй <code>*слово*</code>, остальные — просто текст.</span></p>
            <textarea name="wqe_form[text]" rows="6" style="width:100%"><?php echo esc_textarea($text); ?></textarea>
            <div class="wqe-form-row">
                <label>Максимум попыток <input type="number" min="0" name="wqe_form[attempts]" value="<?php echo (int)$attempts; ?>"></label>
                <label>Баллов <input type="number" min="1" name="wqe_form[points]" value="<?php echo (int)$points; ?>"></label>
            </div>
            <p><label style="display:flex;align-items:center;gap:.35rem">
                <input type="checkbox" name="wqe_form[highlight]" value="1" <?php checked($highlight); ?>> Подсвечивать правильные ответы ученику</label></p>
            <details class="wqe-form-box" open><summary style="cursor:pointer;font-weight:600">Обратная связь</summary>
                <p><strong>Если верно</strong></p>
                <textarea name="wqe_form[feedback][correct]" rows="2" style="width:100%"><?php echo esc_textarea((string)($fbs['correct'] ?? '')); ?></textarea>
                <p><strong>Если неверно</strong></p>
                <textarea name="wqe_form[feedback][incorrect]" rows="2" style="width:100%"><?php echo esc_textarea((string)($fbs['incorrect'] ?? '')); ?></textarea>
            </details>
        </div>
        <?php return (string) ob_get_clean();
    }

    public function form_parse(array $request): ?array {
        $f = wp_unslash($request['wqe_form'] ?? []);
        if (!is_array($f)) return null;
        $text = trim((string)($f['text'] ?? ''));
        if ($text === '') return null;
        $fbs = is_array($f['feedback'] ?? null) ? $f['feedback'] : [];
        return [
            'prompt'    => (string)($f['prompt'] ?? ''),
            'text'      => wp_kses_post($text),
            'attempts'  => max(0, (int)($f['attempts'] ?? 0)),
            'points'    => max(1, (int)($f['points'] ?? 1)),
            'highlight' => !empty($f['highlight']),
            'feedback'  => ['correct' => (string)($fbs['correct'] ?? ''), 'incorrect' => (string)($fbs['incorrect'] ?? '')],
        ];
    }
}
