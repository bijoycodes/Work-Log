<?php
namespace ForaziTech\WorkLog;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

use ForaziTech\WorkLog\Integrations\AttendTech;
use ForaziTech\WorkLog\Traits\Singleton;

/**
 * Registers the CSS / JS. They are only enqueued where a shortcode or
 * Elementor widget is shown (Shortcodes::enqueue(), widget get_*_depends()).
 *
 * flatpickr: when the theme (or Attend Tech) already registered
 * `flatpickr-script` / `flatpickr-style`, that copy is used. Otherwise the
 * copy bundled in assets/vendor/flatpickr is registered.
 *
 * Handles: worklog-variables, worklog, worklog-common, worklog-my-log, worklog-all-logs
 */
class Assets {
    use Singleton;

    /** @var string[] flatpickr handles used as dependencies: [ style, script ] */
    private $flatpickr = [ 'worklog-flatpickr', 'worklog-flatpickr' ];

    public function __construct() {
        // Priority 20: after themes / plugins register flatpickr at the default priority.
        // (Also runs in the Elementor editor preview, which is a front-end page.)
        add_action( 'wp_enqueue_scripts', [ $this, 'register' ], 20 );
    }

    public function register() {
        if ( wp_script_is( 'worklog-common', 'registered' ) ) {
            return;
        }

        $url = WORKLOG_PLUGIN_URL . 'assets/';
        $ver = WORKLOG_PLUGIN_VERSION;

        // flatpickr: theme copy or ours.
        if ( wp_script_is( 'flatpickr-script', 'registered' ) && wp_style_is( 'flatpickr-style', 'registered' ) ) {
            $this->flatpickr = [ 'flatpickr-style', 'flatpickr-script' ];
        } else {
            wp_register_style( 'worklog-flatpickr', $url . 'vendor/flatpickr/flatpickr.css', [], '4.6.13' );
            wp_register_script( 'worklog-flatpickr', $url . 'vendor/flatpickr/flatpickr.min.js', [], '4.6.13', true );
        }

        wp_register_style( 'worklog-variables', $url . 'css/variables.css', [], $ver );
        wp_register_style( 'worklog', $url . 'css/worklog.css', [ 'worklog-variables', $this->flatpickr[0] ], $ver );

        wp_register_script( 'worklog-common', $url . 'js/common.js', [ 'wp-i18n', $this->flatpickr[1] ], $ver, true );
        wp_register_script( 'worklog-my-log', $url . 'js/my-log.js', [ 'worklog-common' ], $ver, true );
        wp_register_script( 'worklog-all-logs', $url . 'js/all-logs.js', [ 'worklog-common' ], $ver, true );

        wp_add_inline_script( 'worklog-common', 'window.worklogConfig = ' . wp_json_encode( $this->config() ) . ';', 'before' );

        foreach ( [ 'worklog-common', 'worklog-my-log', 'worklog-all-logs' ] as $handle ) {
            wp_set_script_translations( $handle, 'worklog', WORKLOG_PLUGIN_DIR . 'languages' );
        }
    }

    /**
     * Settings the JS needs (window.worklogConfig).
     */
    private function config() {
        $time_format = (string) get_option( 'time_format', 'g:i a' );

        return [
            'restUrl'     => esc_url_raw( rest_url( Rest\Routes::REST_NAMESPACE . '/' ) ),
            'nonce'       => wp_create_nonce( 'wp_rest' ),
            'userId'      => get_current_user_id(),
            'today'       => wp_date( 'Y-m-d' ),                       // site timezone
            'startOfWeek' => (int) get_option( 'start_of_week', 0 ),   // 0 = Sunday
            'time24'      => (bool) preg_match( '/[GH]/', $time_format ),
            'locale'      => str_replace( '_', '-', get_user_locale() ),
            /** Hours that count as a "full" day in the calendar colors. */
            'dailyTarget' => Admin\Settings::daily_target(),
            /** First day users may still change ('' = no limit). */
            'editableFrom' => Admin\Settings::earliest_editable_day(),
            'maxDayHours' => Entries\EntryValidator::MAX_DAY_HOURS,
            'attendTech'  => AttendTech::instance()->is_active(),
            /** Admin: add / edit / delete anyone's work, any past day. */
            'canEditAll'  => Capabilities::can_edit_all(),
        ];
    }

    /** Enqueue everything one screen needs ('my-log' | 'all-logs'). */
    public function enqueue( $screen ) {
        $this->enqueue_style();
        wp_enqueue_script( $screen === 'all-logs' ? 'worklog-all-logs' : 'worklog-my-log' );
    }

    /** CSS only (notices). */
    public function enqueue_style() {
        $this->register();
        wp_enqueue_style( 'worklog' );
    }
}
