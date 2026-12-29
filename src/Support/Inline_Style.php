<?php
/**
 * Inline CSS through the WordPress style API.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints CSS that belongs to markup rendered after `wp_head` or in an AJAX
 * answer, where enqueuing alone would come too late.
 */
class Inline_Style {

	/**
	 * Prints CSS in place. Printing the same handle again starts over, because the
	 * first copy may have gone into output that was thrown away.
	 *
	 * @param string $handle Style handle; the tag gets the id `{handle}-inline-css`.
	 * @param string $css    CSS.
	 */
	public static function print_css( $handle, $css ) {
		if ( '' === trim( (string) $css ) ) {
			return;
		}
		wp_deregister_style( $handle );
		wp_styles()->done = array_diff( wp_styles()->done, array( $handle ) );
		wp_register_style( $handle, false, array(), OPENBUILDER_VERSION );
		wp_add_inline_style( $handle, $css );
		wp_print_styles( array( $handle ) );
	}
}
