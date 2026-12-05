<?php
namespace ForaziTech\WorkLog\Traits;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

trait Log {
    /**
     * Write to the PHP error log, only when WP_DEBUG is on.
     *
     * Unlike the other Forazi Tech plugins this does not write an error.log
     * into the plugin folder: plugins on WordPress.org must not store data there.
     *
     * @param mixed $message Anything; arrays / objects are printed.
     */
    public static function log( $message ) {
        if ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG ) {
            return false;
        }
        // phpcs:ignore WordPress.PHP.DevelopmentFunctions -- debug logging only when WP_DEBUG is on.
        error_log( '[Work Log] ' . ( is_scalar( $message ) ? $message : print_r( $message, true ) ) );
        return true;
    }
}
