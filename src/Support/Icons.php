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
 * Prints admin icons.
 *
 * The icons are WordPress Dashicons, which ship with WordPress itself. The older mx-icons
 * sprite is used only while the MX Icons library is switched on (see Mx_Icons::enabled()).
 */
final class Icons {

	/**
	 * Icon alias => Dashicon name (without the "dashicons-" prefix).
	 *
	 * @var array<string,string>
	 */
	const DASHICONS = array(
		'logo'          => 'art',
		'dashboard'     => 'dashboard',
		'theme-builder' => 'layout',
		'header'        => 'table-row-before',
		'footer'        => 'table-row-after',
		'single'        => 'media-document',
		'archive'       => 'archive',
		'search'        => 'search',
		'error-404'     => 'warning',
		'section'       => 'grid-view',
		'modules'       => 'screenoptions',
		'migration'     => 'migrate',
		'settings'      => 'admin-generic',
		'health'        => 'performance',
		'shield'        => 'shield',
		'info'          => 'info',
		'warning'       => 'warning',
		'check'         => 'yes-alt',
		'close'         => 'dismiss',
		'edit'          => 'edit',
		'trash'         => 'trash',
		'eye'           => 'visibility',
		'add'           => 'plus-alt',
		'link'          => 'admin-links',
		'global'        => 'admin-site-alt3',
		'brush'         => 'admin-appearance',
		'code'          => 'editor-code',
		'form'          => 'feedback',
		'popup'         => 'format-chat',
		'tag'           => 'tag',
		'widget'        => 'block-default',
		'rocket'        => 'airplane',
		'refresh'       => 'update',
		'heart'         => 'heart',
		'book'          => 'book',
		'lamp'          => 'lightbulb',
		'wordpress'     => 'wordpress',
		'toggle-on'     => 'yes-alt',
		'toggle-off'    => 'marker',
		'arrow-right'   => 'arrow-right-alt2',
		'star'          => 'star-filled',
		'sparkle'       => 'superhero-alt',
		'copy'          => 'admin-page',
		'filter'        => 'filter',
		'include'       => 'plus-alt2',
		'exclude'       => 'minus',
		'clock'         => 'clock',
		'user'          => 'admin-users',
	);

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

		$file = self::sprite_file();
		if ( '' !== $file ) {
			// The sprite is a static file shipped with the plugin.
			echo file_get_contents( $file ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		}
	}

	/**
	 * Markup for one icon.
	 *
	 * @param string $name  Icon alias from tools/icons.txt.
	 * @param string $class Extra classes.
	 * @param int    $size  Size in pixels.
	 * @return string
	 */
	public static function get( $name, $class = '', $size = 20 ) {
		if ( '' === self::sprite_file() ) {
			$name = sanitize_key( $name );
			$icon = isset( self::DASHICONS[ $name ] ) ? self::DASHICONS[ $name ] : 'marker';

			return sprintf(
				'<span class="ob-icon dashicons dashicons-%1$s %2$s" style="width:%3$dpx;height:%3$dpx;font-size:%3$dpx" aria-hidden="true"></span>',
				esc_attr( $icon ),
				esc_attr( $class ),
				(int) $size
			);
		}

		return sprintf(
			'<svg class="ob-icon %1$s" width="%2$d" height="%2$d" aria-hidden="true" focusable="false"><use href="#ob-icon-%3$s"></use></svg>',
			esc_attr( $class ),
			(int) $size,
			esc_attr( sanitize_key( $name ) )
		);
	}

	/**
	 * The mx-icons sprite, when the MX Icons library is switched on and the file is there.
	 *
	 * @return string Empty when the Dashicons are used.
	 */
	private static function sprite_file() {
		$file = OPENBUILDER_PATH . 'assets/icons/mx-icons.svg';

		return \OpenBuilder\Widgets\Icons\Mx_Icons::enabled() && is_readable( $file ) ? $file : '';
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
