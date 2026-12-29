<?php
class WQE_Assets {
    public static function admin_assets() {
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if (!$screen || $screen->post_type !== 'wqe_activity' || $screen->base !== 'post') return;

        wp_enqueue_editor();
        wp_enqueue_media();

        $katexDeps = [];
        if (is_file(WQE_DIR . 'assets/vendor/katex/katex.min.css')) {
            wp_enqueue_style('wqe-katex', WQE_URL . 'assets/vendor/katex/katex.min.css', [], '0.16.9');
        }
        if (is_file(WQE_DIR . 'assets/vendor/katex/katex.min.js')) {
            wp_enqueue_script('wqe-katex', WQE_URL . 'assets/vendor/katex/katex.min.js', [], '0.16.9', true);
            $katexDeps[] = 'wqe-katex';
        }

        wp_enqueue_script(
            'wqe-admin',
            WQE_URL . 'assets/js/wqe-admin.js',
            $katexDeps,
            self::ver('assets/js/wqe-admin.js'),
            true
        );

        foreach (WQE_Registry::all() as $type) {
            if (!method_exists($type, 'assets') || !method_exists($type, 'url')) continue;
            $assets = (array) $type->assets();

            foreach ((array) ($assets['admin_js'] ?? []) as $i => $rel) {
                $path = self::type_path($type, $rel);
                $ver  = ($path && is_file($path)) ? (string) filemtime($path) : WQE_VER;
                wp_enqueue_script(
                    'wqe-type-' . $type->slug() . '-admin-' . $i,
                    $type->url() . $rel,
                    array_merge(['jquery', 'media-editor', 'wqe-admin'], $katexDeps),
                    $ver,
                    true
                );
            }

            foreach ((array) ($assets['admin_css'] ?? []) as $i => $rel) {
                $path = self::type_path($type, $rel);
                if ($path && is_file($path)) {
                    wp_enqueue_style(
                        'wqe-type-' . $type->slug() . '-admin-' . $i,
                        $type->url() . $rel,
                        [],
                        (string) filemtime($path)
                    );
                }
            }
        }
    }

    public static function frontend_assets() {
        static $done = false;
        if ($done) return;
        $done = true;

        $base = WQE_DIR . 'assets/vendor/katex/';
        $hasCss        = file_exists($base . 'katex.min.css');
        $hasJs         = file_exists($base . 'katex.min.js');
        $hasAutoRender = file_exists($base . 'contrib/auto-render.min.js');

        $jsVer  = self::ver('assets/js/wqe.js');
        $cssVer = self::ver('assets/css/wqe.css');
        $uiVer  = self::ver('assets/js/wqe-katex.js');

        $styleDeps = [];
        if ($hasCss) {
            wp_enqueue_style('wqe-katex', WQE_URL . 'assets/vendor/katex/katex.min.css', [], '0.16.9');
            $styleDeps[] = 'wqe-katex';
        }

        wp_enqueue_style('wqe', WQE_URL . 'assets/css/wqe.css', $styleDeps, $cssVer);

        $custom = get_stylesheet_directory() . '/wqe/custom.css';
        if (file_exists($custom)) {
            wp_enqueue_style('wqe-custom', get_stylesheet_directory_uri() . '/wqe/custom.css', ['wqe'], (string) filemtime($custom));
        }

        wp_add_inline_style('wqe', apply_filters('wqe_inline_css', sprintf(
            '.wqe{--wqe-accent:%s;--wqe-radius:%s;--wqe-max-width:%s;}' . "\n" .
            '.wqe-attempts{margin-top:.8rem;font-size:.9em;opacity:.8;}' . "\n" .
            '.wqe-attempts.is-exhausted{color:#b32d2e;opacity:1;font-weight:600;}' . "\n" .
            '.wqe[data-wqe-locked="1"] .wqe-submit{opacity:.5;cursor:not-allowed;}',
            esc_attr(get_option('wqe_accent', '#2563eb')),
            esc_attr(get_option('wqe_radius', '10px')),
            esc_attr(get_option('wqe_max_width', '100%'))
        )));

        $scriptDeps = [];
        if ($hasJs) {
            wp_enqueue_script('wqe-katex', WQE_URL . 'assets/vendor/katex/katex.min.js', [], '0.16.9', true);
            $scriptDeps[] = 'wqe-katex';
        }
        if ($hasAutoRender) {
            wp_enqueue_script('wqe-katex-autorender', WQE_URL . 'assets/vendor/katex/contrib/auto-render.min.js', $scriptDeps, '0.16.9', true);
            $scriptDeps[] = 'wqe-katex-autorender';
        }

        wp_enqueue_script('wqe', WQE_URL . 'assets/js/wqe.js', $scriptDeps, $jsVer, true);

        foreach (WQE_Registry::all() as $type) {
            if (!method_exists($type, 'assets') || !method_exists($type, 'url')) continue;
            $assets = (array) $type->assets();

            foreach ((array) ($assets['js'] ?? []) as $i => $rel) {
                $path = self::type_path($type, $rel);
                $ver  = ($path && is_file($path)) ? (string) filemtime($path) : WQE_VER;
                wp_enqueue_script(
                    'wqe-type-' . $type->slug() . '-' . $i,
                    $type->url() . $rel,
                    ['wqe'],
                    $ver,
                    true
                );
            }

            foreach ((array) ($assets['css'] ?? []) as $i => $rel) {
                $path = self::type_path($type, $rel);
                if ($path && is_file($path)) {
                    wp_enqueue_style(
                        'wqe-type-' . $type->slug() . '-' . $i,
                        $type->url() . $rel,
                        ['wqe'],
                        (string) filemtime($path)
                    );
                }
            }
        }

        wp_enqueue_script('wqe-katex-ui', WQE_URL . 'assets/js/wqe-katex.js',
            array_merge(['wqe'], $hasAutoRender ? ['wqe-katex-autorender'] : []),
            $uiVer, true);

        wp_localize_script('wqe', 'WQE', [
            'rest'      => esc_url_raw(rest_url('wqe/v1/answer')),
            'nonce'     => wp_create_nonce('wp_rest'),
            'jsVersion' => $jsVer,
        ]);
    }

    private static function ver(string $rel): string {
        $file = WQE_DIR . ltrim($rel, '/');
        return is_file($file) ? (string) filemtime($file) : WQE_VER;
    }

    private static function type_path($type, string $rel): string {
        return WQE_DIR . 'includes/types/' . $type->slug() . '/' . ltrim($rel, '/');
    }
}
