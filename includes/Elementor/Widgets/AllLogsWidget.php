<?php
namespace ForaziTech\WorkLog\Elementor\Widgets;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

/**
 * "All Work Logs" widget — same as [worklog_all_logs] (needs worklog_view_all).
 */
class AllLogsWidget extends BaseWidget {

    public function get_name() {
        return 'worklog-all-logs';
    }

    public function get_title() {
        return __( 'All Work Logs', 'worklog' );
    }

    public function get_icon() {
        return 'eicon-person';
    }

    protected function screen() {
        return 'all-logs';
    }
}
