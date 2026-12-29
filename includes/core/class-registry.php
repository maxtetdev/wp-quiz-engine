<?php
class WQE_Registry {
    private static array $types = [];

    public static function register(WQE_Activity_Type $type): void {
        self::$types[$type->slug()] = $type;
    }

    public static function get(string $slug): ?WQE_Activity_Type {
        return self::$types[$slug] ?? null;
    }

    public static function all(): array {
        return self::$types;
    }

    /**
     * Автоподключение всех модульных типов:
     * includes/types/<slug>/class-type-<slug>.php.
     *
     * Файл должен вернуть инстанс WQE_Activity_Type.
     */
    public static function autoload(): void {
        $files = glob(WQE_DIR . 'includes/types/*/class-type-*.php') ?: [];

        foreach ($files as $file) {
            $type = require $file;

            if (!$type instanceof WQE_Activity_Type) {
                _doing_it_wrong(
                    __METHOD__,
                    sprintf('Файл %s должен возвращать инстанс, реализующий WQE_Activity_Type.', $file),
                    WQE_VER
                );
                continue;
            }

            foreach (['slug', 'label', 'has_correct_answer', 'dir', 'url', 'assets', 'render'] as $method) {
                if (!method_exists($type, $method)) {
                    _doing_it_wrong(
                        __METHOD__,
                        sprintf('Тип из %s не реализует обязательный метод %s().', $file, $method),
                        WQE_VER
                    );
                    continue 2;
                }
            }

            self::register($type);
        }
    }
}
