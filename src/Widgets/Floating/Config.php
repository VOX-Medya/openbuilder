<?php
/**
 * Small helper for the configuration arrays of Elementor's floating button
 * and link in bio widget bases.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Floating;

use OpenBuilder\Widgets\Creative\Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Applies `dotted.path => value` changes to a configuration array.
 */
final class Config {

	/**
	 * Returns the configuration with the changes applied. Values replace
	 * what is at the path (lists included).
	 *
	 * @param array $config  Configuration.
	 * @param array $changes Dotted path => value.
	 * @return array
	 */
	public static function apply( array $config, array $changes ) {
		foreach ( $changes as $path => $value ) {
			$node = &$config;
			foreach ( explode( '.', $path ) as $key ) {
				if ( ! isset( $node[ $key ] ) || ! is_array( $node[ $key ] ) ) {
					$node[ $key ] = array();
				}
				$node = &$node[ $key ];
			}
			$node = $value;
			unset( $node );
		}
		return $config;
	}

	/**
	 * Default content text (looked up in the original add-on's language
	 * pack on non-English sites, see Controls::default_text()).
	 *
	 * @param string $text English text.
	 * @return string
	 */
	public static function text( $text ) {
		return Controls::default_text( $text );
	}
}
