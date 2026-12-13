<?php
/**
 * Control spec loader of the WooCommerce family.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo;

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
		$spec = self::expand( include __DIR__ . '/controls/' . $name . '.php' );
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

	/**
	 * Some widgets register controls only when a store feature is on.
	 * Those entries sit in `array( 'if', condition, entries, else entries )`
	 * blocks; the condition is a feature key (`!` negates) or a list that
	 * must all hold.
	 *
	 * @param array $spec Spec entries.
	 * @return array
	 */
	private static function expand( array $spec ) {
		$out = array();
		foreach ( $spec as $entry ) {
			if ( isset( $entry[0] ) && 'if' === $entry[0] ) {
				$met = true;
				foreach ( (array) $entry[1] as $condition ) {
					$negate = 0 === strpos( $condition, '!' );
					if ( self::feature( ltrim( $condition, '!' ) ) === $negate ) {
						$met = false;
						break;
					}
				}
				foreach ( self::expand( $met ? $entry[2] : $entry[3] ) as $inner ) {
					$out[] = $inner;
				}
				continue;
			}
			$out[] = $entry;
		}
		return $out;
	}

	/**
	 * Whether a store feature is switched on.
	 *
	 * @param string $feature Feature key.
	 * @return bool
	 */
	public static function feature( $feature ) {
		switch ( $feature ) {
			case 'checkout_login_reminder':
				return 'yes' === get_option( 'woocommerce_enable_checkout_login_reminder' );
			case 'shipping':
				return class_exists( 'WC_Shipping_Zones' ) && count( \WC_Shipping_Zones::get_zones() ) > 0;
			case 'coupons':
				return function_exists( 'wc_coupons_enabled' ) && wc_coupons_enabled();
			case 'signup_and_login_from_checkout':
				return 'yes' === get_option( 'woocommerce_enable_signup_and_login_from_checkout' );
			case 'ship_to_billing_address_only':
				return function_exists( 'wc_ship_to_billing_address_only' ) && wc_ship_to_billing_address_only();
		}
		return false;
	}
}
