<?php
/**
 * Plugin Name:       Work Log
 * Description:       Let every user log the tasks they worked on each day (task, hours, optional start / end time). Admins see everyone's history in a list or calendar. Shortcodes and Elementor widgets included.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Forazi Tech
 * Author URI:        https://forazitech.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       worklog
 */

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

// Load Composer autoloader
require_once plugin_dir_path( __FILE__ ) . 'vendor/autoload.php';

class Worklog {
    use ForaziTech\WorkLog\Traits\Singleton;

    private $is_development;

    public function __construct() {
        $this->is_development = defined( 'WP_DEBUG' ) && WP_DEBUG;

        // Initialize the plugin
        $this->init();
    }

    private function init() {
        $this->define_constants();
        \ForaziTech\WorkLog\Plugin::instance();
    }

    private function define_constants() {
        if ( ! defined( 'WORKLOG_PLUGIN_FILE' ) ) {
            define( 'WORKLOG_PLUGIN_FILE', __FILE__ );
        }
        if ( ! defined( 'WORKLOG_PLUGIN_DIR' ) ) {
            define( 'WORKLOG_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
        }
        if ( ! defined( 'WORKLOG_PLUGIN_URL' ) ) {
            define( 'WORKLOG_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
        }
        if ( ! defined( 'WORKLOG_PLUGIN_VERSION' ) ) {
            define( 'WORKLOG_PLUGIN_VERSION', $this->is_development ? time() : '1.0.0' );
        }
    }
}

// Activation: create the database table and give administrators the "view all" capability.
register_activation_hook( __FILE__, [ \ForaziTech\WorkLog\Install\Installer::class, 'activate' ] );

// Initialize the plugin
add_action( 'plugins_loaded', [ Worklog::class, 'instance' ] );
