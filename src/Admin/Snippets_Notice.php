<?php
/**
 * Notice for sites whose saved custom code no longer runs.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Admin;

use OpenBuilder\Environment;
use OpenBuilder\Modules;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The WordPress.org package has no Custom Code module. A site that used it with another package of
 * OpenBuilder keeps its snippets in the database, but nothing prints them: say so once, to administrators.
 */
class Snippets_Notice {

	const POST_TYPE = 'elementor_snippet';
	const ACTION    = 'openbuilder_dismiss_snippets_notice';
	const META      = 'openbuilder_snippets_notice_dismissed';

	/**
	 * Hooks into the admin area.
	 */
	public function register() {
		if ( Modules::has_custom_code() ) {
			return;
		}
		add_action( 'admin_notices', array( $this, 'show' ) );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'dismiss' ) );
	}

	/**
	 * Whether the current user should see the notice.
	 *
	 * @return bool
	 */
	public function is_needed() {
		if ( ! current_user_can( 'manage_options' ) || Environment::is_premium_active() || post_type_exists( self::POST_TYPE ) ) {
			return false; // Not theirs to solve, or something else runs the snippets.
		}
		if ( get_user_option( self::META ) ) {
			return false;
		}
		return (bool) get_posts(
			array(
				'post_type'   => self::POST_TYPE,
				'post_status' => 'publish',
				'numberposts' => 1,
				'fields'      => 'ids',
			)
		);
	}

	/**
	 * Prints the notice.
	 */
	public function show() {
		if ( ! $this->is_needed() ) {
			return;
		}
		printf(
			'<div class="notice notice-warning"><p>%1$s</p><p><a href="%2$s">%3$s</a></p></div>',
			esc_html__( 'The custom code snippets saved on this site no longer run: this package of OpenBuilder has no Custom Code module. The snippets are kept in the database. Use a code snippet plugin for code your site still needs, such as analytics.', 'openbuilder' ),
			esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=' . self::ACTION ), self::ACTION ) ),
			esc_html__( 'Do not show this again', 'openbuilder' )
		);
	}

	/**
	 * Remembers that the current user has read the notice on this site (each site of a network has its own snippets).
	 */
	public function dismiss() {
		check_admin_referer( self::ACTION );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'openbuilder' ), '', array( 'response' => 403 ) );
		}
		update_user_option( get_current_user_id(), self::META, 1 );
		$back = wp_get_referer();
		wp_safe_redirect( $back ? $back : admin_url() );
		exit;
	}
}
