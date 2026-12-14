<?php
/**
 * Icon converters.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lists the converters, IcoMoon first, and lets other code add its own through Pro's filter name.
 */
final class Converter_Registry {

	/**
	 * All converters.
	 *
	 * @return Svg_Converter[]
	 */
	public static function all(): array {
		$converters = apply_filters(
			'elementor/atomic-widgets/icon/svg-converters',
			array( new Icomoon_Converter(), new Fontello_Converter() )
		);

		if ( ! is_array( $converters ) ) {
			return array();
		}

		return array_values(
			array_filter(
				$converters,
				static function ( $converter ) {
					return $converter instanceof Svg_Converter;
				}
			)
		);
	}

	/**
	 * The converter for a library tab.
	 *
	 * @param array $tab Icon library tab.
	 * @return Svg_Converter|null
	 */
	public static function for_tab( array $tab ): ?Svg_Converter {
		foreach ( self::all() as $converter ) {
			if ( $converter->supports( $tab ) ) {
				return $converter;
			}
		}

		return null;
	}
}
