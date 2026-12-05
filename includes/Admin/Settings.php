<?php
namespace ForaziTech\WorkLog\Admin;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

use ForaziTech\WorkLog\Capabilities;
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

        add_settings_section( 'worklog_general', __( 'Work log', 'worklog' ), '__return_false', self::PAGE );
        add_settings_section( 'worklog_access', __( 'Who can see everyone', 'worklog' ), [ $this, 'access_intro' ], self::PAGE );
        add_settings_section( 'worklog_integrations', __( 'Weekends and holidays', 'worklog' ), '__return_false', self::PAGE );
        add_settings_section( 'worklog_data', __( 'Data', 'worklog' ), '__return_false', self::PAGE );

        add_settings_field( 'daily_target', __( 'Full day', 'worklog' ), [ $this, 'field_daily_target' ], self::PAGE, 'worklog_general', [ 'label_for' => 'worklog-daily-target' ] );
        add_settings_field( 'days_back', __( 'Editable days', 'worklog' ), [ $this, 'field_days_back' ], self::PAGE, 'worklog_general', [ 'label_for' => 'worklog-days-back' ] );
        add_settings_field( 'view_roles', __( 'All Work Logs', 'worklog' ), [ $this, 'field_view_roles' ], self::PAGE, 'worklog_access' );
        add_settings_field( 'attend_tech', __( 'Attend Tech', 'worklog' ), [ $this, 'field_attend_tech' ], self::PAGE, 'worklog_integrations' );
        add_settings_field( 'delete_data', __( 'When the plugin is deleted', 'worklog' ), [ $this, 'field_delete_data' ], self::PAGE, 'worklog_data' );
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

    public function render() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Work Log Settings', 'worklog' ); ?></h1>

            <p>
                <?php esc_html_e( 'Put the screens on any page with a shortcode or the Elementor widgets (category "Work Log"):', 'worklog' ); ?>
                <code>[worklog_my_log]</code>
                <code>[worklog_all_logs]</code>
            </p>

            <form method="post" action="options.php">
                <?php
                settings_fields( self::GROUP );
                do_settings_sections( self::PAGE );
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }

    /* ------------------------------------------------------------------
     * Fields
     * ------------------------------------------------------------------ */

    private function name( $key ) {
        return self::OPTION . '[' . $key . ']';
    }

    public function field_daily_target() {
        ?>
        <input type="number" id="worklog-daily-target" name="<?php echo esc_attr( $this->name( 'daily_target' ) ); ?>" value="<?php echo esc_attr( self::get( 'daily_target' ) ); ?>" min="0.5" max="24" step="0.25" class="small-text"> <?php esc_html_e( 'hours', 'worklog' ); ?>
        <p class="description"><?php esc_html_e( 'A day with at least this many hours is green in the calendar; less is yellow.', 'worklog' ); ?></p>
        <?php
    }

    public function field_days_back() {
        ?>
        <input type="number" id="worklog-days-back" name="<?php echo esc_attr( $this->name( 'days_back' ) ); ?>" value="<?php echo esc_attr( self::get( 'days_back' ) ); ?>" min="0" max="3650" step="1" class="small-text"> <?php esc_html_e( 'days', 'worklog' ); ?>
        <p class="description"><?php esc_html_e( 'How many past days users can still add, edit or delete work for. 0 = no limit. Older days stay visible but are locked.', 'worklog' ); ?></p>
        <?php
    }

    public function access_intro() {
        echo '<p>' . esc_html__( 'These roles get the worklog_view_all capability: they can open [worklog_all_logs] and see every user\'s work. Everyone else only sees their own log.', 'worklog' ) . '</p>';
    }

    public function field_view_roles() {
        echo '<fieldset>';
        foreach ( wp_roles()->get_names() as $role => $label ) {
            $is_admin = $role === 'administrator';
            // Ticked = the role has the capability now (also when given with a role editor).
            $role_obj = get_role( $role );
            $has      = $role_obj && $role_obj->has_cap( Capabilities::VIEW_ALL );
            printf(
                '<label style="display:block;margin-bottom:4px"><input type="checkbox" name="%1$s[]" value="%2$s" %3$s %4$s> %5$s</label>',
                esc_attr( $this->name( 'view_roles' ) ),
                esc_attr( $role ),
                checked( $is_admin || $has, true, false ),
                disabled( $is_admin, true, false ),
                esc_html( translate_user_role( $label ) )
            );
        }
        echo '<p class="description">' . esc_html__( 'Administrators can always see everyone.', 'worklog' ) . '</p>';
        echo '</fieldset>';
    }

    public function field_attend_tech() {
        $installed = AttendTech::instance()->is_installed();
        ?>
        <label>
            <input type="checkbox" name="<?php echo esc_attr( $this->name( 'attend_tech' ) ); ?>" value="1" <?php checked( (bool) self::get( 'attend_tech' ) ); ?>>
            <?php esc_html_e( 'Show weekends and holidays from Attend Tech in the calendars', 'worklog' ); ?>
        </label>
        <p class="description">
            <?php
            echo $installed
                ? esc_html__( 'Attend Tech is active: each user sees their own weekends (schedule / duty roster) and holidays.', 'worklog' )
                : esc_html__( 'Attend Tech is not active, so no weekends or holidays are shown. Nothing else changes.', 'worklog' );
            ?>
        </p>
        <?php
    }

    public function field_delete_data() {
        ?>
        <label>
            <input type="checkbox" name="<?php echo esc_attr( $this->name( 'delete_data' ) ); ?>" value="1" <?php checked( (bool) self::get( 'delete_data' ) ); ?>>
            <?php esc_html_e( 'Delete all work log entries and settings', 'worklog' ); ?>
        </label>
        <p class="description"><?php esc_html_e( 'Untick to keep the data when the plugin is deleted from the Plugins screen. Deactivating never deletes anything.', 'worklog' ); ?></p>
        <?php
    }
}
