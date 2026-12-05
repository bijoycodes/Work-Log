<?php
namespace ForaziTech\WorkLog\Elementor;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

use ForaziTech\WorkLog\Traits\Singleton;

/**
 * Elementor widgets (only when Elementor is active):
 *
 *   worklog-my-log    "My Work Log"   = [worklog_my_log]
 *   worklog-all-logs  "All Work Logs" = [worklog_all_logs]
 *
 * Both are in the "Work Log" category of the Elementor panel.
 */
class Elementor {
    use Singleton;

    const CATEGORY = 'worklog';

    public function __construct() {
        add_action( 'elementor/elements/categories_registered', [ $this, 'register_category' ] );
        add_action( 'elementor/widgets/register', [ $this, 'register_widgets' ] );
    }

    /** @param \Elementor\Elements_Manager $manager */
    public function register_category( $manager ) {
        $manager->add_category(
            self::CATEGORY,
            [
                'title' => __( 'Work Log', 'worklog' ),
                'icon'  => 'eicon-clock-o',
            ]
        );
    }

    /** @param \Elementor\Widgets_Manager $manager */
    public function register_widgets( $manager ) {
        if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
            return;
        }
        $manager->register( new Widgets\MyLogWidget() );
        $manager->register( new Widgets\AllLogsWidget() );
    }
}
