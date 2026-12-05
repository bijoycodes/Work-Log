<?php
namespace ForaziTech\WorkLog\Install;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

use ForaziTech\WorkLog\Capabilities;
use ForaziTech\WorkLog\Entries\EntryRepository;
use ForaziTech\WorkLog\Traits\Singleton;

/**
 * Creates / upgrades the database table.
 *
 * - On activation (register_activation_hook in worklog.php).
 * - On every load, when the stored DB version is older than DB_VERSION
 *   (covers updates where the activation hook doesn't run).
 * - On admin pages, and when saving an entry fails, if the table is missing
 *   (e.g. it was dropped by hand): ensure_table() creates it again.
 *
 * See docs/database-schema.md.
 */
class Installer {
    use Singleton;

    /** Bump this when the table changes; dbDelta() applies the change. */
    const DB_VERSION        = '1.0.0';
    const DB_VERSION_OPTION = 'worklog_db_version';

    public function __construct() {
        add_action( 'init', [ $this, 'maybe_upgrade' ], 5 );
        add_action( 'admin_init', [ __CLASS__, 'ensure_table' ] );
    }

    /**
     * Activation hook.
     */
    public static function activate() {
        self::create_table();
        Capabilities::add_defaults();
        update_option( self::DB_VERSION_OPTION, self::DB_VERSION, false );
    }

    public function maybe_upgrade() {
        if ( get_option( self::DB_VERSION_OPTION ) !== self::DB_VERSION ) {
            self::activate();
        }
    }

    /** Does {prefix}worklog_entries exist? */
    public static function table_exists() {
        global $wpdb;
        $table = EntryRepository::table();
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        return $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) === $table;
    }

    /**
     * Create the table if it is missing.
     *
     * @return bool True when the table had to be created.
     */
    public static function ensure_table() {
        if ( self::table_exists() ) {
            return false;
        }
        self::create_table();
        return true;
    }

    /**
     * {prefix}worklog_entries — one row per task.
     */
    public static function create_table() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $table   = EntryRepository::table();
        $charset = $wpdb->get_charset_collate();

        // dbDelta is strict: two spaces after PRIMARY KEY, one field per line.
        $sql = "CREATE TABLE {$table} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            work_date DATE NOT NULL,
            task VARCHAR(255) NOT NULL,
            hours DECIMAL(5,2) UNSIGNED NOT NULL DEFAULT 0,
            start_time TIME NULL DEFAULT NULL,
            end_time TIME NULL DEFAULT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            KEY user_date (user_id, work_date),
            KEY work_date (work_date)
        ) {$charset};";

        dbDelta( $sql );
    }
}
