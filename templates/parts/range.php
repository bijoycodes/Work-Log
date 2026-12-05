<?php
/**
 * Period filter: [ Month ▾ ]  ‹ [ 2026-12-01 to 2026-12-31 ] ›
 * Used by my-log.php and all-logs.php. JS: WorkLog.createRangePicker().
 *
 * @var bool $wl_day Add the "Day" option and select it (All Work Logs).
 */

use ForaziTech\WorkLog\Icons;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );
?>
<div class="wl-range" data-ref="range">
    <select class="wl-select" data-range="mode" aria-label="<?php esc_attr_e( 'Period', 'worklog' ); ?>">
        <?php if ( ! empty( $wl_day ) ) : ?>
            <option value="day" selected><?php esc_html_e( 'Day', 'worklog' ); ?></option>
        <?php endif; ?>
        <option value="month" <?php selected( empty( $wl_day ) ); ?>><?php esc_html_e( 'Month', 'worklog' ); ?></option>
        <option value="week"><?php esc_html_e( 'Week', 'worklog' ); ?></option>
        <option value="custom"><?php esc_html_e( 'Custom', 'worklog' ); ?></option>
    </select>
    <div class="wl-range__nav">
        <button type="button" class="wl-btn wl-btn--icon" data-range="prev" aria-label="<?php esc_attr_e( 'Previous', 'worklog' ); ?>"><?php echo Icons::get( 'left' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
        <input type="text" class="wl-input wl-daterange" data-range="input" readonly data-locked="true" placeholder="<?php esc_attr_e( 'Select date range', 'worklog' ); ?>" aria-label="<?php esc_attr_e( 'Date range', 'worklog' ); ?>">
        <button type="button" class="wl-btn wl-btn--icon" data-range="next" aria-label="<?php esc_attr_e( 'Next', 'worklog' ); ?>"><?php echo Icons::get( 'right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
    </div>
</div>
