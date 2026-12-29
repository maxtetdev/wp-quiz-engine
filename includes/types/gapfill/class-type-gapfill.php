<?php
class WQE_Type_GapFill extends WQE_Abstract_Type implements WQE_Form_Type {
    public function slug(): string  { return 'gapfill'; }
    public function label(): string { return 'Fill in the blanks'; }

    public function dir(): string { return __DIR__ . '/'; }
    public function url(): string { return WQE_URL . 'includes/types/gapfill/'; }

    public function assets(): array {
        return [
            'js'        => ['assets/js/frontend.js'],
            'admin_js'  => ['assets/js/admin.js'],
            'css'       => ['assets/css/frontend.css'],
            'admin_css' => ['assets/css/admin.css'],
        ];
    }

    /** @used-by templates/frontend.php */
    public function parse_alternatives(string $raw): array {
        return array_values(array_filter(array_map('trim', explode('|', $raw)), 'strlen'));
    }

    private function parse_gaps(string $text): array {
        $gaps = [];
        if (!preg_match_all('/(\*([^*]+)\*|\{\{([^}]*)\}\})/u', $text, $m, PREG_SET_ORDER)) {
            return $gaps;
        }
        foreach ($m as $row) {
            if (isset($row[3]) && $row[3] !== '') {
                $alts = $this->parse_alternatives($row[3]);
                if (!$alts) continue;
                $gaps[] = ['type' => 'select', 'correct' => $alts[0], 'options' => $alts];
            } elseif (isset($row[2]) && $row[2] !== '') {
                $alts = $this->parse_alternatives($row[2]);
                if (!$alts) continue;
                $gaps[] = ['type' => 'input', 'accept' => $alts];
            }
        }
        return $gaps;
    }

    private function answer_length(string $raw): int {
        $alts = $this->parse_alternatives($raw);
        if (!$alts) return 0;
        $first = wp_strip_all_tags((string) $alts[0]);
        $first = preg_replace('/\s+/u', ' ', trim($first));
        if ($first === '') return 0;
        return max(1, min(20, (int) mb_strlen($first)));
    }

    /** @used-by templates/frontend.php */
    public function render_input(string $raw, int $id, int $gap, bool $hints): string {
        $alts = $this->parse_alternatives($raw);
        $ph = ''; $size = '';
        if ($hints) {
            $len = $this->answer_length($raw);
            if ($len > 0) {
                $ph   = ' placeholder="' . esc_attr(str_repeat('·', $len)) . '"';
                $size = ' size="' . esc_attr((string) max(4, $len + 1)) . '"';
            }
        }
        $accept = $alts ? ' data-accept="' . esc_attr(wp_json_encode($alts, JSON_UNESCAPED_UNICODE)) . '"' : '';
        return sprintf(
            '<input type="text" class="wqe-gap" name="wqe-%1$d-%2$d" data-gap="%2$d" data-type="input"'
            . ' autocomplete="off" spellcheck="false" aria-label="Пропуск %2$d"%3$s%4$s%5$s>',
            $id, $gap, $ph, $size, $accept
        );
    }

    /** @used-by templates/frontend.php */
    public function render_select(array $gap, int $id, int $gapNum, bool $shuffle): string {
        $opts = $gap['options'];
        if ($shuffle && count($opts) > 1) {
            $seed = $id . '|drop|' . $gapNum;
            usort($opts, fn($a, $b) => self::fnv1a($seed . '|' . $a) <=> self::fnv1a($seed . '|' . $b));
        }
        $correct = $gap['correct'] ?? ($opts[0] ?? '');
        $h  = '<select class="wqe-gap-select" name="wqe-' . $id . '-' . $gapNum . '"'
            . ' data-gap="' . $gapNum . '" data-type="select"'
            . ' data-correct="' . esc_attr($correct) . '"'
            . ' aria-label="Пропуск ' . $gapNum . '">';
        $h .= '<option value="" selected>—</option>';
        foreach ($opts as $o) {
            $h .= '<option value="' . esc_attr($o) . '">' . esc_html($o) . '</option>';
        }
        return $h . '</select>';
    }

    public function render(array $data, int $id): string {
        $text    = (string) ($data['text'] ?? '');
        $prompt  = (string) ($data['prompt'] ?? '');
        $hints   = array_key_exists('show_hints', $data) ? !empty($data['show_hints']) : true;
        $shuffle = !empty($data['shuffle_dropdown']);

        return $this->template('frontend.php', [
            'id'      => $id,
            'text'    => $text,
            'prompt'  => $prompt,
            'hints'   => $hints,
            'shuffle' => $shuffle,
            'show_retry' => array_key_exists('show_retry', $data) ? !empty($data['show_retry']) : true,
            'self'    => $this,
        ]);
    }

    public function validate(array $data, array $response): array {
        $gaps  = $this->parse_gaps((string) ($data['text'] ?? ''));
        $given = array_values((array) ($response['gaps'] ?? []));

        $case = !empty($data['case_sensitive']);
        $norm = fn($s) => $case
            ? trim((string) $s)
            : mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) $s)));

        $details = [];
        $score   = 0;
        foreach ($gaps as $i => $gap) {
            $got = $norm($given[$i] ?? '');
            if ($gap['type'] === 'select') {
                $ok = $got !== '' && $got === $norm($gap['correct']);
            } else {
                $ok = $got !== '' && in_array($got, array_map($norm, $gap['accept']), true);
            }
            $details[] = ['gap' => $i + 1, 'type' => $gap['type'], 'correct' => $ok];
            if ($ok) $score++;
        }

        $max   = count($gaps);
        $allOk = $max > 0 && $score === $max;

        $fb     = (array) ($data['feedback'] ?? []);
        $custom = $allOk
            ? trim((string) ($fb['correct'] ?? ''))
            : trim((string) ($fb['incorrect'] ?? ''));

        return [
            'correct'   => $allOk,
            'score'     => $score,
            'max'       => $max,
            'details'   => $details,
            'highlight' => !empty($data['highlight']),
            'feedback'  => $custom !== ''
                ? $custom
                : sprintf('Верно %d из %d', $score, $max),
        ];
    }

    public function form_html(array $data, int $id): string {
        $text    = (string) ($data['text'] ?? '');
        $prompt  = (string) ($data['prompt'] ?? '');
        $case    = !empty($data['case_sensitive']);
        $hints   = array_key_exists('show_hints', $data) ? !empty($data['show_hints']) : true;
        $shufD   = !empty($data['shuffle_dropdown']);
        $highlight = !empty($data['highlight']);

        $attempts = max(0, (int) ($data['attempts'] ?? 0));
        $show_retry = array_key_exists('show_retry', $data) ? !empty($data['show_retry']) : true;
        $points   = max(0, (float) ($data['points'] ?? 1));

        $fb     = (array) ($data['feedback'] ?? []);
        $fbOk   = (string) ($fb['correct'] ?? '');
        $fbFail = (string) ($fb['incorrect'] ?? '');

        $idText   = 'wqe_gapfill_text';
        $idFbOk   = 'wqe_gapfill_fb_ok';
        $idFbFail = 'wqe_gapfill_fb_fail';

        return $this->template('admin-form.php', [
            'id'        => $id,
            'text'      => $text,
            'prompt'    => $prompt,
            'case'      => $case,
            'hints'     => $hints,
            'shufD'     => $shufD,
            'highlight' => $highlight,
            'show_retry' => $show_retry,
            'points'    => $points,
            'fbOk'      => $fbOk,
            'fbFail'    => $fbFail,
            'idText'    => $idText,
            'idFbOk'    => $idFbOk,
            'idFbFail'  => $idFbFail,
            'self'      => $this,
        ]);
    }

    public function form_parse(array $request): ?array {
        $f = wp_unslash($request['wqe_form'] ?? []);
        if (!is_array($f)) return null;

        $text = trim((string) ($f['text'] ?? ''));
        if ($text === '') return null;

        $fb = is_array($f['feedback'] ?? null) ? $f['feedback'] : [];

        return [
            'prompt'           => (string) ($f['prompt'] ?? ''),
            'text'             => $text,
            'case_sensitive'   => !empty($f['case_sensitive']),
            'show_hints'       => !empty($f['show_hints']),
            'shuffle_dropdown' => !empty($f['shuffle_dropdown']),
            'highlight'        => !empty($f['highlight']),
            'points'           => max(0, (float) ($f['points'] ?? 1)),
            'show_retry'       => !empty($f['show_retry']),
            'feedback'         => [
                'correct'   => (string) ($fb['correct'] ?? ''),
                'incorrect' => (string) ($fb['incorrect'] ?? ''),
            ],
        ];
    }
}

return new WQE_Type_GapFill();