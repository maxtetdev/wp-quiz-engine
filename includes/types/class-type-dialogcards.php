<?php
class WQE_Type_DialogCards implements WQE_Activity_Type, WQE_Form_Type {
    public function slug(): string { return 'dialogcards'; }
    public function label(): string { return 'Dialog Cards'; }
    public function has_correct_answer(): bool { return false; }

    public function render(array $data, int $id): string {
        $cards = (array) ($data['cards'] ?? []);
        if (!$cards) return '<div class="wqe-feedback is-bad">Нет карточек</div>';

        $html = '<div class="wqe-cards">';
        foreach ($cards as $i => $c) {
            $html .= sprintf(
                '<div class="wqe-card" data-i="%d"%s>'
                . '<div class="wqe-card-front">%s</div>'
                . '<div class="wqe-card-back" hidden>%s</div>'
                . '</div>',
                $i,
                $i === 0 ? '' : ' hidden',
                wp_kses_post($c['front'] ?? ''),
                wp_kses_post($c['back'] ?? '')
            );
        }
        $html .= '</div>';

        $html .= '<div class="wqe-cards-nav">'
            . '<button type="button" class="wqe-prev" disabled>Назад</button>'
            . '<span class="wqe-counter">1 / ' . count($cards) . '</span>'
            . '<button type="button" class="wqe-next">Далее</button>'
            . '</div>';

        $html .= '<div class="wqe-actions"><button type="button" class="wqe-flip">Перевернуть</button></div>';
        $html .= '<button type="button" class="wqe-submit">Завершить</button>'
               . '<div class="wqe-feedback" aria-live="polite"></div>';

        return $html;
    }

    public function validate(array $data, array $response): array {
        return ['correct' => null, 'score' => null, 'max' => null, 'status' => 'submitted'];
    }

    public function form_html(array $data, int $id): string {
        $prompt = (string) ($data['prompt'] ?? '');
        $cards  = (array) ($data['cards'] ?? []);
        $list   = $cards ?: [['front' => '', 'back' => '']];

        $h = '<p><label><strong>Инструкция</strong> (необязательно)<br>';
        $h .= '<input type="text" name="wqe_form[prompt]" value="' . esc_attr($prompt) . '" style="width:100%"></label></p>';

        $h .= '<table class="widefat striped"><thead><tr>'
            . '<th style="width:45%">Лицевая сторона</th>'
            . '<th style="width:45%">Обратная сторона</th>'
            . '<th style="width:40px"></th>'
            . '</tr></thead><tbody id="wqe-cards-body">';

        foreach ($list as $i => $c) {
            $h .= '<tr class="wqe-card-row">'
                . '<td><textarea name="wqe_form[cards][' . (int) $i . '][front]" rows="2" style="width:100%">'
                . esc_textarea($c['front'] ?? '') . '</textarea></td>'
                . '<td><textarea name="wqe_form[cards][' . (int) $i . '][back]" rows="2" style="width:100%">'
                . esc_textarea($c['back'] ?? '') . '</textarea></td>'
                . '<td><button type="button" class="button wqe-remove-card" aria-label="Удалить">×</button></td>'
                . '</tr>';
        }
        $h .= '</tbody></table>';
        $h .= '<p><button type="button" class="button" id="wqe-add-card">+ Добавить карточку</button></p>';
        $h .= '<p class="description">KaTeX поддерживается в обеих сторонах: <code>$...$</code>.</p>';

        $h .= $this->admin_script();
        return $h;
    }

    public function form_parse(array $request): ?array {
        $f = wp_unslash($request['wqe_form'] ?? []);
        if (!is_array($f)) return null;

        $cards = [];
        foreach ((array) ($f['cards'] ?? []) as $c) {
            if (!is_array($c)) continue;
            $front = trim((string) ($c['front'] ?? ''));
            $back  = trim((string) ($c['back'] ?? ''));
            if ($front === '' && $back === '') continue;   // пустые строки отбрасываем
            $cards[] = ['front' => $front, 'back' => $back];
        }
        if (!$cards) return null;

        return [
            'prompt' => (string) ($f['prompt'] ?? ''),
            'cards'  => $cards,
        ];
    }

    private function admin_script(): string {
        return <<<'HTML'
<script>
(function(){
  var body = document.getElementById('wqe-cards-body');
  var add  = document.getElementById('wqe-add-card');
  if (!body || !add) return;

  var counter = body.querySelectorAll('.wqe-card-row').length;
  add.addEventListener('click', function(){
    var i = counter++;
    var row = document.createElement('tr');
    row.className = 'wqe-card-row';
    row.innerHTML = '<td><textarea name="wqe_form[cards]['+i+'][front]" rows="2" style="width:100%"></textarea></td>'
                  + '<td><textarea name="wqe_form[cards]['+i+'][back]" rows="2" style="width:100%"></textarea></td>'
                  + '<td><button type="button" class="button wqe-remove-card" aria-label="Удалить">×</button></td>';
    body.appendChild(row);
  });
  body.addEventListener('click', function(e){
    var btn = e.target.closest('.wqe-remove-card');
    if (btn) btn.closest('.wqe-card-row').remove();
  });
})();
</script>
HTML;
    }
}
