<?php

class WQE_Type_SCS extends WQE_Abstract_Type implements WQE_Form_Type {
    public function slug(): string  { return 'scs'; }
    public function label(): string { return 'Single Choice Set'; }

    public function dir(): string { return __DIR__ . '/'; }
    public function url(): string { return WQE_URL . 'includes/types/scs/'; }

    public function assets(): array {
        return [
            'js'       => ['assets/js/scs.js'],
            'admin_js' => ['assets/js/scs-admin.js'],
        ];
    }

    public static function orderFor(array $items, string $seed, bool $shuffle): array {
        return self::order($items, $seed, $shuffle);
    }
    public static function optFor(string $t): string {
        return self::opt_text($t);
    }

    public static function groups(array $data): array {
        if (!empty($data['groups']) && is_array($data['groups'])) {
            $out = [];
            foreach ($data['groups'] as $g) {
                $items = array_values((array) ($g['items'] ?? []));
                if (!$items) continue;
                $out[] = [
                    'title'   => (string) ($g['title'] ?? ''),
                    'pick'    => max(0, (int) ($g['pick'] ?? 0)),
                    'enabled' => array_key_exists('enabled', $g) ? !empty($g['enabled']) : true,
                    'items'   => $items,
                ];
            }
            if ($out) return $out;
        }
        $items = array_values((array) ($data['items'] ?? []));
        return $items ? [['title' => '', 'pick' => 0, 'enabled' => true, 'items' => $items]] : [];
    }

    protected function settings(array $data): array {
        $timer     = max(0, (int) ($data['timer'] ?? 0));
        $timerMode = ($data['timer_mode'] ?? 'set') === 'question' ? 'question' : 'set';
        $timerOn = !empty($data['timer_enabled'])
                || (!array_key_exists('timer_enabled', $data) && (int) ($data['timer'] ?? 0) > 0);
        $timer   = $timerOn ? max(0, (int) ($data['timer'] ?? 0)) : 0;
        $timerQuestion = ($timer > 0 && $timerMode === 'question');

        $passPercent = (int) ($data['pass_percent'] ?? 80);
        $passPercent = max(0, min(100, $passPercent));

        $pointsMode = ($data['points_mode'] ?? 'per_question') === 'per_set' ? 'per_set' : 'per_question';
        $points     = $pointsMode === 'per_set' ? 1 : max(1, (int) ($data['points'] ?? 1));

        $autoNext = !empty($data['auto_next']) || !empty($data['immediate_check']);
        $navPanel = !empty($data['nav_panel']);

        $allowNav = $navPanel && !$autoNext && !$timerQuestion && !empty($data['allow_nav']);
        $showProgress = $navPanel ? false : !empty($data['show_progress']);

        return [
            'shuffle_questions' => !empty($data['shuffle_questions']),
            'shuffle_options'   => !empty($data['shuffle_options']),
            'auto_next'         => $autoNext,
            'nav_panel'         => $navPanel,
            'allow_nav'         => $allowNav,
            'immediate_check'   => true,
            'show_progress'     => $showProgress,
            'timer'             => $timer,
            'timer_mode'        => $timerMode,
            'pass_percent'      => $passPercent,
            'points_mode'       => $pointsMode,
            'points'            => $points,
            'start_screen'      => $timer > 0,
            'show_results'      => array_key_exists('show_results', $data) ? !empty($data['show_results']) : true,
            'allow_retry'       => array_key_exists('allow_retry', $data) ? !empty($data['allow_retry']) : true,
        ];
    }

    /** Случайная выборка N из группы + перемешивание по общим настройкам. */
    protected function pickFlat(array $groups, array $s): array {
        $flat = [];
        foreach ($groups as $g => $grp) {
            if (empty($grp['enabled'])) continue;
            $idx  = array_keys($grp['items']);
            $pick = (int) $grp['pick'];

            if ($pick > 0 && $pick < count($idx)) {
                shuffle($idx);
                $idx = array_slice($idx, 0, $pick);
            } else {
                $idx = array_values($idx);
            }
            if (!empty($s['shuffle_questions'])) {
                shuffle($idx);
            }

            foreach ($idx as $i) {
                $flat[] = [
                    'g'   => $g,
                    'i'   => (int) $i,
                    'key' => 'g' . $g . 'i' . (int) $i,
                    'it'  => $grp['items'][$i],
                ];
            }
        }
        return $flat;
    }

    public function render(array $data, int $id): string {
        $groups = self::groups($data);
        if (!$groups) {
            return '<div class="wqe-q">Нет вопросов</div><div class="wqe-feedback" aria-live="polite"></div>';
        }

        $s    = $this->settings($data);
        $flat = $this->pickFlat($groups, $s);

        return $this->template('frontend.php', [
            'id'    => $id,
            's'     => $s,
            'flat'  => $flat,
            'total' => count($flat),
        ]) . '<div class="wqe-feedback" aria-live="polite"></div>';
    }

    public function validate(array $data, array $response): array {
        $groups = self::groups($data);
        $given  = (array) ($response['choices'] ?? []);
        $shown  = (array) ($response['shown'] ?? []);

        $shownSet = $shown ? array_fill_keys(array_map('strval', $shown), true) : null;

        $s      = $this->settings($data);
        $points = $s['points'];
        $perSet = $s['points_mode'] === 'per_set';

        $score = 0; $details = []; $fb = []; $corr = [];
        $missing = []; $wrong = [];
        $num = 0; $total = 0;

        foreach ($groups as $g => $grp) {
            foreach ($grp['items'] as $i => $it) {
                $key = 'g' . $g . 'i' . $i;

                // Если фронт сообщил выборку — оцениваем только показанные вопросы.
                if ($shownSet !== null && !isset($shownSet[$key])) continue;

                $total++; $num++;

                $opts = (array) ($it['options'] ?? []);
                $exp  = -1;
                foreach ($opts as $j => $o) if (!empty($o['correct'])) { $exp = (int) $j; break; }

                $hasA = array_key_exists($key, $given);
                $got  = $hasA ? (int) $given[$key] : -1;
                $ok   = ($exp !== -1 && $hasA && $got === $exp);

                if ($ok) $score++;
                elseif (!$hasA) $missing[] = $num;
                else $wrong[] = $num;

                $details[] = [
                    'item'     => $key,
                    'num'      => $num,
                    'correct'  => $ok,
                    'chosen'   => $got,
                    'expected' => $exp,
                ];
                if ($hasA && isset($opts[$got]['feedback'])) {
                    $t = trim((string) $opts[$got]['feedback']);
                    if ($t !== '') $fb[$key . ':' . $got] = nl2br($t, false);
                }
                $corr[$key] = $exp;
            }
        }

        $percent = $total > 0 ? (int) round($score * 100 / $total) : 0;

        $passPercent = $s['pass_percent'];
        $passed      = ($total > 0) && ($percent >= $passPercent);

        $maxScore   = $perSet ? 1 : ($total * $points);
        $finalScore = $passed ? $maxScore : 0;

        $fbs    = (array) ($data['feedback'] ?? []);
        $custom = $passed
            ? trim((string) ($fbs['correct'] ?? ''))
            : trim((string) ($fbs['incorrect'] ?? ''));

        $auto = sprintf('Верно %d из %d — %d%%', $score, $total, $percent);
        $auto .= $passed
            ? ' · тест пройден'
            : ' · тест не пройден (нужно ' . $passPercent . '%)';
        if ($missing) $auto .= ' · без ответа: ' . implode(', ', $missing);
        if ($wrong)   $auto .= ' · ошибки: '     . implode(', ', $wrong);

        return [
            'correct'          => $passed,
            'passed'           => $passed,
            'percent'          => $percent,
            'pass_percent'     => $passPercent,
            'right'            => $score,
            'total'            => $total,
            'score'            => $finalScore,
            'max'              => $maxScore,
            'points_mode'      => $s['points_mode'],
            'details'          => $details,
            'options_feedback' => $fb,
            'highlight'        => !empty($data['highlight']),
            'correct_choices'  => $corr,
            'missing'          => array_map('intval', $missing),
            'wrong'            => array_map('intval', $wrong),
            'feedback'         => $custom !== '' ? $custom : $auto,
        ];
    }

    public function form_html(array $data, int $id): string {
        $groups = self::groups($data);
        if (!$groups) {
            $groups = [[
                'title' => '',
                'pick'  => 0,
                'enabled' => true,
                'items' => [['question' => '', 'options' => [['text' => '', 'correct' => false, 'feedback' => '']]]],
            ]];
        }

        $fbs = (array) ($data['feedback'] ?? []);

        return $this->template('admin-form.php', [
            'id'        => $id,
            's'         => $this->settings($data),
            'groups'    => $groups,
            'attempts'  => max(0, (int) ($data['attempts'] ?? 0)),
            'highlight' => !empty($data['highlight']),
            'fbOk'      => (string) ($fbs['correct'] ?? ''),
            'fbFail'    => (string) ($fbs['incorrect'] ?? ''),
            'self'      => $this,
        ]);
    }

    public function option_row(int $postId, int $g, int $i, int $j, string $text, bool $correct, string $feedback): string {
        $txtId = 'wqe_scs_' . $postId . '_' . $g . '_' . $i . '_' . $j;
        $base  = 'wqe_form[groups][' . $g . '][items][' . $i . ']';
        $h  = '<div class="wqe-scs-opt" data-opt="' . $j . '">';
        $h .= '<input type="radio" name="' . $base . '[correct]" value="' . $j . '"' . checked($correct, true, false) . '>';
        $h .= '<textarea id="' . esc_attr($txtId) . '" name="' . $base . '[options][' . $j . '][text]" rows="2" placeholder="Текст или HTML варианта">' . esc_textarea($text) . '</textarea>';
        $h .= '<input type="text" class="wqe-scs-fb" name="' . $base . '[options][' . $j . '][feedback]" value="' . esc_attr($feedback) . '" placeholder="Фидбэк (опц.)">';
        $h .= '<button type="button" class="button wqe-scs-media" data-target="' . esc_attr($txtId) . '" title="Вставить картинку">🖼</button>';
        $h .= '<button type="button" class="button wqe-scs-formula" data-target="' . esc_attr($txtId) . '" title="Вставить формулу">∑</button>';
        $h .= '<button type="button" class="button wqe-scs-del-opt" title="Удалить вариант">×</button>';
        $h .= '</div>';
        return $h;
    }

    public function item_block(int $g, int $i, array $it, int $postId): string {
        return $this->template('admin-item.php', [
            'g'      => $g,
            'i'      => $i,
            'it'     => $it,
            'postId' => $postId,
            'self'   => $this,
        ]);
    }

    public function form_parse(array $request): ?array {
        $f = wp_unslash($request['wqe_form'] ?? []);
        if (!is_array($f)) return null;

        $groups = [];
        $raw = (array) ($f['groups'] ?? []);
        if (!$raw && !empty($f['items'])) {
            $raw = [['title' => '', 'pick' => 0, 'items' => (array) $f['items']]];
        }

        foreach ($raw as $g) {
            $items = [];
            foreach ((array) ($g['items'] ?? []) as $it) {
                $q = trim((string) ($it['question'] ?? ''));
                if ($q === '') continue;
                $correct = (int) ($it['correct'] ?? -1);
                $opts = [];
                foreach ((array) ($it['options'] ?? []) as $j => $o) {
                    $t = trim((string) ($o['text'] ?? ''));
                    if ($t === '') continue;
                    $opts[] = [
                        'text'     => wp_kses_post($t),
                        'correct'  => ((int) $j === $correct),
                        'feedback' => wp_kses_post(trim((string) ($o['feedback'] ?? ''))),
                    ];
                }
                if (count($opts) < 2) continue;
                if (!array_filter(array_column($opts, 'correct'))) continue;
                $items[] = ['question' => wp_kses_post($q), 'options' => $opts];
            }
            if (!$items) continue;
            $groups[] = [
                'title'   => (string) ($g['title'] ?? ''),
                'pick'    => max(0, (int) ($g['pick'] ?? 0)),
                'enabled' => array_key_exists('enabled', $g) ? !empty($g['enabled']) : true,
                'items'   => $items,
            ];
        }
        if (!$groups) return null;

        $fbs = is_array($f['feedback'] ?? null) ? $f['feedback'] : [];

        $timerOn       = !empty($f['timer_enabled']);
        $timer   = $timerOn ? max(0, (int) ($f['timer'] ?? 0)) : 0;
        $timerMode     = ($f['timer_mode'] ?? 'set') === 'question' ? 'question' : 'set';
        $timerQuestion = ($timerOn && $timer > 0 && $timerMode === 'question');

        $passPercent = (int) ($f['pass_percent'] ?? 80);
        $passPercent = max(0, min(100, $passPercent));

        $pointsMode = !empty($f['points_per_set']) ? 'per_set' : 'per_question';
        $points     = $pointsMode === 'per_set' ? 1 : max(1, (int) ($f['points'] ?? 1));

        $autoNext = !empty($f['auto_next']);
        $navPanel = !empty($f['nav_panel']);
        $allowNav = $navPanel && !$autoNext && !$timerQuestion && !empty($f['allow_nav']);
        $showProgress = $navPanel ? false : !empty($f['show_progress']);

        return [
            'groups'            => $groups,
            'timer_enabled'     => $timerOn,
            'timer'             => $timer,
            'timer_mode'        => $timerMode,
            'shuffle_questions' => !empty($f['shuffle_questions']),
            'shuffle_options'   => !empty($f['shuffle_options']),
            'auto_next'         => $autoNext,
            'nav_panel'         => $navPanel,
            'allow_nav'         => $allowNav,
            'show_progress'     => $showProgress,
            'timer_mode'        => $timerMode,
            'pass_percent'      => $passPercent,
            'points_mode'       => $pointsMode,
            'points'            => $points,
            'show_results'      => !empty($f['show_results']),
            'allow_retry'       => !empty($f['allow_retry']),
            'attempts'          => max(0, (int) ($f['attempts'] ?? 0)),
            'highlight'         => !empty($f['highlight']),
            'feedback'          => [
                'correct'   => (string) ($fbs['correct'] ?? ''),
                'incorrect' => (string) ($fbs['incorrect'] ?? ''),
            ],
        ];
    }
}

return new WQE_Type_SCS();
