<?php
/**
 * Product SKU dynamic tag.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo\Tags;

use Elementor\Controls_Manager;
use Elementor\Modules\DynamicTags\Module as TagsModule;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Product SKU.
 */
class Product_SKU extends Base_Tag {

	/**
	 * Tag name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'woocommerce-product-sku-tag';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Product SKU', 'openbuilder' );
	}

	/**
	 * Prints the SKU.
	 */
	public function render() {
		$product = $this->get_product( $this->get_settings( 'product_id' ) );
		if ( $product ) {
			echo esc_html( $product->get_sku() ? $product->get_sku() : '' );
		}
	}
}
