<?php
/**
 * Calendar legend. Weekend / Holiday are shown only when Attend Tech is active
 * (without it no day is marked as off).
 *
 * @var string $wl_hint Last line (what hover / click does).
 */

use ForaziTech\WorkLog\Integrations\AttendTech;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

$wl_target = \ForaziTech\WorkLog\Admin\Settings::daily_target();
$wl_hours  = rtrim( rtrim( number_format_i18n( $wl_target, 2 ), '0' ), '.,' );
?>
<div class="wl-legend">
    <?php /* translators: %s: daily target hours, e.g. 8 */ ?>
    <span><i style="background:var(--wl-status-success-bg)"></i><?php echo esc_html( sprintf( __( '%s h or more', 'worklog' ), $wl_hours ) ); ?></span>
    <?php /* translators: %s: daily target hours, e.g. 8 */ ?>
    <span><i style="background:var(--wl-status-warning-bg)"></i><?php echo esc_html( sprintf( __( 'Less than %s h', 'worklog' ), $wl_hours ) ); ?></span>
    <span><i style="background:var(--wl-status-danger-bg)"></i><?php esc_html_e( 'Not logged', 'worklog' ); ?></span>
    <?php if ( AttendTech::instance()->is_active() ) : ?>
        <span><i style="background:var(--wl-status-neutral-bg)"></i><?php esc_html_e( 'Weekend', 'worklog' ); ?></span>
        <span><i style="background:var(--wl-status-blue-bg)"></i><?php esc_html_e( 'Holiday', 'worklog' ); ?></span>
    <?php endif; ?>
    <span><?php echo esc_html( isset( $wl_hint ) ? $wl_hint : __( 'Hover a day to see its tasks · click to open it', 'worklog' ) ); ?></span>
</div>
