<?php
namespace ForaziTech\WorkLog\Integrations;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

use ForaziTech\WorkLog\Traits\{Singleton, Log};

/**
 * Weekends and holidays from the Attend Tech plugin.
 *
 * Work Log has no schedule of its own. When Attend Tech is active, a day is
 * shown as "weekend" / "holiday" exactly as Attend Tech sees it for that user:
 *
 *   1. Days Attend Tech already built: {prefix}attend_tech_daily.status
 *      ('weekend' or 'holiday') for the user.
 *   2. Other days (not built yet, e.g. the user has no device ID):
 *      HolidayRepository::for_user_on()  → holiday
 *      ScheduleRepository::for_user_on() → weekend (schedule + duty roster)
 *
 * Without Attend Tech — or if any of its classes / methods / tables are
 * missing or throw — the result is an empty array: no weekends are shown
 * and nothing breaks.
 *
 * Filter `worklog_off_days` can change / add days from any other source.
 */
class AttendTech {
    use Singleton, Log;

    const SCHEDULES = '\ForaziTech\AttendTech\Schedules\ScheduleRepository';
    const HOLIDAYS  = '\ForaziTech\AttendTech\Holidays\HolidayRepository';

    /** Most days looked up one by one (step 2) in one request. */
    const MAX_LOOKUPS = 400;

    /** Is Attend Tech loaded with the parts we use? */
    public function is_installed() {
        return class_exists( ltrim( self::SCHEDULES, '\\' ) )
            && method_exists( ltrim( self::SCHEDULES, '\\' ), 'instance' )
            && method_exists( ltrim( self::SCHEDULES, '\\' ), 'for_user_on' );
    }

    /** Use it? Installed and switched on in Work Log → Settings. */
    public function is_active() {
        $active = $this->is_installed() && (bool) \ForaziTech\WorkLog\Admin\Settings::get( 'attend_tech' );

        return (bool) apply_filters( 'worklog_attend_tech_active', $active );
    }

    /**
     * @param int    $user_id
     * @param string $start   Y-m-d
     * @param string $end     Y-m-d
     * @return array [ 'Y-m-d' => 'weekend'|'holiday' ]
     */
    public function off_days( $user_id, $start, $end ) {
        $days = [];

        if ( $this->is_active() ) {
            try {
                $days = $this->from_daily_table( $user_id, $start, $end );
                $days = $this->from_repositories( $user_id, $start, $end, $days );
            } catch ( \Throwable $e ) {
                self::log( 'Attend Tech lookup failed: ' . $e->getMessage() );
                $days = [];
            }
        }

        /**
         * Change the days off of a user.
         *
         * @param array  $days    [ 'Y-m-d' => 'weekend'|'holiday' ]
         * @param int    $user_id
         * @param string $start
         * @param string $end
         */
        return (array) apply_filters( 'worklog_off_days', $days, (int) $user_id, $start, $end );
    }

    /**
     * Step 1: rows Attend Tech already wrote. Also remembers which days
     * have a row (any status), so step 2 skips them.
     */
    private function from_daily_table( $user_id, $start, $end ) {
        global $wpdb;
        $table = $wpdb->prefix . 'attend_tech_daily';

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) !== $table ) {
            return [];
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is not user input.
                "SELECT work_date, status FROM {$table} WHERE user_id = %d AND work_date BETWEEN %s AND %s",
                $user_id,
                $start,
                $end
            ),
            ARRAY_A
        );

        $days = [];
        foreach ( $rows ?: [] as $row ) {
            // '' = built by Attend Tech but a work day → don't look it up again.
            $days[ $row['work_date'] ] = in_array( $row['status'], [ 'weekend', 'holiday' ], true ) ? $row['status'] : '';
        }
        return $days;
    }

    /**
     * Step 2: days without a daily row → ask the schedule / holiday repositories.
     */
    private function from_repositories( $user_id, $start, $end, array $known ) {
        $schedules = call_user_func( [ ltrim( self::SCHEDULES, '\\' ), 'instance' ] );
        $holidays  = class_exists( ltrim( self::HOLIDAYS, '\\' ) ) && method_exists( ltrim( self::HOLIDAYS, '\\' ), 'for_user_on' )
            ? call_user_func( [ ltrim( self::HOLIDAYS, '\\' ), 'instance' ] )
            : null;

        $date    = $start;
        $lookups = 0;
        while ( $date <= $end && $lookups < self::MAX_LOOKUPS ) {
            if ( ! array_key_exists( $date, $known ) ) {
                $lookups++;

                if ( $holidays && $holidays->for_user_on( $user_id, $date ) ) {
                    $known[ $date ] = 'holiday';
                } else {
                    $plan           = $schedules->for_user_on( $user_id, $date );
                    $known[ $date ] = is_array( $plan ) && ! empty( $plan['weekend'] ) ? 'weekend' : '';
                }
            }
            $date = gmdate( 'Y-m-d', strtotime( $date . ' +1 day' ) );
        }

        // Keep only the days off.
        return array_filter( $known );
    }
}
