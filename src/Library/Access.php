<?php
/**
 * Who may see a template that is embedded in another post.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Library;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A template pulled into a page by ID (shortcode, Template widget, sidebar
 * widget, loop search) is content of a different post than the one being
 * viewed, so the viewer's access to that template is checked, not the page's.
 */
class Access {

	/**
	 * Whether a template is public: published and not locked by a password.
	 * Used by the widgets, which show nothing else on the live front end.
	 *
	 * @param int|string $template_id Template post ID.
	 * @return bool
	 */
	public static function is_public( $template_id ) {
		$post = absint( $template_id ) ? get_post( absint( $template_id ) ) : null;
		return $post && 'publish' === $post->post_status && ! post_password_required( $post );
	}

	/**
	 * Whether the current viewer may see the template's content.
	 *
	 * Published templates are public (unless password protected and the
	 * password was not given). Private ones need `read_post`; drafts, pending
	 * and scheduled ones need `edit_post`. Anything else (trash, missing) is
	 * never shown.
	 *
	 * @param int|string $template_id Template post ID.
	 * @return bool
	 */
	public static function can_render( $template_id ) {
		$template_id = absint( $template_id );
		$post        = $template_id ? get_post( $template_id ) : null;
		if ( ! $post ) {
			return false;
		}

		switch ( $post->post_status ) {
			case 'publish':
				return ! post_password_required( $post );
			case 'private':
				return current_user_can( 'read_post', $post->ID );
			case 'draft':
			case 'pending':
			case 'future':
				return current_user_can( 'edit_post', $post->ID );
			default:
				return false;
		}
	}
}
