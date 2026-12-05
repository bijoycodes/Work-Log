<?php
namespace ForaziTech\WorkLog;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

// Include the traits
use ForaziTech\WorkLog\Traits\{Singleton, Log};

/**
 * Starts every part of the plugin.
 *
 *   Install\Installer        database table + upgrades
 *   Assets                   CSS / JS registration and the JS config
 *   Rest\Routes              REST API (worklog/v1)
 *   Shortcode\Shortcodes     [worklog_my_log] and [worklog_all_logs]
 *   Elementor\Elementor      the same two screens as Elementor widgets
 */
class Plugin {
    use Singleton, Log;

    public function __construct() {
        // Initialize the plugin
        $this->init();
    }

    private function init() {
        $this->include_files();
        $this->init_hooks();
        $this->init_classes();
    }

    private function include_files() {
        // Classes are autoloaded (PSR-4, composer.json).
    }

    private function init_hooks() {
        // Plugin action links: no settings screen, show the shortcodes instead.
        add_filter( 'plugin_action_links_' . plugin_basename( WORKLOG_PLUGIN_FILE ), [ $this, 'action_links' ] );
        add_filter( 'plugin_row_meta', [ $this, 'row_meta' ], 10, 2 );

        // A deleted user's entries go with them.
        add_action( 'deleted_user', [ $this, 'delete_user_entries' ] );
    }

    public function delete_user_entries( $user_id ) {
        Entries\EntryRepository::instance()->delete_for_user( (int) $user_id );
    }

    private function init_classes() {
        Install\Installer::instance();
        Assets::instance();
        Rest\Routes::instance();
        Shortcode\Shortcodes::instance();
        Elementor\Elementor::instance();
        Admin\Settings::instance();
    }

    /** "Settings" before "Deactivate" on the Plugins screen. */
    public function action_links( $links ) {
        array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=' . Admin\Settings::PAGE ) ) . '">' . esc_html__( 'Settings', 'worklog' ) . '</a>' );
        return $links;
    }

    /** "Shortcodes: [worklog_my_log] [worklog_all_logs]" under the description. */
    public function row_meta( $meta, $file ) {
        if ( $file === plugin_basename( WORKLOG_PLUGIN_FILE ) ) {
            $meta[] = esc_html__( 'Shortcodes:', 'worklog' ) . ' <code>[worklog_my_log]</code> <code>[worklog_all_logs]</code>';
        }
        return $meta;
    }
}
