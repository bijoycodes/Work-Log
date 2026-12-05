<?php
namespace ForaziTech\WorkLog\Elementor\Widgets;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

use Elementor\Widget_Base;
use ForaziTech\WorkLog\Assets;
use ForaziTech\WorkLog\Elementor\Elementor;
use ForaziTech\WorkLog\Shortcode\Shortcodes;

/**
 * Shared parts of the two widgets. No controls: render() goes through
 * Shortcodes::render(), so the widget shows exactly what the shortcode shows.
 */
abstract class BaseWidget extends Widget_Base {

    /** 'my-log' | 'all-logs' */
    abstract protected function screen();

    public function get_categories() {
        return [ Elementor::CATEGORY ];
    }

    public function get_keywords() {
        return [ 'work', 'log', 'worklog', 'hours', 'time', 'task', 'timesheet' ];
    }

    public function get_style_depends() {
        Assets::instance()->register();
        return [ 'worklog' ];
    }

    public function get_script_depends() {
        Assets::instance()->register();
        return [ $this->screen() === 'all-logs' ? 'worklog-all-logs' : 'worklog-my-log' ];
    }

    /** No settings: the widget shows the ready-made screen. */
    protected function register_controls() {}

    protected function render() {
        // phpcs:ignore WordPress.Security.EscapeOutput -- the templates escape their output.
        echo Shortcodes::render( $this->screen() );
    }
}
