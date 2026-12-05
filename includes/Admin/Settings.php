<?php
namespace ForaziTech\WorkLog\Admin;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

use ForaziTech\WorkLog\Capabilities;
use ForaziTech\WorkLog\Entries\EntryRepository;
use ForaziTech\WorkLog\Install\Installer;
use ForaziTech\WorkLog\Integrations\AttendTech;
use ForaziTech\WorkLog\Traits\Singleton;

/**
 * wp-admin → Work Log → Settings
 *
 * All settings are kept in one option, `worklog_settings`:
 *
 *   daily_target   float  hours that make a calendar day green (8)
 *   days_back      int    how many past days users may add / edit / delete (0 = no limit)
 *   view_roles     array  roles that may see All Work Logs (administrator always can)
 *   attend_tech    bool   show weekends / holidays from Attend Tech (true)
 *   delete_data    bool   delete the table and settings when the plugin is deleted (true)
 *
 * Read them anywhere with Settings::get( 'daily_target' ).
 */
class Settings {
    use Singleton;

    const OPTION = 'worklog_settings';
    const PAGE   = 'worklog-settings';
    const GROUP  = 'worklog_settings_group';

    public function __construct() {
        add_action( 'admin_menu', [ $this, 'menu' ] );
        add_action( 'admin_init', [ $this, 'register' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue' ] );
    }

    /* ------------------------------------------------------------------
     * Values
     * ------------------------------------------------------------------ */

    public static function defaults() {
        return [
            'daily_target' => 8,
            'days_back'    => 0,
            'view_roles'   => [ 'administrator' ],
            'attend_tech'  => true,
            'delete_data'  => true,
        ];
    }

    /** All settings, with defaults for anything not saved yet. */
    public static function all() {
        $saved = get_option( self::OPTION, [] );
        return array_merge( self::defaults(), is_array( $saved ) ? $saved : [] );
    }

    public static function get( $key ) {
        $all = self::all();
        return isset( $all[ $key ] ) ? $all[ $key ] : null;
    }

    /** Hours that make a day "full" (filter `worklog_daily_target` still wins). */
    public static function daily_target() {
        return (float) apply_filters( 'worklog_daily_target', (float) self::get( 'daily_target' ) );
    }

    /**
     * First day users may still change, or '' when there is no limit.
     *
     * @return string Y-m-d or ''
     */
    public static function earliest_editable_day() {
        $days = (int) self::get( 'days_back' );
        if ( $days <= 0 ) {
            return '';
        }
        return wp_date( 'Y-m-d', time() - $days * DAY_IN_SECONDS );
    }

    /* ------------------------------------------------------------------
     * Admin page
     * ------------------------------------------------------------------ */

    public function menu() {
        add_menu_page(
            __( 'Work Log', 'worklog' ),
            __( 'Work Log', 'worklog' ),
            'manage_options',
            self::PAGE,
            [ $this, 'render' ],
            'dashicons-clock',
            58
        );

        add_submenu_page(
            self::PAGE,
            __( 'Work Log Settings', 'worklog' ),
            __( 'Settings', 'worklog' ),
            'manage_options',
            self::PAGE,
            [ $this, 'render' ]
        );
    }

    public function register() {
        register_setting(
            self::GROUP,
            self::OPTION,
            [
                'type'              => 'array',
                'sanitize_callback' => [ $this, 'sanitize' ],
                'default'           => self::defaults(),
            ]
        );
    }

    /**
     * Clean the posted values. Also gives / takes the worklog_view_all
     * capability so roles match the ticked boxes.
     */
    public function sanitize( $input ) {
        $input = is_array( $input ) ? $input : [];
        $roles = array_keys( wp_roles()->get_names() );

        $target = isset( $input['daily_target'] ) ? (float) $input['daily_target'] : 8;
        $view   = isset( $input['view_roles'] ) ? array_map( 'sanitize_key', (array) $input['view_roles'] ) : [];
        $view   = array_values( array_unique( array_merge( [ 'administrator' ], array_intersect( $view, $roles ) ) ) );

        $clean = [
            'daily_target' => min( 24, max( 0.5, round( $target * 4 ) / 4 ) ),
            'days_back'    => isset( $input['days_back'] ) ? min( 3650, max( 0, absint( $input['days_back'] ) ) ) : 0,
            'view_roles'   => $view,
            'attend_tech'  => ! empty( $input['attend_tech'] ),
            'delete_data'  => ! empty( $input['delete_data'] ),
        ];

        Capabilities::sync_roles( $clean['view_roles'] );

        return $clean;
    }

    /** Admin stylesheet, on this screen only (same look as Attend Tech). */
    public function enqueue( $hook ) {
        if ( $hook === 'toplevel_page_' . self::PAGE ) {
            wp_enqueue_style( 'worklog-admin', WORKLOG_PLUGIN_URL . 'assets/css/admin.css', [], WORKLOG_PLUGIN_VERSION );
        }
    }

    public function render() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        $s         = self::all();
        $installed = AttendTech::instance()->is_installed();
        ?>
        <div class="wrap wl-admin">
            <hr class="wp-header-end">

            <div class="wl-admin__title">
                <span class="wl-card__icon dashicons dashicons-clock" aria-hidden="true"></span>
                <div>
                    <h1><?php esc_html_e( 'Work Log Settings', 'worklog' ); ?></h1>
                    <p><?php esc_html_e( 'Daily work log rules, access and data.', 'worklog' ); ?></p>
                </div>
            </div>

            <?php settings_errors(); ?>

            <form method="post" action="options.php" class="wl-admin__layout">
                <?php settings_fields( self::GROUP ); ?>

                <div class="wl-admin__main">
                    <?php $this->card_start( 'dashicons-admin-generic', __( 'General', 'worklog' ), __( 'Calendar colours and how far back people can change their log.', 'worklog' ) ); ?>
                        <div class="wl-settings-grid">
                            <div class="wl-setting">
                                <label class="wl-setting__label" for="worklog-daily-target"><?php esc_html_e( 'Full day', 'worklog' ); ?></label>
                                <div class="wl-input-group">
                                    <input type="number" id="worklog-daily-target" name="<?php echo esc_attr( $this->name( 'daily_target' ) ); ?>" value="<?php echo esc_attr( $s['daily_target'] ); ?>" min="0.5" max="24" step="0.25">
                                    <span><?php esc_html_e( 'hours', 'worklog' ); ?></span>
                                </div>
                                <p class="wl-setting__help"><?php esc_html_e( 'A day with at least this many hours is green in the calendar; less is yellow.', 'worklog' ); ?></p>
                            </div>

                            <div class="wl-setting">
                                <label class="wl-setting__label" for="worklog-days-back"><?php esc_html_e( 'Editable days', 'worklog' ); ?></label>
                                <div class="wl-input-group">
                                    <input type="number" id="worklog-days-back" name="<?php echo esc_attr( $this->name( 'days_back' ) ); ?>" value="<?php echo esc_attr( $s['days_back'] ); ?>" min="0" max="3650" step="1">
                                    <span><?php esc_html_e( 'days', 'worklog' ); ?></span>
                                </div>
                                <p class="wl-setting__help"><?php esc_html_e( 'How many past days users can still add, edit or delete work for. 0 = no limit. Older days stay visible but are locked. Administrators are never locked.', 'worklog' ); ?></p>
                            </div>
                        </div>
                    <?php $this->card_end(); ?>

                    <?php $this->card_start( 'dashicons-groups', __( 'Who can see everyone', 'worklog' ), __( 'Roles that can open All Work Logs and see every user\'s work.', 'worklog' ) ); ?>
                        <div class="wl-setting">
                            <span class="wl-setting__label"><?php esc_html_e( 'All Work Logs', 'worklog' ); ?></span>
                            <div class="wl-chips">
                                <?php
                                foreach ( wp_roles()->get_names() as $role => $label ) :
                                    $is_admin = $role === 'administrator';
                                    // Ticked = the role has the capability now (also when given with a role editor).
                                    $role_obj = get_role( $role );
                                    $has      = $role_obj && $role_obj->has_cap( Capabilities::VIEW_ALL );
                                    ?>
                                    <label>
                                        <input type="checkbox" name="<?php echo esc_attr( $this->name( 'view_roles' ) ); ?>[]" value="<?php echo esc_attr( $role ); ?>" <?php checked( $is_admin || $has ); ?> <?php disabled( $is_admin ); ?>>
                                        <span><?php if ( $is_admin ) : ?><span class="dashicons dashicons-lock" aria-hidden="true"></span><?php endif; ?><?php echo esc_html( translate_user_role( $label ) ); ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                            <p class="wl-setting__help"><?php esc_html_e( 'These roles get the worklog_view_all capability. Everyone else only sees their own log. Administrators can always see everyone, and they can also add and edit anyone\'s work.', 'worklog' ); ?></p>
                        </div>
                    <?php $this->card_end(); ?>

                    <?php $this->card_start( 'dashicons-calendar-alt', __( 'Weekends and holidays', 'worklog' ), __( 'Off days shown in the calendars.', 'worklog' ) ); ?>
                        <div class="wl-settings-grid">
                            <div class="wl-setting wl-setting--wide">
                                <span class="wl-setting__label"><?php esc_html_e( 'Attend Tech', 'worklog' ); ?></span>
                                <span class="wl-status <?php echo $installed ? '' : 'is-off'; ?>"><?php echo $installed ? esc_html__( 'Attend Tech is active', 'worklog' ) : esc_html__( 'Attend Tech is not active', 'worklog' ); ?></span>
                                <label class="wl-switch">
                                    <input type="checkbox" name="<?php echo esc_attr( $this->name( 'attend_tech' ) ); ?>" value="1" <?php checked( (bool) $s['attend_tech'] ); ?>>
                                    <span class="wl-switch__track" aria-hidden="true"></span>
                                    <?php esc_html_e( 'Show weekends and holidays from Attend Tech', 'worklog' ); ?>
                                </label>
                                <p class="wl-setting__help">
                                    <?php
                                    echo $installed
                                        ? esc_html__( 'Each user sees their own weekends (schedule / duty roster) and holidays.', 'worklog' )
                                        : esc_html__( 'No weekends or holidays are shown until Attend Tech is active. Nothing else changes.', 'worklog' );
                                    ?>
                                </p>
                            </div>
                        </div>
                    <?php $this->card_end(); ?>

                    <?php $this->card_start( 'dashicons-database', __( 'Data', 'worklog' ), __( 'What happens to the work log when the plugin is deleted.', 'worklog' ) ); ?>
                        <div class="wl-setting">
                            <span class="wl-setting__label"><?php esc_html_e( 'When the plugin is deleted', 'worklog' ); ?></span>
                            <label class="wl-switch">
                                <input type="checkbox" name="<?php echo esc_attr( $this->name( 'delete_data' ) ); ?>" value="1" <?php checked( (bool) $s['delete_data'] ); ?>>
                                <span class="wl-switch__track" aria-hidden="true"></span>
                                <?php esc_html_e( 'Delete all work log entries and settings', 'worklog' ); ?>
                            </label>
                            <p class="wl-setting__help"><?php esc_html_e( 'Turn off to keep the data when the plugin is deleted from the Plugins screen. Deactivating never deletes anything.', 'worklog' ); ?></p>
                        </div>
                    <?php $this->card_end(); ?>
                </div>

                <aside class="wl-admin__side">
                    <section class="wl-card">
                        <div class="wl-card__body">
                            <?php foreach ( $this->stats() as $label => $value ) : ?>
                                <div class="wl-stat"><?php echo esc_html( $label ); ?> <b><?php echo esc_html( $value ); ?></b></div>
                            <?php endforeach; ?>
                            <button type="submit" class="wl-btn wl-btn--primary wl-btn--block">
                                <span class="dashicons dashicons-saved" aria-hidden="true"></span><?php esc_html_e( 'Save settings', 'worklog' ); ?>
                            </button>
                        </div>
                    </section>

                    <section class="wl-card">
                        <div class="wl-card__head">
                            <span class="wl-card__icon dashicons dashicons-shortcode" aria-hidden="true"></span>
                            <div class="wl-card__head-text">
                                <h2><?php esc_html_e( 'Show it on a page', 'worklog' ); ?></h2>
                                <p><?php esc_html_e( 'Shortcode or Elementor widget (category "Work Log").', 'worklog' ); ?></p>
                            </div>
                        </div>
                        <div class="wl-card__body">
                            <div class="wl-code"><span><?php esc_html_e( 'My Work Log', 'worklog' ); ?></span><code>[worklog_my_log]</code></div>
                            <div class="wl-code"><span><?php esc_html_e( 'All Work Logs', 'worklog' ); ?></span><code>[worklog_all_logs]</code></div>
                        </div>
                    </section>
                </aside>
            </form>
        </div>
        <?php
    }

    private function name( $key ) {
        return self::OPTION . '[' . $key . ']';
    }

    /** Card opening markup: icon, title, help. */
    private function card_start( $icon, $title, $help ) {
        ?>
        <section class="wl-card">
            <div class="wl-card__head">
                <span class="wl-card__icon dashicons <?php echo esc_attr( $icon ); ?>" aria-hidden="true"></span>
                <div class="wl-card__head-text">
                    <h2><?php echo esc_html( $title ); ?></h2>
                    <p><?php echo esc_html( $help ); ?></p>
                </div>
            </div>
            <div class="wl-card__body">
        <?php
    }

    private function card_end() {
        echo '</div></section>';
    }

    /** Sidebar numbers: entries in total, people logging today, hours today. */
    private function stats() {
        global $wpdb;
        $table = EntryRepository::table();
        if ( ! Installer::table_exists() ) {
            return [];
        }
        $today = wp_date( 'Y-m-d' );
        // phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table name
        $total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
        $row   = $wpdb->get_row( $wpdb->prepare( "SELECT COUNT(DISTINCT user_id) AS people, COALESCE(SUM(hours), 0) AS hours FROM {$table} WHERE work_date = %s", $today ) );
        // phpcs:enable

        return [
            __( 'Entries', 'worklog' )         => number_format_i18n( $total ),
            __( 'Logged today', 'worklog' )    => number_format_i18n( $row ? (int) $row->people : 0 ),
            __( 'Hours today', 'worklog' )     => number_format_i18n( $row ? (float) $row->hours : 0, 1 ),
        ];
    }
}
