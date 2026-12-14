<?php
/**
 * Icon helper for the admin screens.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints admin icons from the bundled Lucide sprite (ISC licence, see THIRD-PARTY.md).
 *
 * The sprite holds the icons listed in tools/admin-icons.txt and is built by
 * tools/build-admin-icons.mjs from the lucide-static package.
 */
final class Icons {

	/**
	 * Whether the sprite was printed in this request.
	 *
	 * @var bool
	 */
	private static $sprite_printed = false;

	/**
	 * Prints the SVG sprite once per page.
	 */
	public static function print_sprite() {
		if ( self::$sprite_printed ) {
			return;
		}
		self::$sprite_printed = true;

		$file = OPENBUILDER_PATH . 'assets/icons/admin-icons.svg';
		if ( is_readable( $file ) ) {
			// The sprite is a static file shipped with the plugin.
			echo file_get_contents( $file ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		}
	}

	/**
	 * Markup for one icon.
	 *
	 * @param string $name  Icon alias from tools/admin-icons.txt.
	 * @param string $class Extra classes.
	 * @param int    $size  Size in pixels.
	 * @return string
	 */
	public static function get( $name, $class = '', $size = 20 ) {
		return sprintf(
			'<svg class="ob-icon %1$s" width="%2$d" height="%2$d" aria-hidden="true" focusable="false"><use href="#ob-icon-%3$s"></use></svg>',
			esc_attr( $class ),
			(int) $size,
			esc_attr( sanitize_key( $name ) )
		);
	}

	/**
	 * Prints one icon.
	 *
	 * @param string $name  Icon alias.
	 * @param string $class Extra classes.
	 * @param int    $size  Size in pixels.
	 */
	public static function render( $name, $class = '', $size = 20 ) {
		echo self::get( $name, $class, $size ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in get().
	}
}
