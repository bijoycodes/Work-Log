<?php
namespace ForaziTech\WorkLog\Rest;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

use ForaziTech\WorkLog\Capabilities;
use ForaziTech\WorkLog\Entries\EntryRepository;
use ForaziTech\WorkLog\Entries\EntryValidator;
use WP_Error;
use WP_REST_Request;
use WP_REST_Server;

/**
 * /worklog/v1/entries
 *
 * Users add, edit and delete only their own entries (inside Settings →
 * "Editable days"). Admins (Capabilities::can_edit_all) can add for anyone
 * (POST user_id) and edit / delete any entry on any past day.
 * Reading another user's entries needs `worklog_view_all`.
 */
class EntriesController {

    public function register_routes() {
        register_rest_route(
            Routes::REST_NAMESPACE,
            '/entries',
            [
                [
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => [ $this, 'get_items' ],
                    'permission_callback' => [ $this, 'can_read' ],
                    'args'                => array_merge(
                        Routes::range_args(),
                        [
                            'user_id' => [
                                'description'       => __( 'User whose entries to read. Default: current user.', 'worklog' ),
                                'type'              => 'integer',
                                'sanitize_callback' => 'absint',
                            ],
                        ]
                    ),
                ],
                [
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => [ $this, 'create_item' ],
                    'permission_callback' => [ $this, 'can_write' ],
                    'args'                => $this->entry_args( true ),
                ],
            ]
        );

        register_rest_route(
            Routes::REST_NAMESPACE,
            '/entries/(?P<id>\d+)',
            [
                [
                    'methods'             => WP_REST_Server::EDITABLE,
                    'callback'            => [ $this, 'update_item' ],
                    'permission_callback' => [ $this, 'can_change' ],
                    'args'                => $this->entry_args( false ),
                ],
                [
                    'methods'             => WP_REST_Server::DELETABLE,
                    'callback'            => [ $this, 'delete_item' ],
                    'permission_callback' => [ $this, 'can_change' ],
                ],
            ]
        );
    }

    private function entry_args( $creating ) {
        $args = [
            'task'  => [ 'type' => 'string', 'required' => true ],
            'hours' => [ 'type' => 'number' ],
            'start' => [ 'type' => 'string', 'default' => '' ],
            'end'   => [ 'type' => 'string', 'default' => '' ],
        ];
        if ( $creating ) {
            $args['date']    = [ 'type' => 'string', 'required' => true ];
            $args['user_id'] = [
                'description'       => __( 'Whose entry. Default: current user. Another user needs admin rights.', 'worklog' ),
                'type'              => 'integer',
                'sanitize_callback' => 'absint',
            ];
        }
        return $args;
    }

    /* ------------------------------------------------------------------
     * Permissions
     * ------------------------------------------------------------------ */

    public function can_read( WP_REST_Request $request ) {
        $user_id = $request['user_id'] ?: get_current_user_id();
        if ( ! Capabilities::can_read_user( $user_id ) ) {
            return new WP_Error( 'rest_forbidden', __( 'You cannot see this work log.', 'worklog' ), [ 'status' => rest_authorization_required_code() ] );
        }
        return true;
    }

    public function can_write( $request = null ) {
        $target = $request instanceof WP_REST_Request && $request['user_id'] ? (int) $request['user_id'] : get_current_user_id();

        // Adding for someone else: admins only.
        if ( $target !== get_current_user_id() ) {
            if ( ! Capabilities::can_edit_all() ) {
                return new WP_Error( 'rest_forbidden', __( 'You can only add work to your own log.', 'worklog' ), [ 'status' => 403 ] );
            }
            if ( ! get_userdata( $target ) ) {
                return new WP_Error( 'worklog_invalid_user', __( 'That user does not exist.', 'worklog' ), [ 'status' => 400 ] );
            }
            return true;
        }

        if ( ! Capabilities::can_log() && ! Capabilities::can_edit_all() ) {
            return new WP_Error( 'rest_forbidden', __( 'You cannot add work log entries.', 'worklog' ), [ 'status' => rest_authorization_required_code() ] );
        }
        return true;
    }

    /** Edit / delete: the owner of the entry (inside "Editable days"), or an admin. */
    public function can_change( WP_REST_Request $request ) {
        $entry = EntryRepository::instance()->get( (int) $request['id'] );
        if ( ! $entry ) {
            return new WP_Error( 'worklog_not_found', __( 'Entry not found.', 'worklog' ), [ 'status' => 404 ] );
        }

        // Admins: any entry, any day.
        if ( Capabilities::can_edit_all() ) {
            return true;
        }

        $allowed = $this->can_write();
        if ( is_wp_error( $allowed ) ) {
            return $allowed;
        }

        if ( EntryValidator::is_locked( $entry['date'] ) ) {
            return new WP_Error( 'worklog_day_locked', EntryValidator::locked_message(), [ 'status' => 403 ] );
        }

        $can = $entry['user_id'] === get_current_user_id();
        if ( ! apply_filters( 'worklog_can_change_entry', $can, $entry, get_current_user_id() ) ) {
            return new WP_Error( 'rest_forbidden', __( 'You can only change your own entries.', 'worklog' ), [ 'status' => 403 ] );
        }
        return true;
    }

    /* ------------------------------------------------------------------
     * Callbacks
     * ------------------------------------------------------------------ */

    public function get_items( WP_REST_Request $request ) {
        $range = Routes::check_range( $request['after'], $request['before'] );
        if ( is_wp_error( $range ) ) {
            return $range;
        }

        $user_id = $request['user_id'] ?: get_current_user_id();
        $entries = EntryRepository::instance()->for_range( $user_id, $request['after'], $request['before'] );

        return rest_ensure_response( $entries );
    }

    public function create_item( WP_REST_Request $request ) {
        $user_id = $request['user_id'] ? (int) $request['user_id'] : get_current_user_id();
        $data    = EntryValidator::validate( $request->get_params(), $user_id, 0, Capabilities::can_edit_all() );
        if ( is_wp_error( $data ) ) {
            return $data;
        }

        $entry = EntryRepository::instance()->create( $data );
        if ( ! $entry ) {
            return new WP_Error( 'worklog_db_error', __( 'The entry could not be saved.', 'worklog' ), [ 'status' => 500 ] );
        }

        $response = rest_ensure_response( $entry );
        $response->set_status( 201 );
        return $response;
    }

    public function update_item( WP_REST_Request $request ) {
        $repo     = EntryRepository::instance();
        $existing = $repo->get( (int) $request['id'] );

        // The date never changes on edit.
        $params         = $request->get_params();
        $params['date'] = $existing['date'];

        $data = EntryValidator::validate( $params, $existing['user_id'], $existing['id'], Capabilities::can_edit_all() );
        if ( is_wp_error( $data ) ) {
            return $data;
        }

        $entry = $repo->update( $existing['id'], $data );
        if ( ! $entry ) {
            return new WP_Error( 'worklog_db_error', __( 'The entry could not be saved.', 'worklog' ), [ 'status' => 500 ] );
        }
        return rest_ensure_response( $entry );
    }

    public function delete_item( WP_REST_Request $request ) {
        if ( ! EntryRepository::instance()->delete( (int) $request['id'] ) ) {
            return new WP_Error( 'worklog_db_error', __( 'The entry could not be deleted.', 'worklog' ), [ 'status' => 500 ] );
        }
        return rest_ensure_response( [ 'deleted' => true, 'id' => (int) $request['id'] ] );
    }
}
