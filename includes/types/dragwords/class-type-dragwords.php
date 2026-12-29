<?php
class WQE_Type_DragWords extends WQE_Abstract_Type implements WQE_Form_Type {
    public function slug(): string  { return 'dragwords'; }
    public function label(): string { return 'Drag the words'; }

    public function dir(): string { return __DIR__ . '/'; }
    public function url(): string { return WQE_URL . 'includes/types/dragwords/'; }

    public function assets(): array {
        return [
            'js'        => ['assets/js/frontend.js'],
            'admin_js'  => ['assets/js/admin.js'],
            'css'       => ['assets/css/frontend.css'],
            'admin_css' => ['assets/css/admin.css'],
        ];
    }

    public function render(array $data, int $id): string {
        $text       = (string) ($data['text'] ?? '');
        $prompt     = (string) ($data['prompt'] ?? '');
        $show_retry = array_key_exists('show_retry', $data) ? !empty($data['show_retry']) : true;

        return $this->template('frontend.php', [
            'id'         => $id,
            'text'       => $text,
            'prompt'     => $prompt,
            'data'       => $data,
            'show_retry' => $show_retry,
            'self'       => $this,
        ]);
    }

    public function validate(array $data, array $response): array {
        $bank     = $this->bank($data);
        $expected = $this->extract_words((string) ($data['text'] ?? ''));
        $given    = array_values((array) ($response['gaps'] ?? []));

        $score   = 0;
        $details = [];
        foreach ($expected as $i => $want) {
            $wordId = $given[$i] ?? null;
            $item   = ($wordId !== null && isset($bank[(int) $wordId])) ? $bank[(int) $wordId] : null;
            $ok     = $item !== null && $item['word'] === $want;
            if ($ok) $score++;
            $details[] = ['gap' => $i + 1, 'correct' => $ok, 'answer' => $want];
        }

        $max   = count($expected);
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

    /** @used-by templates/frontend.php */
    public function extract_words(string $text): array {
        preg_match_all('/\*+([^*]+)\*+/u', $text, $m);
        return array_map(fn($w) => trim($w, " \t\n\r\0\x0B*"), $m[1] ?? []);
    }

    /** @used-by templates/frontend.php */
    public function bank(array $data): array {
        $items = [];
        $seen  = [];

        foreach ($this->extract_words((string) ($data['text'] ?? '')) as $w) {
            if ($w === '' || isset($seen[$w])) continue;
            $seen[$w] = 1;
            $items[] = ['word' => $w, 'correct' => true];
        }
        foreach ((array) ($data['distractors'] ?? []) as $d) {
            $d = trim((string) $d);
            if ($d === '' || isset($seen[$d])) continue;
            $seen[$d] = 1;
            $items[] = ['word' => $d, 'correct' => false];
        }

        usort($items, fn($a, $b) => strcmp(md5($a['word']), md5($b['word'])));
        return $items;
    }

    public function form_html(array $data, int $id): string {
        $prompt      = (string) ($data['prompt'] ?? '');
        $text        = (string) ($data['text'] ?? '');
        $distractors = (array) ($data['distractors'] ?? ['']);
        $points      = max(0, (float) ($data['points'] ?? 1));
        $highlight   = !empty($data['highlight']);
        $show_retry  = array_key_exists('show_retry', $data) ? !empty($data['show_retry']) : true;

        $fb     = (array) ($data['feedback'] ?? []);
        $fbOk   = (string) ($fb['correct'] ?? '');
        $fbFail = (string) ($fb['incorrect'] ?? '');

        $idText   = 'wqe_dragwords_text';
        $idPrompt = 'wqe_dragwords_prompt';
        $idFbOk   = 'wqe_dragwords_fb_ok';
        $idFbFail = 'wqe_dragwords_fb_fail';

        return $this->template('admin-form.php', [
            'id'           => $id,
            'prompt'       => $prompt,
            'text'         => $text,
            'distractors'  => $distractors,
            'points'       => $points,
            'highlight'    => $highlight,
            'show_retry'   => $show_retry,
            'fbOk'         => $fbOk,
            'fbFail'       => $fbFail,
            'idText'       => $idText,
            'idPrompt'     => $idPrompt,
            'idFbOk'       => $idFbOk,
            'idFbFail'     => $idFbFail,
            'self'         => $this,
        ]);
    }

    public function form_parse(array $request): ?array {
        $f = wp_unslash($request['wqe_form'] ?? []);
        if (!is_array($f)) return null;

        $text = (string) ($f['text'] ?? '');
        if (trim($text) === '') return null;

        $distractors = [];
        foreach ((array) ($f['distractors'] ?? []) as $d) {
            $d = trim((string) $d);
            $d = trim($d, " \t\n\r\0\x0B*[]");
            if ($d !== '') $distractors[] = $d;
        }

        $fb = is_array($f['feedback'] ?? null) ? $f['feedback'] : [];

        return [
            'prompt'      => (string) ($f['prompt'] ?? ''),
            'text'        => $text,
            'distractors' => array_values(array_unique($distractors)),
            'points'      => max(0, (float) ($f['points'] ?? 1)),
            'highlight'   => !empty($f['highlight']),
            'show_retry'  => !empty($f['show_retry']),
            'feedback'    => [
                'correct'   => (string) ($fb['correct'] ?? ''),
                'incorrect' => (string) ($fb['incorrect'] ?? ''),
            ],
        ];
    }
}

return new WQE_Type_DragWords();
