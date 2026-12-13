<?php
/**
 * Product Price widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Product Price.
 */
class Product_Price extends Base {

	/**
	 * Saved widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'woocommerce-product-price';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Product Price', 'openbuilder' );
	}

	/**
	 * Style handles.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return array( 'widget-woocommerce-product-price' );
	}

	/**
	 * Prints the price template.
	 */
	protected function render() {
		global $product;
		$product = $this->get_product(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited,WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- WooCommerce template global, set on purpose.
		if ( $product ) {
			wc_get_template( '/single-product/price.php' );
		}
	}
}
