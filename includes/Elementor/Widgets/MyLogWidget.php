<?php
namespace ForaziTech\WorkLog\Elementor\Widgets;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

/**
 * "My Work Log" widget — same as [worklog_my_log].
 */
class MyLogWidget extends BaseWidget {

    public function get_name() {
        return 'worklog-my-log';
    }

    public function get_title() {
        return __( 'My Work Log', 'worklog' );
    }

    public function get_icon() {
        return 'eicon-time-line';
    }

    protected function screen() {
        return 'my-log';
    }
}
