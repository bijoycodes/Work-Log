<?php
/**
 * [worklog_all_logs] — everyone's work log (needs worklog_view_all).
 *
 * Override in a theme: {theme}/worklog/all-logs.php
 * JS: assets/js/all-logs.js finds the data-ref="…" elements, keep them.
 */

use ForaziTech\WorkLog\Icons;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );

$wl_id = wp_unique_id( 'wl-all-logs-' );
?>
<div class="wl-app" data-wl="all-logs" data-view="list" id="<?php echo esc_attr( $wl_id ); ?>">

    <div class="wl-head">
        <div>
            <h2 class="wl-head__title"><?php esc_html_e( 'All Work Logs', 'worklog' ); ?></h2>
            <p class="wl-head__subtitle"><?php esc_html_e( 'Pick a person to see their work history.', 'worklog' ); ?></p>
        </div>
    </div>

    <div class="wl-split">

        <!-- People (filled by JS) -->
        <aside class="wl-card wl-people">
            <div class="wl-people__search">
                <div class="wl-input-icon">
                    <?php echo Icons::get( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
                    <input class="wl-input" data-ref="search" type="search" placeholder="<?php esc_attr_e( 'Search people…', 'worklog' ); ?>" aria-label="<?php esc_attr_e( 'Search people', 'worklog' ); ?>">
                </div>
            </div>
            <div class="wl-people__title" data-ref="peopleTitle"><?php esc_html_e( 'Hours', 'worklog' ); ?></div>
            <ul class="wl-people__list" role="listbox" aria-label="<?php esc_attr_e( 'People', 'worklog' ); ?>" data-ref="people"></ul>
        </aside>

        <!-- Selected person -->
        <section class="wl-panel" data-ref="panel">
            <div class="wl-panel__head">
                <div class="wl-profile wl-profile--lg">
                    <span class="wl-profile__avatar" data-ref="avatar"></span>
                    <div><div class="wl-profile__name" data-ref="name"></div><div class="wl-profile__meta" data-ref="meta"></div></div>
                </div>
                <div class="wl-panel__tools">
                    <div class="wl-tabs" role="radiogroup" aria-label="<?php esc_attr_e( 'View', 'worklog' ); ?>">
                        <label class="wl-tabs__item"><input type="radio" name="<?php echo esc_attr( $wl_id ); ?>-view" value="list" data-view-switch checked><?php echo Icons::get( 'list' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'List', 'worklog' ); ?></label>
                        <label class="wl-tabs__item"><input type="radio" name="<?php echo esc_attr( $wl_id ); ?>-view" value="calendar" data-view-switch><?php echo Icons::get( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Calendar', 'worklog' ); ?></label>
                    </div>
                    <?php
                    $wl_day = true; // Day is the first choice here
                    include __DIR__ . '/parts/range.php';
                    ?>
                    <button type="button" class="wl-btn wl-btn--secondary" data-ref="export"><?php echo Icons::get( 'download' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Export CSV', 'worklog' ); ?></button>
                </div>
            </div>

            <?php if ( \ForaziTech\WorkLog\Capabilities::can_edit_all() ) : ?>
                <!-- Admins: add / edit anyone's work on any past day -->
                <div class="wl-card" data-ref="editor">
                    <div class="wl-card__header">
                        <div>
                            <div class="wl-card__title" data-ref="formTitle"><?php esc_html_e( 'Add work', 'worklog' ); ?></div>
                            <div class="wl-card__subtitle"><?php esc_html_e( 'As an admin you can add and edit work for anyone, on any past day.', 'worklog' ); ?></div>
                        </div>
                    </div>
                    <form class="wl-add wl-add--admin" data-ref="form" novalidate>
                        <div class="wl-field">
                            <label class="wl-label" for="<?php echo esc_attr( $wl_id ); ?>-date"><?php esc_html_e( 'Date', 'worklog' ); ?> <em>*</em></label>
                            <input class="wl-input" id="<?php echo esc_attr( $wl_id ); ?>-date" data-ref="date" type="date" max="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" value="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>">
                        </div>
                        <div class="wl-field">
                            <label class="wl-label" for="<?php echo esc_attr( $wl_id ); ?>-task"><?php esc_html_e( 'Task name', 'worklog' ); ?> <em>*</em></label>
                            <input class="wl-input" id="<?php echo esc_attr( $wl_id ); ?>-task" data-ref="task" type="text" maxlength="255" placeholder="<?php esc_attr_e( 'What did they work on?', 'worklog' ); ?>" autocomplete="off">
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
                </div>
            <?php endif; ?>

            <div class="wl-stats">
                <div class="wl-stat wl-stat--featured"><div class="wl-stat__label"><?php esc_html_e( 'Total hours', 'worklog' ); ?></div><div class="wl-stat__value" data-ref="statTotal">0</div></div>
                <div class="wl-stat"><div class="wl-stat__label"><?php esc_html_e( 'Days logged', 'worklog' ); ?></div><div class="wl-stat__value" data-ref="statDays">0</div></div>
                <div class="wl-stat"><div class="wl-stat__label"><?php esc_html_e( 'Average per day', 'worklog' ); ?></div><div class="wl-stat__value" data-ref="statAvg">0</div></div>
            </div>

            <!-- List view: every day of the range -->
            <div class="wl-view" data-view="list">
                <div class="wl-card">
                    <table class="wl-table">
                        <thead>
                            <tr>
                                <th style="width:130px"><?php esc_html_e( 'Date', 'worklog' ); ?></th>
                                <th><?php esc_html_e( 'Tasks', 'worklog' ); ?></th>
                                <th class="wl-num" style="width:100px"><?php esc_html_e( 'Total', 'worklog' ); ?></th>
                            </tr>
                        </thead>
                        <tbody data-ref="days"></tbody>
                        <tfoot>
                            <tr><td><?php esc_html_e( 'Total', 'worklog' ); ?></td><td></td><td class="wl-num" data-ref="listTotal"></td></tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- Calendar view: months + clicked day -->
            <div class="wl-view" data-view="calendar">
                <div class="wl-calendars" data-ref="calendar"></div>
                <?php
                $wl_hint = __( 'Hover a day to see its tasks · click to show them below', 'worklog' );
                include __DIR__ . '/parts/legend.php';
                ?>

                <div class="wl-card">
                    <div class="wl-card__header">
                        <div>
                            <div class="wl-card__title" data-ref="detailTitle"><?php esc_html_e( 'Pick a day', 'worklog' ); ?></div>
                            <div class="wl-card__subtitle" data-ref="detailSubtitle"></div>
                        </div>
                    </div>
                    <div data-ref="detail"></div>
                </div>
            </div>
        </section>
    </div>
</div>
