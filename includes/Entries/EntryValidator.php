<?php
namespace ForaziTech\WorkLog\Entries;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

use WP_Error;

/**
 * Checks and cleans an entry before it is saved. The browser checks the same
 * rules, but only this class is trusted.
 *
 *   task   required, max 255 characters
 *   date   Y-m-d, not in the future (site timezone)
 *   start  optional "HH:MM"
 *   end    optional "HH:MM"
 *   hours  > 0 and <= 24. When start AND end are given, hours = end − start
 *          (the sent hours value is ignored) and end must be after start.
 *   day    all entries of the user on that day together <= 24 hours
 *   locked older than Settings → "Editable days" can't be changed
 */
class EntryValidator {

    const MAX_DAY_HOURS = 24;
    const MAX_TASK      = 255;

    /**
     * @param array    $input      Raw values: task, date, hours, start, end.
     * @param int      $user_id    Owner of the entry.
     * @param int      $exclude_id Entry being edited (left out of the day total).
     * @param bool     $ignore_lock Skip the "Editable days" lock (admins).
     * @return array|WP_Error Clean data, or the first error.
     */
    public static function validate( array $input, $user_id, $exclude_id = 0, $ignore_lock = false ) {
        $task  = isset( $input['task'] ) ? trim( sanitize_text_field( (string) $input['task'] ) ) : '';
        $date  = isset( $input['date'] ) ? sanitize_text_field( $input['date'] ) : '';
        $start = isset( $input['start'] ) ? sanitize_text_field( $input['start'] ) : '';
        $end   = isset( $input['end'] ) ? sanitize_text_field( $input['end'] ) : '';
        $hours = isset( $input['hours'] ) ? (float) $input['hours'] : 0;

        if ( $task === '' ) {
            return self::error( 'worklog_task_required', __( 'Please write a task name.', 'worklog' ) );
        }
        if ( mb_strlen( $task ) > self::MAX_TASK ) {
            /* translators: %d: maximum number of characters */
            return self::error( 'worklog_task_too_long', sprintf( __( 'The task name can be at most %d characters.', 'worklog' ), self::MAX_TASK ) );
        }

        if ( ! self::is_date( $date ) ) {
            return self::error( 'worklog_invalid_date', __( 'The date is not valid.', 'worklog' ) );
        }
        if ( $date > wp_date( 'Y-m-d' ) ) {
            return self::error( 'worklog_future_date', __( 'You cannot log work for a future day.', 'worklog' ) );
        }

        if ( ! $ignore_lock && self::is_locked( $date ) ) {
            return self::error( 'worklog_day_locked', self::locked_message() );
        }

        if ( ( $start !== '' && ! self::is_time( $start ) ) || ( $end !== '' && ! self::is_time( $end ) ) ) {
            return self::error( 'worklog_invalid_time', __( 'Times must look like 09:30.', 'worklog' ) );
        }

        // Both times given → hours come from the times.
        if ( $start !== '' && $end !== '' ) {
            $hours = self::hours_between( $start, $end );
            if ( $hours === null ) {
                return self::error( 'worklog_end_before_start', __( 'End time must be after the start time.', 'worklog' ) );
            }
        }

        $hours = round( $hours, 2 );
        if ( $hours <= 0 || $hours > self::MAX_DAY_HOURS ) {
            return self::error( 'worklog_invalid_hours', __( 'Hours must be more than 0 and at most 24.', 'worklog' ) );
        }

        $other = EntryRepository::instance()->day_total( $user_id, $date, $exclude_id );
        if ( $other + $hours > self::MAX_DAY_HOURS ) {
            return self::error(
                'worklog_day_full',
                /* translators: %s: hours already logged that day */
                sprintf( __( 'This day already has %s h. A day cannot be more than 24 h.', 'worklog' ), round( $other, 2 ) )
            );
        }

        return [
            'user_id' => (int) $user_id,
            'date'    => $date,
            'task'    => $task,
            'hours'   => $hours,
            'start'   => $start,
            'end'     => $end,
        ];
    }

    /** "09:00", "11:30" → 2.5; null when end is not after start. */
    public static function hours_between( $start, $end ) {
        list( $sh, $sm ) = array_map( 'intval', explode( ':', $start ) );
        list( $eh, $em ) = array_map( 'intval', explode( ':', $end ) );
        $minutes         = ( $eh * 60 + $em ) - ( $sh * 60 + $sm );
        return $minutes > 0 ? round( $minutes / 60, 2 ) : null;
    }

    public static function is_date( $value ) {
        if ( ! is_string( $value ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
            return false;
        }
        list( $y, $m, $d ) = array_map( 'intval', explode( '-', $value ) );
        return checkdate( $m, $d, $y );
    }

    public static function is_time( $value ) {
        return is_string( $value ) && (bool) preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $value );
    }

    /** Is this day older than Settings → "Editable days" allows? */
    public static function is_locked( $date ) {
        $from = \ForaziTech\WorkLog\Admin\Settings::earliest_editable_day();
        return $from !== '' && $date < $from;
    }

    public static function locked_message() {
        /* translators: %d: number of days */
        return sprintf( __( 'This day is locked. Work can only be changed for the last %d days.', 'worklog' ), (int) \ForaziTech\WorkLog\Admin\Settings::get( 'days_back' ) );
    }

    private static function error( $code, $message ) {
        return new WP_Error( $code, $message, [ 'status' => 400 ] );
    }
}
