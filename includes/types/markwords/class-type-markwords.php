<?php
// includes/types/markwords/class-type-markwords.php

class WQE_Type_Markwords extends WQE_Abstract_Type {
    public function slug(): string { return 'markwords'; }
    public function label(): string { return 'Mark the words'; }
    public function has_correct_answer(): bool { return true; }

    public function dir(): string { return __DIR__; }
    public function url(): string { return untrailingslashit( plugin_dir_url( __FILE__ ) ); }

    public function assets(): array {
        return [
            'js'        => ['assets/js/frontend.js'],
            'admin_js'  => ['assets/js/admin.js'],
            'css'       => ['assets/css/frontend.css'],
            'admin_css' => ['assets/css/admin.css'],
        ];
    }

    /** @used-by template */
    public function get_parsed_text(string $text): array {
        $out = [];
        $tokens = preg_split('/(\s+)/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
        $wi = 0;
        foreach ($tokens as $t) {
            if ($t === '' || preg_match('/^\s+$/u', $t)) { 
                $out[] = ['type' => 'text', 'raw' => $t]; 
                continue; 
            }
            if (preg_match('/^\*([^*]+)\*$/u', $t, $m)) {
                $out[] = ['type' => 'word', 'raw' => $t, 'word' => $m[1], 'correct' => true, 'idx' => $wi++];
            } else {
                $clean = preg_replace('/[^\p{L}\p{N}\-]/u', '', $t);
                if ($clean === '') { 
                    $out[] = ['type' => 'text', 'raw' => $t]; 
                    continue; 
                }
                $out[] = ['type' => 'word', 'raw' => $t, 'word' => $clean, 'correct' => false, 'idx' => $wi++];
            }
        }
        return $out;
    }

    public function render(array $data, int $id): string {
        $self = $this;
        ob_start();
        include __DIR__ . '/templates/frontend.php';
        return ob_get_clean();
    }

    public function validate(array $data, array $response): array {
        $parts = $this->get_parsed_text((string)($data['text'] ?? ''));
        $expected = [];
        foreach ($parts as $p) {
            if ($p['type'] === 'word' && $p['correct']) $expected[] = $p['idx'];
        }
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
        $self = $this;
        ob_start();
        include __DIR__ . '/templates/admin-form.php';
        return ob_get_clean();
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
            'feedback'  => [
                'correct'   => (string)($fbs['correct'] ?? ''), 
                'incorrect' => (string)($fbs['incorrect'] ?? '')
            ],
        ];
    }
}

return new WQE_Type_Markwords();
