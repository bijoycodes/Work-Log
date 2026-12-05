<?php
namespace ForaziTech\WorkLog\Rest;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

use ForaziTech\WorkLog\Traits\Singleton;

/**
 * Registers the REST API: /wp-json/worklog/v1/…
 *
 *   GET    /entries          entries of a user in a date range
 *   POST   /entries          add an entry (current user)
 *   PATCH  /entries/{id}     edit own entry
 *   DELETE /entries/{id}     delete own entry
 *   GET    /people           users + their hours in a range (view-all only)
 *   GET    /off-days         weekends / holidays from Attend Tech (empty without it)
 *
 * See docs/rest-api.md.
 */
class Routes {
    use Singleton;

    const REST_NAMESPACE = 'worklog/v1';

    public function __construct() {
        add_action( 'rest_api_init', [ $this, 'register' ] );
    }

    public function register() {
        ( new EntriesController() )->register_routes();
        ( new PeopleController() )->register_routes();
        ( new OffDaysController() )->register_routes();
    }

    /**
     * Shared args for ?after=Y-m-d&before=Y-m-d (both required, max 400 days).
     */
    public static function range_args() {
        return [
            'after'  => [
                'description'       => __( 'First day (Y-m-d).', 'worklog' ),
                'type'              => 'string',
                'required'          => true,
                'validate_callback' => [ __CLASS__, 'validate_date' ],
            ],
            'before' => [
                'description'       => __( 'Last day (Y-m-d), inclusive.', 'worklog' ),
                'type'              => 'string',
                'required'          => true,
                'validate_callback' => [ __CLASS__, 'validate_date' ],
            ],
        ];
    }

    public static function validate_date( $value ) {
        return \ForaziTech\WorkLog\Entries\EntryValidator::is_date( $value );
    }

    /**
     * Check after <= before and the range is not too long.
     *
     * @return true|\WP_Error
     */
    public static function check_range( $after, $before ) {
        if ( $after > $before ) {
            return new \WP_Error( 'worklog_invalid_range', __( 'The start date must be before the end date.', 'worklog' ), [ 'status' => 400 ] );
        }
        $days = ( strtotime( $before ) - strtotime( $after ) ) / DAY_IN_SECONDS;
        if ( $days > 400 ) {
            return new \WP_Error( 'worklog_range_too_long', __( 'Please pick a range of at most 400 days.', 'worklog' ), [ 'status' => 400 ] );
        }
        return true;
    }
}
