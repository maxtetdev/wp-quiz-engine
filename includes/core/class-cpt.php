<?php
/**
 * CPT wqe_activity + метабокс с формой типа.
 *
 * Здесь и только здесь живёт всё, что касается регистрации типа записи,
 * его метабокса, сохранения и editor-bootstrap.
 *
 * KaTeX и медиатеку подключает WQE_Assets (includes/core/class-assets.php).
 * Здесь — только inline-скрипт инициализации TinyMCE и патч KaTeX-кнопки.
 */
class WQE_CPT {
    public static function init() {
        add_action('init', [__CLASS__, 'register']);
        add_action('add_meta_boxes', [__CLASS__, 'meta_box']);
        add_action('save_post_wqe_activity', [__CLASS__, 'save']);
        add_action('admin_print_footer_scripts', [__CLASS__, 'admin_footer_script'], 99);
        add_action('admin_notices', [__CLASS__, 'notices']);
        add_filter('use_block_editor_for_post_type', [__CLASS__, 'editor'], 10, 2);
    }

    public static function editor($use, $post_type) {
        return $post_type === 'wqe_activity' ? false : $use;
    }

    public static function register() {
        register_post_type('wqe_activity', [
            'label'        => 'Упражнения',
            'public'       => false,
            'show_ui'      => true,
            'show_in_rest' => false,
            'menu_icon'    => 'dashicons-welcome-learn-more',
            'supports'     => ['title'],
            'taxonomies'   => ['wqe_category', 'wqe_tag'],
        ]);

        register_taxonomy('wqe_category', ['wqe_activity'], [
            'label'             => 'Категории',
            'labels'            => [
                'name'          => 'Категории',
                'singular_name' => 'Категория',
                'add_new_item'  => 'Добавить категорию',
                'search_items'  => 'Искать категории',
            ],
            'public'            => false,
            'show_ui'           => true,
            'show_admin_column' => true,
            'hierarchical'      => true,
            'show_in_rest'      => false,
            'rewrite'           => false,
        ]);

        register_taxonomy('wqe_tag', ['wqe_activity'], [
            'label'             => 'Теги',
            'labels'            => [
                'name'          => 'Теги',
                'singular_name' => 'Тег',
                'add_new_item'  => 'Добавить тег',
                'search_items'  => 'Искать теги',
            ],
            'public'            => false,
            'show_ui'           => true,
            'show_admin_column' => true,
            'hierarchical'      => false,
            'show_in_rest'      => false,
            'rewrite'           => false,
        ]);
    }

    public static function admin_footer_script() {
        $screen = get_current_screen();
        if (!$screen || $screen->post_type !== 'wqe_activity' || $screen->base !== 'post') return;
        ?>
        <style>
            .wqe-mcq-row .wp-editor-wrap { margin-bottom:.4rem; }
            .wqe-mcq-row .wp-media-buttons { padding:0; }

            .wqe-mcq-row.is-collapsed { padding-bottom:.7rem; }
            .wqe-mcq-row.is-collapsed .wqe-mcq-body { display:none; }
            .wqe-mcq-row.is-collapsed .wqe-row-head { margin-bottom:0; }
            .wqe-mcq-row .wqe-collapse { padding:0 .45rem; line-height:1.6; }
            .wqe-mcq-row .wqe-collapse-icon { display:inline-block; transition:transform .15s ease; }
            .wqe-mcq-row.is-collapsed .wqe-collapse-icon { transform:rotate(-90deg); }
            .wqe-mcq-row .wqe-row-snippet {
                display:none;
                color:#50575e; font-size:.85em;
                max-width:320px; overflow:hidden; white-space:nowrap; text-overflow:ellipsis;
            }
            .wqe-mcq-row.is-collapsed .wqe-row-snippet { display:inline-block; }

            .wqe-mcq-toolbar { display:flex; gap:.4rem; margin:0 0 .6rem; }
            .wqe-form-box { margin:1rem 0; padding:.7rem; border:1px solid #e3e6ec; border-radius:8px; }
            .wqe-form-box input[type="number"] { width:7em; }

            .wqe-type-fixed {
                margin:0 0 1rem;
                padding:.5rem .8rem;
                background:#f6f7f7;
                border:1px solid #e3e6ec;
                border-radius:6px;
            }
        </style>
        <script>
        (function(){
          // ===== KaTeX-кнопка и shortcut в TinyMCE =====
          function insertKatexFormula(editor) {
            var tex = window.prompt('LaTeX-формула (без $...$):', 'x^2');
            if (!tex) return;
            tex = String(tex).trim();
            if (!tex) return;

            if (window.katex && typeof katex.renderToString === 'function') {
              try {
                katex.renderToString(tex, { throwOnError: true });
              } catch (err) {
                if (!window.confirm('Формула содержит ошибку: ' + err.message +
                    '\n\nВставить как есть?')) return;
              }
            }

            try {
              editor.insertContent(editor.dom.encode('$' + tex + '$'));
              editor.focus();
            } catch (e) {
              if (window.console) console.error('KaTeX insert failed', e);
            }
          }

          function makeSetup() {
            return function(editor) {
              var action = function() { insertKatexFormula(editor); };

              try {
                if (typeof editor.addButton === 'function') {
                  editor.addButton('wqe_katex', {
                    text: '\u2211',
                    tooltip: 'Вставить формулу (KaTeX)',
                    onclick: action
                  });
                } else if (editor.ui && editor.ui.registry) {
                  editor.ui.registry.addButton('wqe_katex', {
                    text: '\u2211',
                    tooltip: 'Вставить формулу (KaTeX)',
                    onAction: action
                  });
                }
              } catch (e) { if (window.console) console.error('KaTeX button', e); }

              try {
                if (typeof editor.addShortcut === 'function') {
                  editor.addShortcut('ctrl+alt+m', 'Вставить формулу', action);
                }
              } catch (e) { if (window.console) console.error('KaTeX shortcut', e); }
            };
          }

          function patchTinyMce() {
            if (window._wqeMcePatched || !window.tinymce || typeof tinymce.init !== 'function') return;
            window._wqeMcePatched = true;
            var orig = tinymce.init;
            tinymce.init = function(settings) {
              if (settings) {
                var sel = String(settings.selector || '');
                var id  = String(settings.id || '');
                if (sel.indexOf('wqe_') !== -1 || id.indexOf('wqe_') !== -1) {
                  settings.toolbar1 = 'formatselect,bold,italic,bullist,numlist,blockquote,alignleft,aligncenter,alignright,link,unlink,undo,redo,wqe_katex';
                  settings.toolbar2 = '';
                  settings.wp_adv = false;
                  settings.wp_help = false;
                }
              }
              return orig.apply(this, arguments);
            };
          }

          function initEditors(root) {
            if (!window.wp || !wp.editor) return false;
            patchTinyMce();

            (root || document).querySelectorAll('textarea.wp-editor-area:not([data-wqe-ready])').forEach(function(ta){
              if (!ta.id) return;
              ta.dataset.wqeReady = '1';

              var toolbar1 = 'formatselect,bold,italic,bullist,numlist,blockquote,alignleft,aligncenter,alignright,link,unlink,undo,redo,wqe_katex';
              var setup   = makeSetup();

              if (window.tinyMCEPreInit && window.tinyMCEPreInit.mceInit) {
                var base = window.tinyMCEPreInit.mceInit[ta.id] || window.tinyMCEPreInit.mceInit['content'] || {};
                window.tinyMCEPreInit.mceInit[ta.id] = Object.assign({}, base, {
                  toolbar1: toolbar1,
                  toolbar2: '',
                  wpautop: true,
                  setup: setup
                });
              }

              wp.editor.initialize(ta.id, {
                tinymce: {
                  toolbar1: toolbar1,
                  toolbar2: '',
                  wpautop: true,
                  setup: setup
                },
                quicktags: false,
                mediaButtons: true
              });
            });
            (root || document).querySelectorAll('.wp-editor-tools').forEach(function(t){
              t.classList.remove('hide-if-no-js');
              t.style.display = 'flex';
              t.style.gap = '.4rem';
              t.style.padding = '0 0 .35rem';
            });
            return true;
          }

          function runScripts(root) {
            root.querySelectorAll('script').forEach(function(old){
              var s = document.createElement('script');
              if (old.src) { s.src = old.src; s.async = false; }
              else { s.textContent = old.textContent; }
              old.parentNode.replaceChild(s, old);
            });
          }

          function bootEditors(tries) {
            tries = tries || 0;
            if (initEditors()) { window.wqeInitEditors = initEditors; return; }
            if (tries > 40) return;
            setTimeout(function(){ bootEditors(tries + 1); }, 100);
          }

          if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function(){ bootEditors(0); });
          } else {
            bootEditors(0);
          }
        })();
        </script>
        <?php
    }

    public static function notices() {
        $err = $_GET['wqe_error'] ?? '';
        if ($err === 'form') {
            echo '<div class="notice notice-error is-dismissible"><p>Заполните обязательные поля упражнения — без них сохранить нельзя.</p></div>';
        } elseif ($err === 'json') {
            echo '<div class="notice notice-error is-dismissible"><p>Некорректный JSON — сохранение отменено, данные не изменены.</p></div>';
        }
    }

    public static function meta_box() {
        add_meta_box('wqe_params', 'Параметры', [__CLASS__, 'render_meta_box'], 'wqe_activity', 'normal', 'high');
    }

    private static function default_type(): string {
        $all = WQE_Registry::all();
        return $all ? array_key_first($all) : '';
    }

    public static function render_meta_box($post) {
        wp_nonce_field('wqe_save', 'wqe_nonce');

        $all        = WQE_Registry::all();
        $saved_type = (string) get_post_meta($post->ID, 'wqe_type', true);
        $is_new     = ($post->post_status === 'auto-draft' || $saved_type === '' || !isset($all[$saved_type]));

        if ($saved_type === '' || !isset($all[$saved_type])) $saved_type = self::default_type();
        $type = $all[$saved_type] ?? null;
        $data = json_decode($post->post_content, true) ?: [];

        if ($is_new) {
            echo '<p><label><strong>Тип</strong><br><select name="wqe_type" id="wqe-type-select">';
            foreach ($all as $slug => $t) {
                printf('<option value="%s"%s>%s</option>',
                    esc_attr($slug), selected($saved_type, $slug, false), esc_html($t->label()));
            }
            echo '</select></label></p>';
            echo '<p class="description">Форма подстраивается под выбранный тип. '
                . 'После сохранения тип изменить нельзя.</p>';
        } else {
            printf(
                '<div class="wqe-type-fixed"><strong>Тип:</strong> %s</div>',
                esc_html($type ? $type->label() : $saved_type)
            );
        }

        echo '<div class="wqe-form-section" style="margin:1rem 0">';
        if ($type instanceof WQE_Form_Type) {
            echo $type->form_html($data, $post->ID);
        } else {
            echo '<p><em>Для этого типа формы нет — редактируйте JSON ниже.</em></p>';
        }
        echo '</div>';

        echo '<details class="wqe-json-section" style="margin-top:1rem">';
        echo '<summary style="cursor:pointer;font-weight:600">JSON (расширенный режим)</summary>';
        echo '<p><label><input type="checkbox" name="wqe_use_json" value="1"> Сохранять из JSON, игнорируя форму</label></p>';
        echo '<textarea name="wqe_content" rows="12" style="width:100%;font-family:monospace">';
        echo esc_textarea($data ? wp_json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) : '');
        echo '</textarea>';
        echo '</details>';
    }

    public static function save($id) {
        if (!isset($_POST['wqe_nonce']) || !wp_verify_nonce($_POST['wqe_nonce'], 'wqe_save')) return;
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (!current_user_can('edit_post', $id)) return;

        $all          = WQE_Registry::all();
        $current_type = (string) get_post_meta($id, 'wqe_type', true);

        if ($current_type !== '' && isset($all[$current_type])) {
            $new_type = $current_type;
        } else {
            $posted   = sanitize_key($_POST['wqe_type'] ?? '');
            $new_type = isset($all[$posted]) ? $posted : self::default_type();
        }

        $type = $all[$new_type] ?? null;

        $from_json = !empty($_POST['wqe_use_json']) || !($type instanceof WQE_Form_Type);

        if ($from_json) {
            $raw = trim((string) wp_unslash($_POST['wqe_content'] ?? ''));
            if ($raw === '') {
                $json = [];
            } else {
                $json = json_decode($raw, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    add_filter('redirect_post_location', fn($loc) => add_query_arg('wqe_error', 'json', $loc));
                    return;
                }
            }
        } else {
            $parsed = $type->form_parse($_POST);
            if ($parsed === null) {
                add_filter('redirect_post_location', fn($loc) => add_query_arg('wqe_error', 'form', $loc));
                return;
            }
            $json = $parsed;
        }

        update_post_meta($id, 'wqe_type', $new_type);

        remove_action('save_post_wqe_activity', [__CLASS__, 'save']);
        wp_update_post([
            'ID'           => $id,
            'post_content' => wp_slash(wp_json_encode($json, JSON_UNESCAPED_UNICODE)),
        ]);
        add_action('save_post_wqe_activity', [__CLASS__, 'save']);
    }
}
