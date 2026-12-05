<?php
namespace ForaziTech\WorkLog;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

/**
 * Who may do what.
 *
 *   Log own work      any logged-in user with `read`   (filter: worklog_can_log)
 *   See all users     capability `worklog_view_all`    (filter: worklog_can_view_all)
 *   Edit all users    `manage_options` (administrators): add / edit / delete
 *                     anyone's entries on any past day (filter: worklog_can_edit_all)
 *
 * `worklog_view_all` is given to administrators on activation. Give it to
 * other roles with a role editor (e.g. the Members plugin).
 */
class Capabilities {

    const VIEW_ALL = 'worklog_view_all';

    /** Add the capability to the administrator role. */
    public static function add_defaults() {
        $role = get_role( 'administrator' );
        if ( $role && ! $role->has_cap( self::VIEW_ALL ) ) {
            $role->add_cap( self::VIEW_ALL );
        }
    }

    /**
     * Give worklog_view_all to exactly these roles (Settings page).
     * Administrators always keep it.
     *
     * @param string[] $roles
     */
    public static function sync_roles( array $roles ) {
        $roles[] = 'administrator';
        foreach ( wp_roles()->role_objects as $name => $role ) {
            $should = in_array( $name, $roles, true );
            if ( $should && ! $role->has_cap( self::VIEW_ALL ) ) {
                $role->add_cap( self::VIEW_ALL );
            } elseif ( ! $should && $role->has_cap( self::VIEW_ALL ) ) {
                $role->remove_cap( self::VIEW_ALL );
            }
        }
    }

    /** Remove the capability from every role (uninstall). */
    public static function remove_all() {
        foreach ( wp_roles()->role_objects as $role ) {
            if ( $role->has_cap( self::VIEW_ALL ) ) {
                $role->remove_cap( self::VIEW_ALL );
            }
        }
    }

    /** Can the current user add / edit / delete their own entries? */
    public static function can_log( $user_id = null ) {
        $user_id = $user_id ?: get_current_user_id();
        $can     = $user_id && user_can( $user_id, 'read' );
        return (bool) apply_filters( 'worklog_can_log', $can, $user_id );
    }

    /** Can the current user see everyone's work log? */
    public static function can_view_all( $user_id = null ) {
        $user_id = $user_id ?: get_current_user_id();
        $can     = $user_id && user_can( $user_id, self::VIEW_ALL );
        return (bool) apply_filters( 'worklog_can_view_all', $can, $user_id );
    }

    /**
     * Can the current user add / edit / delete anyone's entries, on any past
     * day (the "Editable days" lock doesn't apply)?
     */
    public static function can_edit_all( $user_id = null ) {
        $user_id = $user_id ?: get_current_user_id();
        $can     = $user_id && user_can( $user_id, 'manage_options' );
        return (bool) apply_filters( 'worklog_can_edit_all', $can, $user_id );
    }

    /** Can the current user read this user's entries? (own, or view-all) */
    public static function can_read_user( $target_user_id, $user_id = null ) {
        $user_id = $user_id ?: get_current_user_id();
        if ( ! $user_id ) {
            return false;
        }
        return (int) $target_user_id === (int) $user_id || self::can_view_all( $user_id );
    }
}
