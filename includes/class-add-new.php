<?php
/**
 * Создание упражнения с выбором типа на отдельном шаге.
 *
 * Поток:
 *   1. «Упражнения → Добавить упражнение» открывает страницу со списком типов.
 *   2. Выбор типа → создаётся черновик с уже проставленной метой wqe_type.
 *   3. Редактор открывается сразу с зафиксированным типом (без select).
 *
 * Прямой заход на post-new.php для wqe_activity перехватывается на шаге 1,
 * поэтому создать упражнение без типа нельзя.
 */
class WQE_AddNew {
    const META = 'wqe_type'; // совпадает с ключом, который использует WQE_CPT

    public static function init(): void {
        add_action('admin_menu',            [self::class, 'menu'], 20);
        add_action('admin_post_wqe_create', [self::class, 'create']);
        add_action('load-post-new.php',     [self::class, 'guard']);
    }

    /** Подменяем стандартный пункт «Добавить упражнение» на свою страницу. */
    public static function menu(): void {
        add_submenu_page(
            'edit.php?post_type=wqe_activity',
            'Добавить упражнение',
            'Добавить упражнение',
            'edit_posts',
            'wqe-add-new',
            [self::class, 'page']
        );

        global $submenu;
        $slug = 'edit.php?post_type=wqe_activity';
        if (empty($submenu[$slug])) return;

        $newRow = null;
        foreach ($submenu[$slug] as $k => $row) {
            // Убираем стандартное «Добавить запись».
            if (($row[2] ?? '') === 'post-new.php?post_type=wqe_activity') {
                unset($submenu[$slug][$k]);
            }
            // Свой пункт утаскиваем вниз — потом поставим на место стандартного.
            if (($row[2] ?? '') === 'wqe-add-new') {
                $newRow = $row;
                unset($submenu[$slug][$k]);
            }
        }

        // Переставляем свой пункт сразу после «Упражнения».
        if ($newRow) {
            $submenu[$slug] = array_values($submenu[$slug]);
            $pos = 0;
            foreach ($submenu[$slug] as $i => $row) {
                if (($row[2] ?? '') === 'edit.php?post_type=wqe_activity') { $pos = $i + 1; break; }
            }
            array_splice($submenu[$slug], $pos, 0, [$newRow]);
        }
    }

    /** Страница со списком типов. */
    public static function page(): void {
        if (!current_user_can('edit_posts')) wp_die('Недостаточно прав');

        $all = WQE_Registry::all();
        ?>
        <div class="wrap">
            <h1>Добавить упражнение</h1>
            <p>Выберите тип. После сохранения тип изменить нельзя.</p>
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:1rem;margin-top:1.2rem;">
            <?php foreach ($all as $key => $type): ?>
                <?php
                $slug  = is_object($type) ? $type->slug()  : $key;
                $label = is_object($type) ? $type->label() : $key;
                ?>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <?php wp_nonce_field('wqe_create_' . $slug); ?>
                    <input type="hidden" name="action" value="wqe_create">
                    <input type="hidden" name="wqe_type" value="<?php echo esc_attr($slug); ?>">
                    <button type="submit" class="button button-primary"
                            style="width:100%;padding:1.4rem 1rem;height:auto;font-size:14px;">
                        <?php echo esc_html($label); ?>
                    </button>
                </form>
            <?php endforeach; ?>
            </div>
        </div>
        <?php
    }

    /** Создаём черновик с уже зафиксированным типом. */
    public static function create(): void {
        if (!current_user_can('edit_posts')) wp_die('Недостаточно прав');

        $slug = sanitize_key($_POST['wqe_type'] ?? '');
        check_admin_referer('wqe_create_' . $slug);

        $all = WQE_Registry::all();
        if ($slug === '' || !isset($all[$slug])) {
            wp_die('Неизвестный тип упражнения');
        }

        $label = is_object($all[$slug]) ? $all[$slug]->label() : $slug;

        $postId = wp_insert_post([
            'post_type'   => 'wqe_activity',
            'post_status' => 'draft',
            'post_title'  => $label,
        ], true);

        if (is_wp_error($postId)) wp_die($postId->get_error_message());

        update_post_meta($postId, self::META, $slug);

        wp_safe_redirect(admin_url('post.php?post=' . $postId . '&action=edit'));
        exit;
    }

    /** Любой прямой post-new.php для wqe_activity → страница выбора типа. */
    public static function guard(): void {
        if (($_GET['post_type'] ?? '') !== 'wqe_activity') return;

        wp_safe_redirect(admin_url('edit.php?post_type=wqe_activity&page=wqe-add-new'));
        exit;
    }
}
