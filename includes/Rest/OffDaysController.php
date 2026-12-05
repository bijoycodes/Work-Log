<?php
namespace ForaziTech\WorkLog\Rest;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

use ForaziTech\WorkLog\Capabilities;
use ForaziTech\WorkLog\Integrations\AttendTech;
use WP_Error;
use WP_REST_Request;
use WP_REST_Server;

/**
 * GET /worklog/v1/off-days?user_id=&after=Y-m-d&before=Y-m-d
 *
 * Days off of a user: { "2026-12-04": "weekend", "2026-12-16": "holiday" }.
 * Comes from the Attend Tech plugin. Without Attend Tech the answer is {}
 * (no weekends are shown, nothing breaks).
 */
class OffDaysController {

    public function register_routes() {
        register_rest_route(
            Routes::REST_NAMESPACE,
            '/off-days',
            [
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => [ $this, 'get_items' ],
                'permission_callback' => [ $this, 'can_read' ],
                'args'                => array_merge(
                    Routes::range_args(),
                    [
                        'user_id' => [
                            'type'              => 'integer',
                            'sanitize_callback' => 'absint',
                        ],
                    ]
                ),
            ]
        );
    }

    public function can_read( WP_REST_Request $request ) {
        $user_id = $request['user_id'] ?: get_current_user_id();
        if ( ! Capabilities::can_read_user( $user_id ) ) {
            return new WP_Error( 'rest_forbidden', __( 'You cannot see this work log.', 'worklog' ), [ 'status' => rest_authorization_required_code() ] );
        }
        return true;
    }

    public function get_items( WP_REST_Request $request ) {
        $range = Routes::check_range( $request['after'], $request['before'] );
        if ( is_wp_error( $range ) ) {
            return $range;
        }

        $user_id = $request['user_id'] ?: get_current_user_id();
        $days    = AttendTech::instance()->off_days( $user_id, $request['after'], $request['before'] );

        // Always a JSON object, also when empty.
        return rest_ensure_response( (object) $days );
    }
}
