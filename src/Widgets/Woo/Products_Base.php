<?php
/**
 * Base of the product grid widgets.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Product grid widgets share the product card style controls.
 */
abstract class Products_Base extends Base {

	/**
	 * Wraps the loop's add to cart link so buttons line up at the card bottom.
	 *
	 * @param string $html Link markup.
	 * @return string
	 */
	public function add_to_cart_wrapper( $html ) {
		return '<div class="woocommerce-loop-product__buttons">' . $html . '</div>';
	}

	/**
	 * Starts the button alignment wrapper when switched on.
	 *
	 * @param array $settings Settings.
	 */
	protected function start_button_alignment( $settings ) {
		if ( isset( $settings['automatically_align_buttons'] ) && 'yes' === $settings['automatically_align_buttons'] ) {
			add_filter( 'woocommerce_loop_add_to_cart_link', array( $this, 'add_to_cart_wrapper' ), 10, 1 );
		}
	}

	/**
	 * Stops the button alignment wrapper.
	 */
	protected function end_button_alignment() {
		remove_filter( 'woocommerce_loop_add_to_cart_link', array( $this, 'add_to_cart_wrapper' ) );
	}

	/**
	 * Adds the grid class to the store's product list.
	 *
	 * @param string $html Loop markup.
	 * @return string
	 */
	protected static function grid( $html ) {
		return str_replace( '<ul class="products', '<ul class="products elementor-grid', $html );
	}
}
