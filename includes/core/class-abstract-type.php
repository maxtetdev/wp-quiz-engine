<?php
abstract class WQE_Abstract_Type implements WQE_Activity_Type {
    abstract public function slug(): string;
    abstract public function label(): string;

    public function has_correct_answer(): bool { return true; }
    public function dir(): string { return ''; }          // .../includes/types/scs/
    public function url(): string { return ''; }          // URL той же папки
    public function assets(): array { return []; }        // ['js' => [...], 'css' => [...]]

    /* ---------- общие утилиты ---------- */

    protected static function fnv1a(string $s): int {
        $h = 0x811c9dc5;
        for ($i = 0, $n = strlen($s); $i < $n; $i++) {
            $h ^= ord($s[$i]);
            $h = ($h * 0x01000193) & 0xFFFFFFFF;
        }
        return $h;
    }

    protected static function order(array $items, string $seed, bool $shuffle): array {
        $idx = array_keys($items);
        if ($shuffle && count($idx) > 1) {
            usort($idx, fn($a, $b) => self::fnv1a($seed . '|' . $a) <=> self::fnv1a($seed . '|' . $b));
        }
        return $idx;
    }

    protected static function opt_text(string $t): string {
        if (preg_match('/<[a-z][\s\S]*>/i', $t)) return wp_kses_post($t);
        return wp_kses_post(nl2br($t, false));
    }

    /** Нормализованные настройки типа. Переопределяется в наследнике. */
    protected function settings(array $data): array { return []; }

    /** Рендер шаблона из <dir>/templates/<name>. */
    protected function template(string $name, array $vars = []): string {
        $file = $this->dir() ? $this->dir() . 'templates/' . $name : '';
        if (!$file || !is_file($file)) return '';
        ob_start();
        (static function () use ($file, $vars) {
            extract($vars, EXTR_SKIP);
            include $file;
        })();
        return (string) ob_get_clean();
    }

        /**
     * Единый генератор разметки TinyMCE-поля.
     * Без отдельной кнопки «∑»: глобальный патч TinyMCE в WQE_CPT уже добавляет её в тулбар.
     *
     * @used-by WQE_Type_TrueFalse::form_html()
     * @used-by WQE_Type_MCQ::form_html(), option_block()
     * @used-by WQE_Type_SCS::form_html() через шаблон
     * @used-by WQE_Type_GapFill::form_html() через шаблон
     */
    public function editor_field(string $id, string $name, string $value, int $rows = 4, string $toolbar = ''): string {
        $idAttr = esc_attr($id);

        $h  = '<div id="wp-' . $idAttr . '-wrap" class="wp-core-ui wp-editor-wrap tmce-active" style="width:100%">';
        $h .= '<div id="wp-' . $idAttr . '-editor-tools" class="wp-editor-tools" style="display:flex;gap:.4rem;padding:0 0 .35rem">';
        $h .= '<div id="wp-' . $idAttr . '-media-buttons" class="wp-media-buttons" style="display:flex;gap:.4rem">';
        $h .= '<button type="button" class="button insert-media add_media" data-editor="' . $idAttr . '">';
        $h .= '<span class="wp-media-buttons-icon"></span> Добавить медиафайл</button>';
        $h .= '</div></div>';
        $h .= '<div id="wp-' . $idAttr . '-editor-container" class="wp-editor-container">';
        $h .= '<textarea id="' . $idAttr . '" class="wp-editor-area"';
        if ($toolbar !== '') {
            $h .= ' data-toolbar="' . esc_attr($toolbar) . '"';
        }
        $h .= ' name="' . esc_attr($name) . '" rows="' . (int) $rows . '" style="width:100%">';
        $h .= esc_textarea($value);
        $h .= '</textarea></div></div>';

        return $h;
    }

    /** Алиас для обратной совместимости с шаблонами GapFill. */
    public function editor_html(string $id, string $name, string $value, int $rows = 4): string {
        return $this->editor_field($id, $name, $value, $rows);
    }


}
