<?php
namespace ForaziTech\WorkLog\Rest;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

use ForaziTech\WorkLog\Capabilities;
use ForaziTech\WorkLog\Entries\EntryRepository;
use WP_Error;
use WP_REST_Request;
use WP_REST_Server;

/**
 * GET /worklog/v1/people?after=Y-m-d&before=Y-m-d
 *
 * The people list of the "All work logs" screen: every user (filter
 * `worklog_people_query_args`) with their total hours in the range.
 * Needs `worklog_view_all`.
 *
 * Response: [ { id, name, meta, avatar, hours }, … ] sorted by name.
 * avatar = get_avatar_url() (the theme's uploaded photo or Gravatar).
 */
class PeopleController {

    public function register_routes() {
        register_rest_route(
            Routes::REST_NAMESPACE,
            '/people',
            [
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => [ $this, 'get_items' ],
                'permission_callback' => [ $this, 'can_view_all' ],
                'args'                => Routes::range_args(),
            ]
        );
    }

    public function can_view_all() {
        if ( ! Capabilities::can_view_all() ) {
            return new WP_Error( 'rest_forbidden', __( 'You cannot see other users\' work logs.', 'worklog' ), [ 'status' => rest_authorization_required_code() ] );
        }
        return true;
    }

    public function get_items( WP_REST_Request $request ) {
        $range = Routes::check_range( $request['after'], $request['before'] );
        if ( is_wp_error( $range ) ) {
            return $range;
        }

        /**
         * Which users appear in the people list.
         *
         * @param array $args get_users() arguments.
         */
        $args  = apply_filters(
            'worklog_people_query_args',
            [
                'orderby' => 'display_name',
                'order'   => 'ASC',
                'fields'  => 'all',
                'number'  => 500,
            ]
        );
        $users  = get_users( $args );
        $totals = EntryRepository::instance()->totals_by_user( $request['after'], $request['before'] );

        $people = [];
        foreach ( $users as $user ) {
            $people[] = [
                'id'    => (int) $user->ID,
                'name'  => $user->display_name,
                'meta'   => $this->meta_line( $user ),
                'avatar' => $this->avatar( $user ),
                'hours' => isset( $totals[ $user->ID ] ) ? round( $totals[ $user->ID ], 2 ) : 0,
            ];
        }

        return rest_ensure_response( $people );
    }

    /**
     * Photo URL. Uses get_avatar_url(), so a theme / plugin photo
     * (filter get_avatar_url) wins. Gravatar answers 404 when the user has
     * none, and the screen shows the initials instead.
     */
    private function avatar( \WP_User $user ) {
        $url = get_avatar_url( $user->ID, [ 'size' => 96, 'default' => '404' ] );
        return $url ? esc_url_raw( $url ) : '';
    }

    /**
     * Small line under the name: the user's role (filter `worklog_person_meta`,
     * e.g. to show a team instead).
     */
    private function meta_line( \WP_User $user ) {
        $role_names = wp_roles()->get_names();
        $role       = $user->roles ? reset( $user->roles ) : '';
        $label      = isset( $role_names[ $role ] ) ? translate_user_role( $role_names[ $role ] ) : '';

        return (string) apply_filters( 'worklog_person_meta', $label, $user );
    }
}
