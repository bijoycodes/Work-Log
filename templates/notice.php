<?php
/**
 * Shown instead of a screen when the visitor is not logged in or may not see it.
 *
 * Override in a theme: {theme}/worklog/notice.php
 *
 * @var array $args title, text, login_url ('' = no button)
 */

use ForaziTech\WorkLog\Icons;

// Prevent direct access to the plugin file
defined( 'ABSPATH' ) or die( 'Direct Access is not allowed.' );
?>
<div class="wl-app wl-app--notice">
    <div class="wl-card">
        <div class="wl-empty">
            <?php echo Icons::get( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
            <div class="wl-empty__title"><?php echo esc_html( $args['title'] ); ?></div>
            <p class="wl-empty__text"><?php echo esc_html( $args['text'] ); ?></p>
            <?php if ( ! empty( $args['login_url'] ) ) : ?>
                <a class="wl-btn wl-btn--primary" href="<?php echo esc_url( $args['login_url'] ); ?>"><?php esc_html_e( 'Log in', 'worklog' ); ?></a>
            <?php endif; ?>
        </div>
    </div>
</div>
