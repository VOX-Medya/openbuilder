<?php
/**
 * Control spec loader of the loop family.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads `controls/<name>.php`. Some controls depend on the text direction
 * (icons, defaults, logical sides) and on Elementor's optimized markup
 * feature (selectors through `.elementor-widget-container`); those entries
 * are replaced from `controls/variants/<name>.php` when they apply.
 */
final class Spec {

	/**
	 * Spec entries for the current site.
	 *
	 * @param string $name Spec name.
	 * @return array
	 */
	public static function load( $name ) {
		$spec = include __DIR__ . '/controls/' . $name . '.php';
		$file = __DIR__ . '/controls/variants/' . $name . '.php';

		if ( ! is_readable( $file ) ) {
			return $spec;
		}

		$key = array();
		if ( is_rtl() ) {
			$key[] = 'rtl';
		}
		if ( ! \Elementor\Plugin::$instance->experiments->is_feature_active( 'e_optimized_markup' ) ) {
			$key[] = 'markup';
		}
		if ( ! $key ) {
			return $spec;
		}

		$variants = include $file;
		$key      = implode( '-', $key );
		if ( ! empty( $variants[ $key ] ) ) {
			foreach ( $variants[ $key ] as $index => $entry ) {
				$spec[ $index ] = $entry;
			}
		}
		return $spec;
	}
}
