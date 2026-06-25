<?php
namespace YNTech\Core;

class Container {
    private static $instances = [];
    private static $bindings = [];

    /**
     * Bind a service or instance
     */
    public static function bind($key, $resolver) {
        self::$bindings[$key] = $resolver;
    }

    /**
     * Singleton binding
     */
    public static function singleton($key, $resolver) {
        self::$bindings[$key] = function() use ($resolver) {
            static $instance;
            if ($instance === null) {
                $instance = $resolver();
            }
            return $instance;
        };
    }

    /**
     * Resolve the instance
     */
    public static function get($key) {
        if (isset(self::$bindings[$key])) {
            return self::$bindings[$key]();
        }
        throw new \Exception("Service not found: " . $key);
    }
}
