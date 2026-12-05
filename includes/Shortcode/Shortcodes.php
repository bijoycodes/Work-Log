<?php
namespace ForaziTech\WorkLog\Shortcode;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

use ForaziTech\WorkLog\Assets;
use ForaziTech\WorkLog\Capabilities;
use ForaziTech\WorkLog\Traits\Singleton;

/**
 * The two front-end screens. No attributes: each shortcode prints the
 * ready-made screen (with its own List / Calendar switch).
 *
 *   [worklog_my_log]    the logged-in user's own work log
 *   [worklog_all_logs]  everyone's work log (needs the worklog_view_all capability)
 *
 * The Elementor widgets call the same render() method.
 */
class Shortcodes {
    use Singleton;

    const MY_LOG   = 'worklog_my_log';
    const ALL_LOGS = 'worklog_all_logs';

    public function __construct() {
        add_action( 'init', [ $this, 'register' ] );
    }

    public function register() {
        add_shortcode( self::MY_LOG, [ $this, 'my_log' ] );
        add_shortcode( self::ALL_LOGS, [ $this, 'all_logs' ] );
    }

    public function my_log() {
        return self::render( 'my-log' );
    }

    public function all_logs() {
        return self::render( 'all-logs' );
    }

    /**
     * Render a screen (or a notice when the user may not see it).
     *
     * @param string $screen 'my-log' | 'all-logs'
     * @return string HTML
     */
    public static function render( $screen ) {
        if ( ! is_user_logged_in() ) {
            return self::notice(
                __( 'Please log in', 'worklog' ),
                __( 'You need to be logged in to see the work log.', 'worklog' ),
                true
            );
        }

        $allowed = $screen === 'all-logs' ? Capabilities::can_view_all() : Capabilities::can_log();
        if ( ! $allowed ) {
            return self::notice(
                __( 'No access', 'worklog' ),
                $screen === 'all-logs'
                    ? __( 'You don\'t have permission to see other people\'s work logs.', 'worklog' )
                    : __( 'You don\'t have permission to use the work log.', 'worklog' ),
                false
            );
        }

        Assets::instance()->enqueue( $screen );

        return self::template( $screen );
    }

    /**
     * Include templates/{name}.php and return its output.
     * A theme can override it with {theme}/worklog/{name}.php.
     */
    public static function template( $name, array $args = [] ) {
        $file = locate_template( 'worklog/' . $name . '.php' );
        if ( ! $file ) {
            $file = WORKLOG_PLUGIN_DIR . 'templates/' . $name . '.php';
        }

        /**
         * Change the template file used for a screen.
         *
         * @param string $file Full path.
         * @param string $name 'my-log' | 'all-logs' | 'notice'
         */
        $file = apply_filters( 'worklog_template', $file, $name );

        ob_start();
        include $file;
        return ob_get_clean();
    }

    private static function notice( $title, $text, $login_link ) {
        Assets::instance()->enqueue_style();

        return self::template(
            'notice',
            [
                'title'     => $title,
                'text'      => $text,
                'login_url' => $login_link ? wp_login_url( get_permalink() ?: home_url( '/' ) ) : '',
            ]
        );
    }
}
