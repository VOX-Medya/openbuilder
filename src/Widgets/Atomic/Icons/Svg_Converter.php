<?php
/**
 * Turns one icon of an uploaded pack into inline SVG markup.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Same contract as Pro's Svg_Converter, so a converter registered for Pro also works here.
 */
interface Svg_Converter {

	/**
	 * Whether the converter reads this kind of pack.
	 *
	 * @param array $tab Icon library tab.
	 * @return bool
	 */
	public function supports( array $tab ): bool;

	/**
	 * Converts a saved icon value into SVG markup, or an empty string.
	 *
	 * @param array  $tab        Icon library tab.
	 * @param string $icon_value Saved value, for example `fas fa-star`.
	 * @return string
	 */
	public function convert( array $tab, string $icon_value ): string;
}
