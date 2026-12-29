<?php
class WQE_Type_QuestionSet implements WQE_Activity_Type, WQE_Form_Type {
    public function slug(): string { return 'questionset'; }
    public function label(): string { return 'Question Set'; }
    public function has_correct_answer(): bool { return true; }

    private const SCORING = ['separate', 'included', 'ignored'];

    private static function sanitize_ids(array $ids, int $selfId): array {
        $out = [];
        foreach ($ids as $cid) {
            $cid = (int) $cid;
            if ($cid <= 0 || $cid === $selfId) continue;
            $p = get_post($cid);
            if (!$p || $p->post_type !== 'wqe_activity') continue;
            if (get_post_meta($cid, 'wqe_type', true) === 'questionset') continue;
            $out[] = $cid;
        }
        return array_values(array_unique($out));
    }

    /** Упражнения, доступные для вложения (без себя и без других наборов) */
    private static function choices(int $selfId): array {
        $posts = get_posts([
            'post_type'      => 'wqe_activity',
            'post_status'    => ['publish', 'draft', 'pending', 'private'],
            'numberposts'    => -1,
            'orderby'        => 'title',
            'order'          => 'ASC',
            'exclude'        => $selfId ? [$selfId] : [],
            'suppress_filters' => false,
        ]);

        $out = [];
        foreach ($posts as $p) {
            if (get_post_meta($p->ID, 'wqe_type', true) === 'questionset') continue;
            $type  = WQE_Registry::get(get_post_meta($p->ID, 'wqe_type', true));
            $label = sprintf('%s (#%d) — %s', $p->post_title ?: '(без названия)', $p->ID, $type ? $type->label() : '?');
            $out[$p->ID] = $label;
        }
        return $out;
    }

    public function render(array $data, int $id): string {
        $ids = self::sanitize_ids((array) ($data['ids'] ?? []), $id);
        if (!$ids) return '<div class="wqe-feedback is-bad">Не заданы упражнения</div>';

        $inner = '';
        foreach ($ids as $cid) {
            $inner .= '<div class="wqe-set-item">' . WQE_Render::render_item($cid, true) . '</div>';
        }

        return '<div class="wqe-set">' . $inner . '</div>'
            . '<button type="button" class="wqe-submit">Проверить всё</button>'
            . '<div class="wqe-feedback" aria-live="polite"></div>';
    }

    public function validate(array $data, array $response): array {
        $ids     = self::sanitize_ids((array) ($data['ids'] ?? []), (int) ($data['_id'] ?? 0));
        $answers = (array) ($response['answers'] ?? []);

        $score = 0; $max = 0; $details = [];

        foreach ($ids as $cid) {
            $post = get_post($cid);
            if (!$post || $post->post_type !== 'wqe_activity') continue;

            $childType = WQE_Registry::get(get_post_meta($cid, 'wqe_type', true));
            if (!$childType) continue;

            if (!$childType->has_correct_answer()) {
                $details[] = ['id' => $cid, 'correct' => null, 'score' => null, 'max' => null, 'status' => 'submitted'];
                continue;
            }

            $childData = json_decode($post->post_content, true) ?: [];
            $childData['_id'] = $cid;

            $r = $childType->validate($childData, (array) ($answers[$cid] ?? []));
            $score += (int) $r['score'];
            $max   += (int) $r['max'];
            $details[] = ['id' => $cid, 'correct' => !empty($r['correct']), 'score' => $r['score'], 'max' => $r['max']];
        }

        return [
            'correct'  => $max > 0 && $score === $max,
            'score'    => $score,
            'max'      => $max,
            'details'  => $details,
            'feedback' => sprintf('Итог: %d из %d', $score, $max),
        ];
    }

    public function form_html(array $data, int $id): string {
        $ids     = array_map('intval', (array) ($data['ids'] ?? []));
        $scoring = (string) ($data['essay_scoring'] ?? 'separate');
        if (!in_array($scoring, self::SCORING, true)) $scoring = 'separate';

        $choices = self::choices($id);
        if (!$choices) {
            return '<p><em>Пока нет других упражнений для набора — создайте их и вернитесь к этой странице.</em></p>';
        }

        $h = '<p><strong>Упражнения в наборе</strong></p><div id="wqe-qs-items">';
        $list = $ids ?: [0];
        foreach ($list as $i => $cid) {
            $h .= $this->row_html((int) $i, (int) $cid, $choices);
        }
        $h .= '</div>';
        $h .= '<p><button type="button" class="button" id="wqe-add-qs">+ Добавить упражнение</button></p>';
        $h .= '<p class="description">Порядок строк — порядок отображения. Один и тот же набор можно вставить на страницу шорткодом.</p>';

        $h .= '<p><label><strong>Учёт Essay/самопроверки</strong><br><select name="wqe_form[essay_scoring]">';
        $labels = [
            'separate' => 'Отдельным блоком (не в общий балл)',
            'included' => 'Включить (с весом, проверяет преподаватель)',
            'ignored'  => 'Показывать, но не учитывать',
        ];
        foreach ($labels as $k => $v) {
            $h .= sprintf('<option value="%s"%s>%s</option>', esc_attr($k), selected($scoring, $k, false), esc_html($v));
        }
        $h .= '</select></label></p>';

        $h .= $this->admin_script($choices);
        return $h;
    }

    private function row_html(int $i, int $cid, array $choices): string {
        $h = '<p class="wqe-qs-row" style="margin:.3rem 0">'
           . '<select name="wqe_form[ids][' . $i . ']" style="min-width:340px">'
           . '<option value="0">— выбрать упражнение —</option>';
        foreach ($choices as $vid => $label) {
            $h .= sprintf('<option value="%d"%s>%s</option>',
                $vid, selected($cid, (int) $vid, false), esc_html($label));
        }
        $h .= '</select> '
           . '<button type="button" class="button wqe-remove-qs" aria-label="Удалить">×</button> '
           . '<button type="button" class="button wqe-up-qs" aria-label="Выше">↑</button>'
           . '</p>';
        return $h;
    }

    public function form_parse(array $request): ?array {
        $f = wp_unslash($request['wqe_form'] ?? []);
        if (!is_array($f)) return null;

        $ids = [];
        foreach ((array) ($f['ids'] ?? []) as $cid) {
            $cid = (int) $cid;
            if ($cid > 0) $ids[] = $cid;
        }
        $ids = array_values(array_unique($ids));
        if (!$ids) return null;

        $scoring = (string) ($f['essay_scoring'] ?? 'separate');
        if (!in_array($scoring, self::SCORING, true)) $scoring = 'separate';

        return [
            'ids'           => $ids,
            'essay_scoring' => $scoring,
        ];
    }

    private function admin_script(array $choices): string {
        $opts = '';
        foreach ($choices as $vid => $label) {
            $opts .= '<option value="' . (int) $vid . '">' . esc_html($label) . '</option>';
        }
        $opts = addslashes($opts);

        return <<<HTML
<script>
(function(){
  var wrap = document.getElementById('wqe-qs-items');
  var add  = document.getElementById('wqe-add-qs');
  if (!wrap || !add) return;

  var counter = wrap.querySelectorAll('.wqe-qs-row').length;

  add.addEventListener('click', function(){
    var i = counter++;
    var p = document.createElement('p');
    p.className = 'wqe-qs-row';
    p.style.margin = '.3rem 0';
    p.innerHTML = '<select name="wqe_form[ids]['+i+']" style="min-width:340px">'
                + '<option value="0">— выбрать упражнение —</option>' + '{$opts}' + '</select> '
                + '<button type="button" class="button wqe-remove-qs" aria-label="Удалить">×</button> '
                + '<button type="button" class="button wqe-up-qs" aria-label="Выше">↑</button>';
    wrap.appendChild(p);
  });

  wrap.addEventListener('click', function(e){
    if (e.target.closest('.wqe-remove-qs')) {
      e.target.closest('.wqe-qs-row').remove();
    }
    if (e.target.closest('.wqe-up-qs')) {
      var row = e.target.closest('.wqe-qs-row');
      if (row.previousElementSibling) wrap.insertBefore(row, row.previousElementSibling);
    }
  });
})();
</script>
HTML;
    }
}
