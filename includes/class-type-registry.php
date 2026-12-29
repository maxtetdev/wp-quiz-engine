<?php
class WQE_Type_Registry {
    private static ?array $types = null;

    public static function all(): array {
        if (self::$types === null) {
            $types = apply_filters('wqe_activity_types', []);
            self::$types = [];
            foreach ((array) $types as $t) {
                if ($t instanceof WQE_Activity_Type) self::$types[$t->slug()] = $t;
            }
        }
        return self::$types;
    }

    public static function get(string $slug): ?WQE_Activity_Type {
        return self::all()[$slug] ?? null;
    }

    public static function form_types(): array {
        return array_filter(self::all(), fn($t) => $t instanceof WQE_Form_Type);
    }

    public static function flush(): void { self::$types = null; }
}
