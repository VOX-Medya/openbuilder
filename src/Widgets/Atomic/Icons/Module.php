<?php
/**
 * Atomic custom icons: rendering.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Elementor 4.4 asks the `elementor/atomic-widgets/icon/svg-html` filter for the markup of an icon library it does
 * not know. This answers for OpenBuilder's uploaded Fontello, IcoMoon and Fontastic sets, as Pro's
 * atomic-custom-icons module does, and stands down when Pro is active.
 */
class Module {

	/**
	 * Whether this part runs: Elementor's atomic icon seam is there and Pro does not already answer.
	 *
	 * @return bool
	 */
	public static function available() {
		return ! defined( 'ELEMENTOR_PRO_VERSION' )
			&& class_exists( '\Elementor\Modules\AtomicWidgets\PropsResolver\Font_Awesome_7_Icon_Resolver' )
			&& class_exists( '\Elementor\Modules\AtomicWidgets\PropsResolver\Icon_Libraries' );
	}

	/**
	 * Hooks into Elementor.
	 */
	public function register() {
		if ( ! self::available() ) {
			return;
		}

		add_filter( 'elementor/atomic-widgets/icon/svg-html', array( $this, 'fill_icon_svg' ), 20, 2 );
	}

	/**
	 * Fills in the markup of a custom library icon, unless something earlier already did.
	 *
	 * @param mixed $html Markup so far.
	 * @param mixed $icon Icon with `library` and `value`.
	 * @return string
	 */
	public function fill_icon_svg( $html, $icon ) {
		if ( is_string( $html ) && '' !== $html ) {
			return $html;
		}

		if ( ! is_array( $icon ) ) {
			return is_string( $html ) ? $html : '';
		}

		return Resolver::resolve( $icon );
	}
}
