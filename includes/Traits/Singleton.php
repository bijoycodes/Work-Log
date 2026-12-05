<?php
namespace ForaziTech\WorkLog\Traits;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

trait Singleton {
    private static $instance = null;

    public static function instance() {
        if ( self::$instance === null ) {
            self::$instance = new static();
        }
        return self::$instance;
    }

    private function __clone() {}

    public function __wakeup() {
        throw new \Exception( 'Cannot unserialize singleton.' );
    }
}
