<?php
/**
 * Runs when the plugin is deleted from Plugins → Installed Plugins.
 *
 * Removes everything Work Log added: the entries table, its options and
 * the worklog_view_all capability — unless "Delete all work log entries
 * and settings" is unticked in Work Log → Settings.
 *
 * To keep the data when the plugin is deleted, add to wp-config.php:
 *   define( 'WORKLOG_KEEP_DATA', true );
 */

// Only WordPress may run this file.
defined( 'WP_UNINSTALL_PLUGIN' ) or die( 'Direct Access is not allowed.' );

if ( defined( 'WORKLOG_KEEP_DATA' ) && WORKLOG_KEEP_DATA ) {
    return;
}

// Work Log → Settings → "When the plugin is deleted" unticked: keep everything.
$worklog_settings = get_option( 'worklog_settings', [] );
if ( is_array( $worklog_settings ) && array_key_exists( 'delete_data', $worklog_settings ) && ! $worklog_settings['delete_data'] ) {
    return;
}

global $wpdb;

// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is not user input.
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}worklog_entries" );

delete_option( 'worklog_db_version' );
delete_option( 'worklog_settings' );

foreach ( wp_roles()->role_objects as $worklog_role ) {
    if ( $worklog_role->has_cap( 'worklog_view_all' ) ) {
        $worklog_role->remove_cap( 'worklog_view_all' );
    }
}
