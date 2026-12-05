<?php
namespace ForaziTech\WorkLog\Entries;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

use ForaziTech\WorkLog\Traits\{Singleton, Log};

/**
 * Reads and writes {prefix}worklog_entries. All queries are prepared.
 *
 * An entry (as returned by every method here and by the REST API):
 *   [ 'id' => 17, 'user_id' => 1, 'date' => '2026-12-05', 'task' => 'Fix login',
 *     'hours' => 2.5, 'start' => '09:00', 'end' => '11:30' ]   // start / end: '' when not given
 */
class EntryRepository {
    use Singleton, Log;

    public static function table() {
        global $wpdb;
        return $wpdb->prefix . 'worklog_entries';
    }

    /**
     * Entries of one user between two dates (inclusive), oldest first.
     *
     * @param int    $user_id
     * @param string $start   Y-m-d
     * @param string $end     Y-m-d
     * @return array[]
     */
    public function for_range( $user_id, $start, $end ) {
        global $wpdb;
        $table = self::table();

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom table.
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is not user input.
                "SELECT * FROM {$table} WHERE user_id = %d AND work_date BETWEEN %s AND %s ORDER BY work_date ASC, start_time IS NULL, start_time ASC, id ASC",
                $user_id,
                $start,
                $end
            ),
            ARRAY_A
        );

        return array_map( [ $this, 'format' ], $rows ?: [] );
    }

    /**
     * Total hours per user between two dates: [ user_id => hours ].
     */
    public function totals_by_user( $start, $end ) {
        global $wpdb;
        $table = self::table();

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                "SELECT user_id, SUM(hours) AS hours FROM {$table} WHERE work_date BETWEEN %s AND %s GROUP BY user_id",
                $start,
                $end
            ),
            ARRAY_A
        );

        $totals = [];
        foreach ( $rows ?: [] as $row ) {
            $totals[ (int) $row['user_id'] ] = (float) $row['hours'];
        }
        return $totals;
    }

    /**
     * Hours already logged by a user on a day, optionally without one entry
     * (the one being edited).
     */
    public function day_total( $user_id, $date, $exclude_id = 0 ) {
        global $wpdb;
        $table = self::table();

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        return (float) $wpdb->get_var(
            $wpdb->prepare(
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                "SELECT COALESCE(SUM(hours), 0) FROM {$table} WHERE user_id = %d AND work_date = %s AND id <> %d",
                $user_id,
                $date,
                $exclude_id
            )
        );
    }

    /** One entry or null. */
    public function get( $id ) {
        global $wpdb;
        $table = self::table();

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $row = $wpdb->get_row(
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ),
            ARRAY_A
        );

        return $row ? $this->format( $row ) : null;
    }

    /**
     * @param array $data user_id, date, task, hours, start, end (already validated)
     * @return array|null The new entry.
     */
    public function create( array $data ) {
        global $wpdb;
        $now = current_time( 'mysql' );

        $row = [
            'user_id'    => (int) $data['user_id'],
            'work_date'  => $data['date'],
            'task'       => $data['task'],
            'hours'      => $data['hours'],
            'start_time' => $data['start'] !== '' ? $data['start'] . ':00' : null,
            'end_time'   => $data['end'] !== '' ? $data['end'] . ':00' : null,
            'created_at' => $now,
            'updated_at' => $now,
        ];
        $formats = [ '%d', '%s', '%s', '%f', '%s', '%s', '%s', '%s' ];

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $ok = $wpdb->insert( self::table(), $row, $formats );

        // Table missing (e.g. dropped by hand)? Create it and try once more.
        if ( ! $ok && \ForaziTech\WorkLog\Install\Installer::ensure_table() ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            $ok = $wpdb->insert( self::table(), $row, $formats );
        }

        if ( ! $ok ) {
            self::log( 'Insert failed: ' . $wpdb->last_error );
            return null;
        }

        $entry = $this->get( (int) $wpdb->insert_id );
        do_action( 'worklog_entry_created', $entry );
        return $entry;
    }

    /**
     * @param int   $id
     * @param array $data task, hours, start, end (already validated)
     * @return array|null The updated entry.
     */
    public function update( $id, array $data ) {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $ok = $wpdb->update(
            self::table(),
            [
                'task'       => $data['task'],
                'hours'      => $data['hours'],
                'start_time' => $data['start'] !== '' ? $data['start'] . ':00' : null,
                'end_time'   => $data['end'] !== '' ? $data['end'] . ':00' : null,
                'updated_at' => current_time( 'mysql' ),
            ],
            [ 'id' => (int) $id ],
            [ '%s', '%f', '%s', '%s', '%s' ],
            [ '%d' ]
        );

        if ( $ok === false ) {
            return null;
        }

        $entry = $this->get( $id );
        do_action( 'worklog_entry_updated', $entry );
        return $entry;
    }

    public function delete( $id ) {
        global $wpdb;
        $entry = $this->get( $id );

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $ok = (bool) $wpdb->delete( self::table(), [ 'id' => (int) $id ], [ '%d' ] );

        if ( $ok ) {
            do_action( 'worklog_entry_deleted', $entry );
        }
        return $ok;
    }

    /** Delete every entry of a user (when the user is deleted). */
    public function delete_for_user( $user_id ) {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $wpdb->delete( self::table(), [ 'user_id' => (int) $user_id ], [ '%d' ] );
    }

    /** DB row → entry array. */
    private function format( array $row ) {
        return [
            'id'      => (int) $row['id'],
            'user_id' => (int) $row['user_id'],
            'date'    => $row['work_date'],
            'task'    => $row['task'],
            'hours'   => round( (float) $row['hours'], 2 ),
            'start'   => $row['start_time'] ? substr( $row['start_time'], 0, 5 ) : '',
            'end'     => $row['end_time'] ? substr( $row['end_time'], 0, 5 ) : '',
        ];
    }
}
