<?php
/**
 * Plugin Name: WP Quiz Engine
 * Version: 0.2.0
 * Requires PHP: 7.4
 */
defined('ABSPATH') || exit;

define('WQE_VER', '0.2.0');
define('WQE_DIR', plugin_dir_path(__FILE__));
define('WQE_URL', plugin_dir_url(__FILE__));

require_once WQE_DIR . 'includes/interfaces/interface-wqe-type.php';
require_once WQE_DIR . 'includes/interfaces/interface-wqe-form.php';
require_once WQE_DIR . 'includes/core/class-abstract-type.php';
require_once WQE_DIR . 'includes/core/class-registry.php';
require_once WQE_DIR . 'includes/core/class-cpt.php';
require_once WQE_DIR . 'includes/core/class-render.php';
require_once WQE_DIR . 'includes/core/class-rest.php';
require_once WQE_DIR . 'includes/class-add-new.php';
require_once WQE_DIR . 'includes/core/class-assets.php';
// Старые типы — пока классом, подключаются сверху.

require_once WQE_DIR . 'includes/types/class-type-markwords.php';
require_once WQE_DIR . 'includes/types/class-type-dialogcards.php';
require_once WQE_DIR . 'includes/types/class-type-question-set.php';
require_once WQE_DIR . 'includes/class-insert.php';
require_once WQE_DIR . 'includes/class-duplicate.php';

add_action('plugins_loaded', function () {
    // Модульные типы (папка includes/types/<slug>/) подключаются через require
    // и возвращают готовый инстанс — регистрируем сразу.
    WQE_Registry::autoload();

    WQE_Registry::register(new WQE_Type_MarkWords());
    WQE_Registry::register(new WQE_Type_DialogCards());
    WQE_Registry::register(new WQE_Type_QuestionSet());

    WQE_Insert::init();
    WQE_Duplicate::init();
});

add_action('admin_enqueue_scripts', ['WQE_Assets', 'admin_assets']);

WQE_AddNew::init();
WQE_CPT::init();
WQE_Render::init();
WQE_REST::init();
