<?php
/**
 * "Support the developer" card on the OpenBuilder dashboard.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Admin;

use OpenBuilder\Support\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The card only appears on OpenBuilder's own dashboard, loads no remote images or
 * trackers, and stays hidden for a user once they dismiss it.
 */
final class Support_Card {

	const USER_META = 'openbuilder_support_card_dismissed';
	const ACTION    = 'openbuilder_dismiss_support_card';

	/**
	 * Registers the dismiss handler.
	 */
	public static function register() {
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle_dismiss' ) );
	}

	/**
	 * Who makes the plugin, shown above the support text.
	 *
	 * @return string
	 */
	public static function byline() {
		/* translators: %s: author name */
		return sprintf( __( 'Made by %s', 'openbuilder' ), 'Mehmet Aksoy' );
	}

	/**
	 * The byline with the author's name linked to OPENBUILDER_AUTHOR_URL, escaped.
	 *
	 * @return string
	 */
	public static function byline_html() {
		$url  = Admin::author_url();
		$name = '' === $url
			? esc_html( 'Mehmet Aksoy' )
			: '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( 'Mehmet Aksoy' ) . '</a>';
		/* translators: %s: author name */
		return sprintf( esc_html__( 'Made by %s', 'openbuilder' ), $name );
	}

	/**
	 * Whether the card shows for a user.
	 *
	 * @param int $user_id User ID.
	 * @return bool
	 */
	public static function visible( $user_id ) {
		return '' !== Admin::donate_url()
			&& $user_id > 0
			&& ! get_user_meta( $user_id, self::USER_META, true );
	}

	/**
	 * Hides the card for a user.
	 *
	 * @param int $user_id User ID.
	 */
	public static function dismiss( $user_id ) {
		update_user_meta( $user_id, self::USER_META, time() );
	}

	/**
	 * URL of the "Don't show again" link.
	 *
	 * @return string
	 */
	public static function dismiss_url() {
		return wp_nonce_url( add_query_arg( 'action', self::ACTION, admin_url( 'admin-post.php' ) ), self::ACTION );
	}

	/**
	 * Handles "Don't show again", then returns to the dashboard.
	 */
	public static function handle_dismiss() {
		check_admin_referer( self::ACTION );

		$user_id = get_current_user_id();
		if ( $user_id > 0 ) {
			self::dismiss( $user_id );
		}

		wp_safe_redirect( add_query_arg( 'page', 'openbuilder', admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Prints the card.
	 */
	public static function render() {
		if ( ! self::visible( get_current_user_id() ) ) {
			return;
		}
		?>
		<aside class="ob-support" aria-label="<?php esc_attr_e( 'Support the developer', 'openbuilder' ); ?>">
			<span class="ob-support__art" aria-hidden="true">
				<span class="ob-badge-icon ob-tone--rose"><?php Icons::render( 'heart', '', 20 ); ?></span>
				<span class="ob-badge-icon ob-tone--lavender"><?php Icons::render( 'theme-builder', '', 20 ); ?></span>
				<span class="ob-badge-icon ob-tone--peach"><?php Icons::render( 'logo', '', 20 ); ?></span>
			</span>
			<div class="ob-support__text">
				<span class="ob-support__eyebrow"><?php echo self::byline_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in byline_html(). ?></span>
				<strong><?php esc_html_e( 'OpenBuilder is free and open source.', 'openbuilder' ); ?></strong>
				<span><?php esc_html_e( 'If it saves you a licence fee or time, you can support the developer.', 'openbuilder' ); ?></span>
			</div>
			<div class="ob-support__actions">
				<a class="ob-button ob-button--primary" href="<?php echo esc_url( Admin::donate_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php Icons::render( 'heart', '', 16 ); ?><span><?php esc_html_e( 'Support the developer', 'openbuilder' ); ?></span></a>
				<a class="ob-button ob-support__dismiss" href="<?php echo esc_url( self::dismiss_url() ); ?>"><?php esc_html_e( 'Don’t show again', 'openbuilder' ); ?></a>
			</div>
		</aside>
		<?php
	}
}
