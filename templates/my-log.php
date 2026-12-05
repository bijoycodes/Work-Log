<?php
/**
 * [worklog_my_log] — the logged-in user's work log.
 *
 * Override in a theme: {theme}/worklog/my-log.php
 * JS: assets/js/my-log.js finds the data-ref="…" elements, keep them.
 */

use ForaziTech\WorkLog\Icons;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

$wl_id = wp_unique_id( 'wl-my-log-' );
?>
<div class="wl-app" data-wl="my-log" data-view="list" id="<?php echo esc_attr( $wl_id ); ?>">

    <div class="wl-head">
        <div>
            <h2 class="wl-head__title"><?php esc_html_e( 'My Work Log', 'worklog' ); ?></h2>
            <p class="wl-head__subtitle"><?php esc_html_e( 'Add what you worked on and how many hours. Give a start and end time and the hours are worked out for you.', 'worklog' ); ?></p>
        </div>

        <div class="wl-tabs" role="radiogroup" aria-label="<?php esc_attr_e( 'View', 'worklog' ); ?>">
            <label class="wl-tabs__item"><input type="radio" name="<?php echo esc_attr( $wl_id ); ?>-view" value="list" data-view-switch checked><?php echo Icons::get( 'list' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'List', 'worklog' ); ?></label>
            <label class="wl-tabs__item"><input type="radio" name="<?php echo esc_attr( $wl_id ); ?>-view" value="calendar" data-view-switch><?php echo Icons::get( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Calendar', 'worklog' ); ?></label>
        </div>
    </div>

    <!-- List view: one day -->
    <section class="wl-view" data-view="list">
        <div class="wl-card">
            <div class="wl-card__header">
                <div>
                    <div class="wl-card__title" data-ref="dayTitle"><?php esc_html_e( 'Today', 'worklog' ); ?></div>
                    <div class="wl-card__subtitle" data-ref="daySubtitle"></div>
                </div>
                <div class="wl-head__tools">
                    <button type="button" class="wl-btn wl-btn--secondary" data-ref="todayBtn" hidden><?php esc_html_e( 'Go to today', 'worklog' ); ?></button>
                    <div class="wl-daynav">
                        <button type="button" class="wl-btn wl-btn--icon" data-ref="prevDay" aria-label="<?php esc_attr_e( 'Previous day', 'worklog' ); ?>"><?php echo Icons::get( 'left' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
                        <span class="wl-daynav__label"><?php echo Icons::get( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <span data-ref="dayLabel"></span></span>
                        <button type="button" class="wl-btn wl-btn--icon" data-ref="nextDay" aria-label="<?php esc_attr_e( 'Next day', 'worklog' ); ?>"><?php echo Icons::get( 'right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
                    </div>
                </div>
            </div>

            <p class="wl-locked" data-ref="locked" hidden><?php echo esc_html( \ForaziTech\WorkLog\Entries\EntryValidator::locked_message() ); ?></p>

            <form class="wl-add" data-ref="form" novalidate>
                <div class="wl-field">
                    <label class="wl-label" for="<?php echo esc_attr( $wl_id ); ?>-task"><?php esc_html_e( 'Task name', 'worklog' ); ?> <em>*</em></label>
                    <input class="wl-input" id="<?php echo esc_attr( $wl_id ); ?>-task" data-ref="task" type="text" maxlength="255" placeholder="<?php esc_attr_e( 'What did you work on?', 'worklog' ); ?>" autocomplete="off">
                </div>
                <div class="wl-field">
                    <label class="wl-label" for="<?php echo esc_attr( $wl_id ); ?>-start"><?php esc_html_e( 'Start', 'worklog' ); ?> <span><?php esc_html_e( 'optional', 'worklog' ); ?></span></label>
                    <input class="wl-input" id="<?php echo esc_attr( $wl_id ); ?>-start" data-ref="start" type="time" placeholder="--:--">
                </div>
                <div class="wl-field">
                    <label class="wl-label" for="<?php echo esc_attr( $wl_id ); ?>-end"><?php esc_html_e( 'End', 'worklog' ); ?> <span><?php esc_html_e( 'optional', 'worklog' ); ?></span></label>
                    <input class="wl-input" id="<?php echo esc_attr( $wl_id ); ?>-end" data-ref="end" type="time" placeholder="--:--">
                </div>
                <div class="wl-field">
                    <label class="wl-label" for="<?php echo esc_attr( $wl_id ); ?>-hours"><?php esc_html_e( 'Hours', 'worklog' ); ?> <em>*</em> <span class="wl-auto" data-ref="hoursAuto" hidden><?php esc_html_e( 'auto', 'worklog' ); ?></span></label>
                    <input class="wl-input" id="<?php echo esc_attr( $wl_id ); ?>-hours" data-ref="hours" type="number" min="0.25" max="24" step="0.25" placeholder="<?php esc_attr_e( 'e.g. 1.5', 'worklog' ); ?>">
                </div>
                <div class="wl-add__buttons">
                    <button type="button" class="wl-btn wl-btn--secondary" data-ref="cancel" hidden><?php esc_html_e( 'Cancel', 'worklog' ); ?></button>
                    <button type="submit" class="wl-btn wl-btn--primary" data-ref="submit"><?php echo Icons::get( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <span><?php esc_html_e( 'Add', 'worklog' ); ?></span></button>
                </div>
                <p class="wl-error" data-ref="error" role="alert" hidden></p>
            </form>

            <table class="wl-table" data-ref="table" hidden>
                <thead>
                    <tr>
                        <th class="wl-idx">#</th>
                        <th><?php esc_html_e( 'Task', 'worklog' ); ?></th>
                        <th><?php esc_html_e( 'Time', 'worklog' ); ?></th>
                        <th class="wl-num"><?php esc_html_e( 'Hours', 'worklog' ); ?></th>
                        <th class="wl-actions"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'worklog' ); ?></span></th>
                    </tr>
                </thead>
                <tbody data-ref="rows"></tbody>
                <tfoot>
                    <tr><td class="wl-idx"></td><td><?php esc_html_e( 'Total', 'worklog' ); ?></td><td></td><td class="wl-num" data-ref="total"></td><td></td></tr>
                </tfoot>
            </table>

            <div class="wl-empty" data-ref="empty" hidden>
                <svg viewBox="0 0 120 100" fill="none" aria-hidden="true"><rect x="18" y="14" width="84" height="74" rx="10" fill="#EFF3E7" stroke="#E4E9DC" stroke-width="2"/><rect x="32" y="32" width="40" height="6" rx="3" fill="#539420" opacity=".5"/><rect x="32" y="46" width="56" height="6" rx="3" fill="#E4E9DC"/><rect x="32" y="60" width="48" height="6" rx="3" fill="#E4E9DC"/></svg>
                <div class="wl-empty__title"><?php esc_html_e( 'No work added for this day', 'worklog' ); ?></div>
                <p class="wl-empty__text" data-ref="emptyText"><?php esc_html_e( 'Type a task name and hours above, then press Add.', 'worklog' ); ?></p>
            </div>
        </div>
    </section>

    <!-- Calendar view: Month / Week / Custom range -->
    <section class="wl-view" data-view="calendar">
        <div class="wl-toolbar">
            <div>
                <div class="wl-card__title" data-ref="monthTitle"></div>
                <div class="wl-card__subtitle" data-ref="monthSubtitle"></div>
            </div>
            <?php include __DIR__ . '/parts/range.php'; ?>
        </div>

        <div class="wl-calendars" data-ref="calendar"></div>

        <?php include __DIR__ . '/parts/legend.php'; ?>
    </section>
</div>
