<?php
class WQE_Insert {
    public static function init() {
        add_action('add_meta_boxes', [__CLASS__, 'meta_box']);
        add_action('admin_footer', [__CLASS__, 'script']);
    }

    public static function meta_box() {
        foreach (['post', 'page'] as $type) {
            add_meta_box('wqe_insert', 'Вставить упражнение', [__CLASS__, 'render'], $type, 'side', 'default');
        }
    }

    public static function render() {
        $items = get_posts([
            'post_type'   => 'wqe_activity',
            'numberposts' => -1,
            'orderby'     => 'title',
            'order'       => 'ASC',
        ]);
        if (!$items) {
            echo '<p><em>Сначала создайте упражнение.</em></p>';
            return;
        }

        echo '<p><select id="wqe-insert-select" style="width:100%">';
        echo '<option value="0">— выбрать —</option>';
        foreach ($items as $p) {
            $type = WQE_Registry::get(get_post_meta($p->ID, 'wqe_type', true));
            printf(
                '<option value="%d">%s — %s</option>',
                $p->ID,
                esc_html($p->post_title ?: '(без названия)'),
                esc_html($type ? $type->label() : '?')
            );
        }
        echo '</select></p>';
        echo '<p><button type="button" class="button button-primary" id="wqe-insert-btn">Вставить шорткод</button></p>';
        echo '<p class="description">Шорткод вставится в позицию курсора в содержимом.</p>';
    }

    public static function script() {
        $screen = get_current_screen();
        if (!$screen || !in_array($screen->post_type, ['post', 'page'], true)) return;
        ?>
        <script>
        (function () {
          var sel = document.getElementById('wqe-insert-select');
          var btn = document.getElementById('wqe-insert-btn');
          if (!sel || !btn) return;

          btn.addEventListener('click', function () {
            var id = parseInt(sel.value, 10);
            if (!id) { alert('Выберите упражнение'); return; }
            var code = '[wqe id="' + id + '"]';

            // классический редактор — textarea
            var ta = document.getElementById('content');
            if (ta) {
              var start = ta.selectionStart || 0;
              var val = ta.value;
              ta.value = val.slice(0, start) + code + val.slice(start);
              ta.selectionStart = ta.selectionEnd = start + code.length;
              ta.focus();
              return;
            }

            // визуальный редактор
            if (window.tinymce && tinymce.activeEditor && !tinymce.activeEditor.isHidden()) {
              tinymce.activeEditor.insertContent(code);
              return;
            }

            // блочный редактор — копируем, чтобы пользователь вставил сам
            if (navigator.clipboard) {
              navigator.clipboard.writeText(code).then(function () {
                alert('Шорткод скопирован. Вставьте его блоком «Шорткод»:\n' + code);
              });
            } else {
              alert('Вставьте вручную:\n' + code);
            }
          });
        })();
        </script>
        <?php
    }
}
